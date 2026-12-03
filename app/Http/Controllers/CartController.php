<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    private function getCart(): Cart
    {
        return Cart::current();
    }

    public function index()
    {
        $cart = $this->getCart();
        $cart->load('items.product');

        return view('cart.index', compact('cart'));
    }

    public function add(Request $request)
    {
        $request->validate([
            'product_id'            => ['required', 'exists:products,id'],
            'quantity'              => ['nullable', 'integer', 'min:1', 'max:99'],
            'options'               => ['nullable', 'array'],
            'options.size'          => ['nullable', 'string', 'max:150'],
            'options.gold_purity'   => ['nullable', 'string', 'max:100'],
            'options.metal_color'     => ['nullable', 'string', 'max:100'],
            'options.diamond_carat'   => ['nullable', 'string', 'max:100'],
            'options.diamond_clarity' => ['nullable', 'string', 'max:100'],
            'options.clarity'         => ['nullable', 'string', 'max:100'],
        ]);

        $product = Product::published()->findOrFail($request->product_id);

        if (!$product->is_available) {
            if ($request->wantsJson() || $request->ajax() || $request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json(['success' => false, 'message' => 'This piece is currently unavailable or sold out.'], 422);
            }
            return back()->with('error', 'This piece is currently unavailable or sold out.');
        }

        $quantity = (int) ($request->quantity ?? 1);
        $options = $request->options ?? [];

        // Auto-complete dynamic diamond and gold attributes if not explicitly passed
        if ($product->diamond_carat_weight > 0 || !empty($product->diamond_carat_options)) {
            if (empty($options['diamond_carat'])) {
                $options['diamond_carat'] = !empty($product->diamond_carat_options)
                    ? $product->diamond_carat_options[0]
                    : ($product->diamond_carat_weight . ' ct');
            }
            if (empty($options['diamond_clarity']) && empty($options['clarity'])) {
                $clarities = $product->diamond_clarities;
                $options['diamond_clarity'] = !empty($clarities) ? $clarities[0] : 'VVS1';
            }
        }
        if (!empty($product->diamond_color) && empty($options['diamond_color'])) {
            $options['diamond_color'] = $product->diamond_color;
        }
        if (!empty($product->gold_purities) && empty($options['gold_purity'])) {
            $options['gold_purity'] = $product->gold_purities[0];
        }
        if (!empty($product->metal_colors) && empty($options['metal_color'])) {
            $options['metal_color'] = $product->metal_colors[0];
        }
        if (empty($options['size'])) {
            $defaultSize = \App\Services\InvoiceFormattingService::resolveDefaultProductSize($product);
            if ($defaultSize !== null) {
                $options['size'] = $defaultSize;
            }
        }

        // AUTHORITATIVE PRICING CALCULATION (SECURITY ENFORCED):
        // Derive exact bullion/variant price strictly server-side using BullionPricingService
        $price = \App\Services\BullionPricingService::resolveItemPrice($product, $options);


        $cart = $this->getCart();

        // Normalize options array (strip empty strings and nulls, sort keys for consistent comparison)
        $normalizedOptions = array_filter($options, function ($val) {
            return $val !== null && trim((string)$val) !== '';
        });
        ksort($normalizedOptions);

        // Find existing item with exact same options
        $cartItem = $cart->items()->where('product_id', $product->id)->get()->first(function ($item) use ($normalizedOptions) {
            $existingOpts = is_array($item->options) ? $item->options : (json_decode($item->options, true) ?: []);
            $existingOpts = array_filter($existingOpts, function ($val) {
                return $val !== null && trim((string)$val) !== '';
            });
            ksort($existingOpts);
            return $existingOpts == $normalizedOptions;
        });

        if ($cartItem) {
            $newQuantity = $cartItem->quantity + $quantity;
            if ($product->inventory_type === 'READY_TO_SHIP' && $product->stock > 0 && $newQuantity > $product->stock) {
                $newQuantity = $product->stock;
            }
            $cartItem->quantity = $newQuantity;
            $cartItem->price = $price; // Update price in case it changed
            $cartItem->options = $normalizedOptions;
            $cartItem->save();
        } else {
            CartItem::create([
                'cart_id' => $cart->id,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'price' => $price,
                'options' => $normalizedOptions,
            ]);
        }

        $cart->recalculateTotal();
        $cart->load('items.product');
        $cartItems = $cart->items;

        if ($request->wantsJson() || $request->ajax() || $request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'message' => 'Piece added to your bag.',
                'cart_total' => number_format($cart->total),
                'cart_count' => (int) $cartItems->sum('quantity'),
                'drawer_html' => view('components.cart-drawer-content', compact('cart', 'cartItems'))->render(),
            ]);
        }

        if ($request->headers->has('referer')) {
            return redirect()->back()->with('cart_open', true)->with('success', 'Piece added to your bag.');
        }

        return redirect()->route('cart.index')->with('success', 'Piece added to your bag.');
    }

    /**
     * BUY NOW — Add to cart (replacing existing for same product+size) and redirect to checkout.
     * Handles both authenticated and guest users.
     */
    public function buyNow(Request $request)
    {
        $request->validate([
            'product_id'            => ['required', 'exists:products,id'],
            'quantity'              => ['nullable', 'integer', 'min:1', 'max:99'],
            'options'               => ['nullable', 'array'],
            'options.size'          => ['nullable', 'string', 'max:150'],
            'options.gold_purity'   => ['nullable', 'string', 'max:100'],
            'options.metal_color'     => ['nullable', 'string', 'max:100'],
            'options.diamond_carat'   => ['nullable', 'string', 'max:100'],
            'options.diamond_clarity' => ['nullable', 'string', 'max:100'],
            'options.clarity'         => ['nullable', 'string', 'max:100'],
        ]);

        $product = Product::published()->findOrFail($request->product_id);

        if (!$product->is_available) {
            return back()->with('error', 'This piece is currently unavailable or sold out.');
        }

        $quantity = (int) ($request->quantity ?? 1);
        $options  = $request->options ?? [];

        // Auto-complete dynamic diamond and gold attributes if not explicitly passed
        if ($product->diamond_carat_weight > 0 || !empty($product->diamond_carat_options)) {
            if (empty($options['diamond_carat'])) {
                $options['diamond_carat'] = !empty($product->diamond_carat_options)
                    ? $product->diamond_carat_options[0]
                    : ($product->diamond_carat_weight . ' ct');
            }
            if (empty($options['diamond_clarity']) && empty($options['clarity'])) {
                $clarities = $product->diamond_clarities;
                $options['diamond_clarity'] = !empty($clarities) ? $clarities[0] : 'VVS1';
            }
        }
        if (!empty($product->diamond_color) && empty($options['diamond_color'])) {
            $options['diamond_color'] = $product->diamond_color;
        }
        if (!empty($product->gold_purities) && empty($options['gold_purity'])) {
            $options['gold_purity'] = $product->gold_purities[0];
        }
        if (!empty($product->metal_colors) && empty($options['metal_color'])) {
            $options['metal_color'] = $product->metal_colors[0];
        }
        if (empty($options['size'])) {
            $defaultSize = \App\Services\InvoiceFormattingService::resolveDefaultProductSize($product);
            if ($defaultSize !== null) {
                $options['size'] = $defaultSize;
            }
        }

        // SECURITY: Authoritative server-side price resolution
        $price = \App\Services\BullionPricingService::resolveItemPrice($product, $options);


        $cart = $this->getCart();

        // Remove existing cart items for this product+size (Buy Now = fresh intent)
        $existingItems = $cart->items()->where('product_id', $product->id)->get();
        foreach ($existingItems as $existing) {
            if (($existing->options ?? []) == $options) {
                $existing->delete();
            }
        }

        // Add fresh item with correct variant price
        CartItem::create([
            'cart_id'    => $cart->id,
            'product_id' => $product->id,
            'quantity'   => $quantity,
            'price'      => $price,
            'options'    => $options,
        ]);

        $cart->recalculateTotal();
        
        if (!Auth::check()) {
            session()->put('url.intended', route('checkout.index'));
            return redirect()->route('login');
        }

        return redirect()->route('checkout.index');
    }

    public function update(Request $request)
    {
        $request->validate([
            'item_id'  => ['required', 'exists:cart_items,id'],
            'quantity' => ['required', 'integer', 'min:0'],
        ]);

        $cart = $this->getCart();
        $cartItem = CartItem::where('cart_id', $cart->id)->where('id', $request->item_id)->firstOrFail();

        if ($request->quantity == 0) {
            $cartItem->delete();
        } else {
            $product = $cartItem->product;
            $quantity = (int) $request->quantity;

            if ($product && $product->inventory_type === 'READY_TO_SHIP' && $product->stock > 0 && $quantity > $product->stock) {
                $quantity = $product->stock;
            }

            $cartItem->quantity = $quantity;
            // IMPORTANT: Do NOT overwrite price here. The cartItem->price already
            // holds the correct size-variant price that was set when the item was added.
            // Overwriting with effective_price would wipe the variant pricing.
            $cartItem->save();
        }

        $cart->recalculateTotal();
        $cart->load('items.product');
        $cartItems = $cart->items;

        if ($request->wantsJson() || $request->ajax() || $request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'message' => 'Bag updated.',
                'item_id' => (int) $request->item_id,
                'cart_total' => number_format($cart->total),
                'cart_count' => (int) $cartItems->sum('quantity'),
                'drawer_html' => view('components.cart-drawer-content', compact('cart', 'cartItems'))->render(),
            ]);
        }

        return back()->with('cart_open', true)->with('success', 'Bag updated.');
    }

    public function remove(Request $request)
    {
        $request->validate([
            'item_id' => ['required', 'exists:cart_items,id'],
        ]);

        $cart = $this->getCart();
        CartItem::where('cart_id', $cart->id)->where('id', $request->item_id)->delete();

        $cart->recalculateTotal();
        $cart->load('items.product');
        $cartItems = $cart->items;

        if ($request->wantsJson() || $request->ajax() || $request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'message' => 'Item removed.',
                'item_id' => (int) $request->item_id,
                'cart_total' => number_format($cart->total),
                'cart_count' => (int) $cartItems->sum('quantity'),
                'drawer_html' => view('components.cart-drawer-content', compact('cart', 'cartItems'))->render(),
            ]);
        }

        return back()->with('cart_open', true)->with('success', 'Item removed from bag.');
    }
}
