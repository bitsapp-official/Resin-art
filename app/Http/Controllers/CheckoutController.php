<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Rules\IndianPhoneNumber;
use App\Services\BullionPricingService;
use App\Services\CurrencyService;
use App\Services\InvoiceFormattingService;
use App\Services\OrderFulfillmentService;
use App\Services\RazorpayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    private function getCart(): Cart
    {
        return Cart::current();
    }

    public function index()
    {
        $cart = $this->getCart();

        if (!$cart || $cart->items->count() === 0) {
            return redirect()->route('cart.index');
        }

        $cart->recalculateTotal();

        $savedAddresses = collect();
        $defaultAddress = null;
        if (Auth::check()) {
            // Auto-cancel any previous uncompleted checkout attempts
            Order::where('user_id', Auth::id())
                ->where('status', 'PENDING_PAYMENT')
                ->where('payment_status', 'unpaid')
                ->update([
                    'status'        => 'CANCELLED',
                    'cancel_reason' => 'Abandoned checkout: customer returned to bag without completing payment.',
                    'canceled_at'   => now(),
                ]);

            $savedAddresses = Auth::user()->addresses()->orderBy('is_default', 'desc')->get();
            $defaultAddress = $savedAddresses->first();
        }

        $cartItems = $cart->items;
        $subtotal = $cart->total;

        return view('checkout.index', compact('cart', 'cartItems', 'subtotal', 'savedAddresses', 'defaultAddress'));
    }

    public function process(Request $request, RazorpayService $razorpay)
    {
        $cart = $this->getCart();

        if (!$cart || $cart->items->count() === 0) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Your shopping bag is empty.', 'redirect_url' => route('cart.index')], 422);
            }

            return redirect()->route('cart.index');
        }

        // Validate Checkout Fields (Strictly online payment via Razorpay)
        $rules = [
            'email'            => ['required', 'email'],
            'full_name'        => ['required', 'string', 'max:255'],
            'phone'            => [
                'required',
                'string',
                InvoiceFormattingService::isDomesticIndiaDelivery($request->country)
                    ? new IndianPhoneNumber()
                    : 'regex:/^\+?[0-9\s\-().]{7,20}$/',
            ],
            'address_line_1'   => ['required', 'string', 'max:255'],
            'address_line_2'   => ['nullable', 'string', 'max:255'],
            'city'             => ['required', 'string', 'max:100'],
            'state'            => ['required', 'string', 'max:100'],
            'postal_code'      => ['required', 'string', 'max:20'],
            'country'          => ['required', 'string', 'max:100'],
            'payment_method'   => ['required', 'string', 'in:razorpay,card,online,upi,netbanking'],
            'same_as_shipping' => ['nullable'],
        ];

        // Conditional validation if custom billing address is provided
        if (!$request->boolean('same_as_shipping', true)) {
            $rules['billing_full_name']      = ['required', 'string', 'max:255'];
            $rules['billing_address_line_1'] = ['required', 'string', 'max:255'];
            $rules['billing_address_line_2'] = ['nullable', 'string', 'max:255'];
            $rules['billing_city']           = ['required', 'string', 'max:100'];
            $rules['billing_state']          = ['required', 'string', 'max:100'];
            $rules['billing_postal_code']    = ['required', 'string', 'max:20'];
            $rules['billing_country']        = ['required', 'string', 'max:100'];
        }

        $request->validate($rules);

        // 1. Authoritative Server-Side Product Stock, Availability & Price Recalculation
        $authoritativeItems = [];
        $calculatedSubtotal = 0.0;

        foreach ($cart->items as $item) {
            $product = Product::published()->find($item->product_id);
            if (!$product || !$product->is_available) {
                $msg = "The piece '{$item->product_name}' is no longer available.";
                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 422)
                    : back()->with('error', $msg);
            }

            // Auto-convert READY_TO_SHIP to MADE_TO_ORDER when stock is 0 or if requested quantity exceeds ready stock
            if ($product->inventory_type === 'READY_TO_SHIP') {
                if ($product->stock <= 0) {
                    $product->update([
                        'inventory_type' => 'MADE_TO_ORDER',
                        'stock'          => 0,
                    ]);
                } elseif ($item->quantity > $product->stock) {
                    $product->update([
                        'inventory_type' => 'MADE_TO_ORDER',
                    ]);
                }
            }

            // Determine authoritative price strictly server-side from database
            $options = is_array($item->options) ? $item->options : (json_decode($item->options, true) ?: []);
            $unitPrice = BullionPricingService::resolveItemPrice($product, $options);

            // Sync item price if mismatched (prevents client tampering)
            if (abs((float) $item->price - $unitPrice) > 0.001) {
                $item->price = $unitPrice;
                $item->save();
            }

            $lineSubtotal = round($unitPrice * $item->quantity, 2);
            $calculatedSubtotal += $lineSubtotal;

            $authoritativeItems[] = [
                'item'       => $item,
                'product'    => $product,
                'unit_price' => $unitPrice,
                'quantity'   => $item->quantity,
                'line_total' => $lineSubtotal,
                'options'    => $options,
            ];
        }

        $cart->total = $calculatedSubtotal;
        $cart->save();

        // 2. Authoritative Tax & Grand Total Computation
        //    - Domestic India delivery: Inclusive of Indian Jewellery GST (3% default)
        //    - International delivery: Zero-Rated Export Supply (0% GST)
        $shippingFee = 0.00;
        $isDomesticIndia = InvoiceFormattingService::isDomesticIndiaDelivery($request->country);
        $taxRate = $isDomesticIndia ? floatval(SiteSetting::get('invoice_tax_rate', '3')) : 0.0;
        $tax = $isDomesticIndia && $taxRate > 0
            ? round($calculatedSubtotal - ($calculatedSubtotal / (1 + ($taxRate / 100))), 2)
            : 0.00;
        $grandTotal = round($calculatedSubtotal + $shippingFee, 2);

        // 3. Determine Currency & Authoritative Gateway Charge
        $activeCurrency = CurrencyService::getUserCurrency();
        $currencyInfo = CurrencyService::getCurrencyInfo($activeCurrency);
        $exchangeRate = CurrencyService::getEffectiveRate($activeCurrency);
        $convertedGrandTotal = CurrencyService::convert($grandTotal, $activeCurrency);
        $convertedSubtotal = CurrencyService::convert($calculatedSubtotal, $activeCurrency);
        $convertedShippingFee = CurrencyService::convert($shippingFee, $activeCurrency);
        $convertedTax = $isDomesticIndia && $taxRate > 0
            ? round($convertedSubtotal - ($convertedSubtotal / (1 + ($taxRate / 100))), 2)
            : 0.00;

        $forceInr = (bool) config('services.razorpay.force_inr', false);
        $chargeCurrency = $forceInr ? 'INR' : strtoupper($activeCurrency ?: 'INR');
        $chargeAmount = $forceInr ? $grandTotal : $convertedGrandTotal;

        // Prepare shipping address snapshot
        $shippingSnapshot = [
            'full_name'      => $request->full_name,
            'phone'          => $request->phone,
            'address_line_1' => $request->address_line_1,
            'address_line_2' => $request->address_line_2,
            'city'           => $request->city,
            'state'          => $request->state,
            'postal_code'    => $request->postal_code,
            'country'        => $request->country,
        ];

        // Prepare billing address snapshot
        $billingSnapshot = $request->boolean('same_as_shipping', true)
            ? $shippingSnapshot
            : [
                'full_name'      => $request->billing_full_name,
                'phone'          => $request->phone,
                'address_line_1' => $request->billing_address_line_1,
                'address_line_2' => $request->billing_address_line_2,
                'city'           => $request->billing_city,
                'state'          => $request->billing_state,
                'postal_code'    => $request->billing_postal_code,
                'country'        => $request->billing_country,
            ];

        // Persist/Update address in user's address book if requested
        if (Auth::check()) {
            $user = Auth::user();
            if ($request->filled('phone')) {
                $user->update(['phone' => $request->phone]);
            }

            if ($request->boolean('save_to_address_book', true) || $user->addresses()->count() === 0) {
                Address::updateOrCreate(
                    [
                        'user_id'        => $user->id,
                        'address_line_1' => $request->address_line_1,
                        'postal_code'    => $request->postal_code,
                    ],
                    [
                        'full_name'      => $request->full_name,
                        'phone'          => $request->phone,
                        'address_line_2' => $request->address_line_2,
                        'city'           => $request->city,
                        'state'          => $request->state,
                        'country'        => $request->country,
                        'type'           => 'shipping',
                        'is_default'     => $user->addresses()->count() === 0,
                    ]
                );
            }
        }

        // 4. Create Order & OrderItems in Atomic Transaction (Status: PENDING_PAYMENT)
        $order = DB::transaction(function () use (
            $request,
            $grandTotal,
            $shippingSnapshot,
            $billingSnapshot,
            $authoritativeItems,
            $activeCurrency,
            $currencyInfo,
            $exchangeRate,
            $convertedGrandTotal,
            $convertedSubtotal,
            $convertedTax,
            $convertedShippingFee
        ) {
            if (Auth::check()) {
                Order::where('user_id', Auth::id())
                    ->where('status', 'PENDING_PAYMENT')
                    ->where('payment_status', 'unpaid')
                    ->where('created_at', '>=', now()->subHours(2))
                    ->update([
                        'status'        => 'CANCELLED',
                        'cancel_reason' => 'Superseded by new checkout attempt.',
                    ]);
            }

            $orderReference = 'MR-' . date('Y') . '-' . strtoupper(Str::random(6));

            $order = Order::create([
                'order_reference'           => $orderReference,
                'user_id'                   => Auth::id(),
                'email'                     => Auth::check() ? Auth::user()->email : $request->email,
                'status'                    => 'PENDING_PAYMENT',
                'payment_status'            => 'unpaid',
                'payment_method'            => 'razorpay',
                'payment_reference'         => null,
                'currency'                  => $activeCurrency,
                'currency_symbol'           => $currencyInfo['symbol'],
                'exchange_rate'             => $exchangeRate,
                'subtotal'                  => $convertedSubtotal,
                'discount'                  => 0.00,
                'tax'                       => $convertedTax,
                'shipping_fee'              => $convertedShippingFee,
                'grand_total'               => $convertedGrandTotal,
                'inr_grand_total'           => $grandTotal,
                'shipping_address_snapshot' => $shippingSnapshot,
                'billing_address_snapshot'  => $billingSnapshot,
                'notes'                     => $request->notes,
            ]);

            foreach ($authoritativeItems as $authItem) {
                $prod = $authItem['product'];
                $itemPrice = $activeCurrency === 'INR'
                    ? $authItem['unit_price']
                    : CurrencyService::convert($authItem['unit_price'], $activeCurrency);
                $itemLineTotal = round($itemPrice * $authItem['quantity'], 2);

                $hasCenter = $prod->diamond_carat_weight > 0 || !empty($prod->diamond_carat_options);
                $selectedCarat = $hasCenter
                    ? ($authItem['options']['diamond_carat'] ?? ($authItem['options']['carat'] ?? (!empty($prod->diamond_carat_options) ? $prod->diamond_carat_options[0] : ($prod->diamond_carat_weight . ' ct'))))
                    : ($prod->diamond_carat ?: null);
                $centerCtForSide = ($hasCenter && !empty($selectedCarat) && preg_match('/([\d\.]+)/', (string) $selectedCarat, $cm))
                    ? (float) $cm[1]
                    : null;
                $resolvedSideCt = $prod->resolveSideDiamondCaratForCenter($centerCtForSide);
                $selectedSideCarat = $resolvedSideCt > 0 ? ($resolvedSideCt . ' ct') : null;
                $selectedClarity = $authItem['options']['diamond_clarity'] ?? ($authItem['options']['clarity'] ?? ($prod->diamond_clarities[0] ?? null));
                if (!empty($selectedCarat)) {
                    $authItem['options']['diamond_carat'] = $selectedCarat;
                }
                if (!empty($selectedSideCarat)) {
                    $authItem['options']['side_diamond_carat'] = $selectedSideCarat;
                } else {
                    unset($authItem['options']['side_diamond_carat']);
                }
                if (!empty($selectedClarity)) {
                    $authItem['options']['diamond_clarity'] = $selectedClarity;
                }

                OrderItem::create([
                    'order_id'         => $order->id,
                    'product_id'       => $prod->id,
                    'product_name'     => $prod->name,
                    'sku'              => $prod->sku,
                    'unit_price'       => $itemPrice,
                    'quantity'         => $authItem['quantity'],
                    'subtotal'         => $itemLineTotal,
                    'options'          => $authItem['options'],
                    'product_snapshot' => [
                        'name'               => $prod->name,
                        'sku'                => $prod->sku,
                        'slug'               => $prod->slug,
                        'category'           => $prod->category?->name,
                        'images'             => $prod->images,
                        'color_images'       => $prod->color_images,
                        'inventory_type'     => $prod->inventory_type,
                        'options'            => $authItem['options'],
                        'gold_purity'        => $authItem['options']['gold_purity'] ?? null,
                        'metal_color'        => $authItem['options']['metal_color'] ?? null,
                        'size'               => $authItem['options']['size'] ?? null,
                        'diamond_carat'      => $selectedCarat,
                        'side_diamond_carat' => $selectedSideCarat,
                        'diamond_clarity'    => $selectedClarity,
                        'diamond_color'      => $authItem['options']['diamond_color'] ?? $prod->diamond_color,
                    ],
                ]);
            }

            return $order;
        });

        // Store reference in session for IDOR verification
        session(['checkout_order_ref' => $order->order_reference]);

        // 5. Create Razorpay Order via Razorpay API
        if (!$razorpay->isConfigured()) {
            Log::error('Razorpay payment error: RAZORPAY_KEY or RAZORPAY_SECRET is not properly configured in environment.');
            $msg = 'Payment gateway is temporarily unavailable. Please contact atelier concierge.';

            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 503)
                : back()->with('error', $msg);
        }

        try {
            $rzpOrder = $razorpay->createOrder(
                $chargeAmount,
                $chargeCurrency,
                $order->order_reference,
                [
                    'order_reference' => $order->order_reference,
                    'order_id'        => (string) $order->id,
                    'customer_email'  => $order->email,
                ]
            );

            $rzpOrderId = $rzpOrder['id'] ?? null;
            if (empty($rzpOrderId)) {
                throw new \RuntimeException('Razorpay did not return an order ID.');
            }

            $order->update(['payment_reference' => $rzpOrderId]);

            $payload = $this->buildRazorpayCheckoutPayload($order, $razorpay, $rzpOrder);

            if ($request->expectsJson()) {
                return response()->json($payload);
            }

            return redirect()->route('checkout.pay', ['order' => $order->order_reference]);
        } catch (\Throwable $e) {
            Log::error("Razorpay Order Creation Failed for Order {$order->order_reference}: " . $e->getMessage());
            $msg = 'Unable to initiate secure payment. Please verify your connection or try again: ' . $e->getMessage();

            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 502)
                : back()->with('error', $msg);
        }
    }

    /**
     * Render Razorpay Payment Modal Page for an unpaid pending order.
     */
    public function pay(string $orderReference, RazorpayService $razorpay)
    {
        $order = Order::where('order_reference', $orderReference)->with('items.product')->firstOrFail();
        $this->authorizeOrderAccess($order);

        if ($order->payment_status === 'paid') {
            return redirect()->route('checkout.confirmation', ['order' => $order->order_reference]);
        }

        if ($order->status === Order::STATUS_CANCELLED || empty($order->payment_reference)) {
            return redirect()->route('checkout.index')->with('error', 'This payment session expired. Your bag has been preserved so you can retry safely.');
        }

        if (!$razorpay->isConfigured()) {
            return redirect()->route('checkout.index')->with('error', 'Payment gateway is temporarily unavailable. Please contact atelier concierge.');
        }

        $forceInr = (bool) config('services.razorpay.force_inr', false);
        $chargeCurrency = $forceInr ? 'INR' : strtoupper($order->currency ?: 'INR');
        $chargeAmount = $forceInr ? (float) ($order->inr_grand_total ?: $order->grand_total) : (float) $order->grand_total;

        $razorpayPayload = $this->buildRazorpayCheckoutPayload($order, $razorpay, [
            'id'       => $order->payment_reference,
            'amount'   => (int) round($chargeAmount * 100),
            'currency' => $chargeCurrency,
        ]);

        return view('checkout.pay', compact('order', 'razorpayPayload'));
    }

    /**
     * Verify Razorpay Checkout callback signature & payment status, then fulfill idempotently.
     */
    public function verifyRazorpay(Request $request, RazorpayService $razorpay)
    {
        $validated = $request->validate([
            'order_reference'     => ['required', 'string'],
            'razorpay_order_id'   => ['required', 'string'],
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_signature'  => ['required', 'string'],
        ]);

        $order = Order::where('order_reference', $validated['order_reference'])->with('items')->firstOrFail();
        $this->authorizeOrderAccess($order);

        // Idempotent shortcut if webhook already fulfilled this order
        if ($order->payment_status === 'paid' && $order->status === Order::STATUS_CONFIRMED) {
            return $this->redirectOrJson($request, route('checkout.confirmation', ['order' => $order->order_reference]));
        }

        if (!$razorpay->isConfigured()) {
            $msg = 'Payment gateway credentials are missing.';
            return $this->failVerification($request, $order, $msg);
        }

        // Prevent order-swap exploit: submitted razorpay_order_id must match what our server created
        if (!empty($order->payment_reference) && str_starts_with($order->payment_reference, 'order_') && $order->payment_reference !== $validated['razorpay_order_id']) {
            Log::warning('Razorpay order mismatch detected during payment verification.', [
                'expected' => $order->payment_reference,
                'received' => $validated['razorpay_order_id'],
                'order'    => $order->order_reference,
            ]);

            return $this->failVerification($request, $order, 'Payment verification mismatch. Please try again.');
        }

        // Verify cryptographic HMAC-SHA256 signature
        if (!$razorpay->verifyPaymentSignature(
            $validated['razorpay_order_id'],
            $validated['razorpay_payment_id'],
            $validated['razorpay_signature']
        )) {
            Log::warning("Razorpay signature verification failed for order {$order->order_reference}.");

            return $this->failVerification($request, $order, 'Payment signature could not be verified. If amount was debited, it will be verified automatically via webhook.');
        }

        // Authoritative gateway verification via Razorpay Payments API
        $paymentPayload = [];
        try {
            $paymentPayload = $razorpay->fetchPayment($validated['razorpay_payment_id']);

            if ($mismatch = $razorpay->verifyCapturedAmountAndCurrency($paymentPayload, $order)) {
                Log::warning("Razorpay amount/currency verification failed for {$order->order_reference}: {$mismatch}", [
                    'paid_amount'   => $paymentPayload['amount'] ?? null,
                    'paid_currency' => $paymentPayload['currency'] ?? null,
                ]);
                return $this->failVerification($request, $order, $mismatch);
            }

            $status = $paymentPayload['status'] ?? null;
            if ($status === 'authorized') {
                $forceInr = (bool) config('services.razorpay.force_inr', false);
                $expectedCurrency = $forceInr ? 'INR' : strtoupper($order->currency ?: 'INR');
                $expectedSubunits = (int) round(($forceInr ? ($order->inr_grand_total ?: $order->grand_total) : $order->grand_total) * 100);
                $paymentPayload = $razorpay->capturePayment($validated['razorpay_payment_id'], $expectedSubunits, $expectedCurrency);
                $status = $paymentPayload['status'] ?? 'captured';
            }

            if ($status !== 'captured') {
                return $this->failVerification($request, $order, 'Payment has not been captured yet (status: ' . ($status ?? 'unknown') . ').');
            }
        } catch (\Throwable $e) {
            Log::error("Razorpay payment fetch/capture verification error for {$order->order_reference}: " . $e->getMessage());

            return $this->failVerification($request, $order, 'Could not verify payment with Razorpay: ' . $e->getMessage());
        }

        OrderFulfillmentService::fulfill($order, $validated['razorpay_payment_id'], $paymentPayload);

        $cart = $this->getCart();
        if ($cart) {
            $cart->items()->delete();
            $cart->update(['total' => 0]);
        }

        session()->forget('checkout_order_ref');

        return $this->redirectOrJson($request, route('checkout.confirmation', ['order' => $order->order_reference]));
    }

    public function confirmation(string $orderReference, RazorpayService $razorpay)
    {
        $order = Order::where('order_reference', $orderReference)->with('items.product')->firstOrFail();
        $this->authorizeOrderAccess($order);

        // Fallback check on Razorpay API if webhook hasn't arrived yet and customer landed here
        if ($order->payment_status !== 'paid' && !empty($order->payment_reference) && str_starts_with($order->payment_reference, 'order_') && $razorpay->isConfigured()) {
            try {
                $payments = $razorpay->fetchOrderPayments($order->payment_reference);
                foreach ($payments['items'] ?? [] as $item) {
                    if (($item['status'] ?? null) === 'captured' && !empty($item['id']) && $razorpay->verifyCapturedAmountAndCurrency($item, $order) === null) {
                        OrderFulfillmentService::fulfill($order, $item['id'], $item);
                        $order->refresh();
                        break;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("Razorpay confirmation fallback check warning for {$orderReference}: " . $e->getMessage());
            }
        }

        if ($order->payment_status !== 'paid') {
            return redirect()->route('checkout.pay', ['order' => $order->order_reference])
                ->with('error', 'Please complete your Razorpay payment to confirm your order.');
        }

        $cart = $this->getCart();
        if ($cart) {
            $cart->items()->delete();
            $cart->update(['total' => 0]);
        }

        session()->forget('checkout_order_ref');

        return view('checkout.confirmation', compact('order'));
    }

    public function cancel(string $orderReference)
    {
        $order = Order::where('order_reference', $orderReference)->first();

        if ($order) {
            $this->authorizeOrderAccess($order);

            if ($order->payment_status === 'unpaid') {
                $order->update([
                    'status'        => 'CANCELLED',
                    'cancel_reason' => 'Customer cancelled checkout on payment page.',
                    'canceled_at'   => now(),
                ]);
            }
        }

        // Cart is intentionally preserved so user doesn't lose their selected pieces!
        return redirect()->route('checkout.index')->with('error', 'Payment was not completed. Your shopping bag has been safely preserved.');
    }

    private function authorizeOrderAccess(Order $order): void
    {
        if (Auth::check()) {
            if ($order->user_id && $order->user_id !== Auth::id()) {
                abort(403, 'Unauthorized access to order.');
            }
        } elseif (session('checkout_order_ref') !== $order->order_reference) {
            abort(403, 'Unauthorized access to order.');
        }
    }

    private function buildRazorpayCheckoutPayload(Order $order, RazorpayService $razorpay, array $rzpOrder): array
    {
        $shipping = is_array($order->shipping_address_snapshot) ? $order->shipping_address_snapshot : [];
        $phone = preg_replace('/[^0-9+]/', '', (string) ($shipping['phone'] ?? ''));

        return [
            'success'         => true,
            'key'             => $razorpay->getKeyId(),
            'amount'          => (int) ($rzpOrder['amount'] ?? round($order->grand_total * 100)),
            'currency'        => strtoupper((string) ($rzpOrder['currency'] ?? $order->currency ?? 'INR')),
            'name'            => SiteSetting::get('invoice_brand_name', 'Aelina Jewel'),
            'description'     => 'Fine Jewellery Order ' . $order->order_reference,
            'order_id'        => (string) ($rzpOrder['id'] ?? $order->payment_reference),
            'order_reference' => $order->order_reference,
            'prefill'         => [
                'name'    => (string) ($shipping['full_name'] ?? ''),
                'email'   => (string) $order->email,
                'contact' => $phone,
            ],
            'notes'           => [
                'order_reference' => $order->order_reference,
            ],
            'theme'           => ['color' => '#5a0506'],
            'verify_url'      => route('checkout.razorpay.verify'),
            'cancel_url'      => route('checkout.cancel', ['order' => $order->order_reference]),
            'pay_url'         => route('checkout.pay', ['order' => $order->order_reference]),
        ];
    }

    private function redirectOrJson(Request $request, string $url)
    {
        return $request->expectsJson()
            ? response()->json(['success' => true, 'redirect_url' => $url])
            : redirect()->to($url);
    }

    private function failVerification(Request $request, Order $order, string $message)
    {
        return $request->expectsJson()
            ? response()->json(['success' => false, 'message' => $message], 422)
            : redirect()->route('checkout.pay', ['order' => $order->order_reference])->with('error', $message);
    }
}
