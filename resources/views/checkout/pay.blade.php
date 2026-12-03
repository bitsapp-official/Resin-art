<x-app-layout title="Complete Payment — Aelina Jewel">
    @push('head')
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
        <style>
            body {
                background: oklch(98.5% .008 85) !important;
            }
        </style>
    @endpush

    @php
        $orderCurrency = $order->currency ?: 'INR';
        $orderSymbol = $order->currency_symbol ?: ($orderCurrency === 'USD' ? '$' : ($orderCurrency === 'EUR' ? '€' : ($orderCurrency === 'GBP' ? '£' : ($orderCurrency === 'AED' ? 'AED ' : '₹'))));
        $decimals = ($orderCurrency === 'INR') ? 0 : 2;
    @endphp

    <div class="max-w-[760px] mx-auto w-full min-w-0 px-4 sm:px-6 py-10 sm:py-16">
        <div class="glass rounded-[2rem] p-6 sm:p-10 space-y-6 text-center border border-[#EBE6DD]/80 shadow-sm">
            <div class="space-y-2">
                <span class="text-[10px] uppercase tracking-[0.25em] font-semibold text-[#8E877D] block">
                    SECURE RAZORPAY CHECKOUT
                </span>
                <h1 class="font-editorial text-2xl sm:text-3xl lg:text-[38px] font-light text-[#1C1917]">
                    Complete Your Order.
                </h1>
                <p class="text-xs sm:text-sm text-[#78716C] font-light max-w-md mx-auto">
                    Your order <span class="font-mono font-semibold text-[#1C1917]">{{ $order->order_reference }}</span> is reserved. Complete your payment securely via Razorpay (UPI, Cards, Netbanking, or Wallets).
                </p>
            </div>

            @if(session('error'))
                <div class="text-left">
                    <x-alert type="error" :message="session('error')" />
                </div>
            @endif

            <div class="p-5 rounded-2xl bg-[#FAF8F5] border border-[#E6E1D7] flex items-center justify-between text-left">
                <div>
                    <span class="text-[9.5px] uppercase tracking-[0.2em] font-bold text-[#8E877D] block">ORDER REFERENCE</span>
                    <span class="font-mono text-sm font-semibold text-[#1C1917]">{{ $order->order_reference }}</span>
                </div>
                <div class="text-right">
                    <span class="text-[9.5px] uppercase tracking-[0.2em] font-bold text-[#8E877D] block">PAYABLE AMOUNT</span>
                    <span class="font-editorial text-xl sm:text-2xl font-semibold text-[#1C1917] font-sans">{{ $orderSymbol }} {{ number_format($order->grand_total, $decimals) }}</span>
                </div>
            </div>

            <div id="razorpay-status-banner" class="hidden p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
                Razorpay window was closed before completing payment. Click below to retry — if using an international card, please ensure online international transactions &amp; 3D Secure are enabled by your bank.
            </div>

            @if($orderCurrency !== 'INR')
                <p class="text-[11px] text-[#78716C] leading-relaxed max-w-md mx-auto">
                    International Visa, Mastercard &amp; Amex accepted in <strong>{{ $orderCurrency }}</strong>. If your card is issued in another currency, your bank applies standard conversion at checkout.
                </p>
            @endif

            <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                <button type="button"
                        id="rzp-pay-button"
                        class="w-full sm:w-auto flex-1 bg-[#1A1615] hover:bg-[#2C2724] text-white text-xs uppercase tracking-[0.22em] font-semibold px-8 py-4 rounded-full transition-all shadow-md cursor-pointer">
                    PAY {{ $orderSymbol }} {{ number_format($order->grand_total, $decimals) }} WITH RAZORPAY &rarr;
                </button>

                <a href="{{ route('checkout.cancel', ['order' => $order->order_reference]) }}"
                   class="w-full sm:w-auto border border-[#DFD9CE] hover:border-[#1C1917] text-[#1C1917] text-xs uppercase tracking-[0.2em] font-semibold px-7 py-4 rounded-full transition-colors">
                    CANCEL &amp; RETURN
                </a>
            </div>

            <form id="razorpay-verify-form" method="POST" action="{{ route('checkout.razorpay.verify') }}" class="hidden">
                @csrf
                <input type="hidden" name="order_reference" value="{{ $order->order_reference }}">
                <input type="hidden" name="razorpay_order_id" id="rzp_order_id_input">
                <input type="hidden" name="razorpay_payment_id" id="rzp_payment_id_input">
                <input type="hidden" name="razorpay_signature" id="rzp_signature_input">
            </form>
        </div>
    </div>

    <script>
        (function () {
            const payload = @json($razorpayPayload);
            const payButton = document.getElementById('rzp-pay-button');
            const banner = document.getElementById('razorpay-status-banner');
            const verifyForm = document.getElementById('razorpay-verify-form');
            let isVerifying = false;

            function openCheckoutModal() {
                if (typeof window.Razorpay === 'undefined') {
                    if (banner) {
                        banner.textContent = 'Unable to load Razorpay Checkout script. Please check your internet connection and refresh.';
                        banner.classList.remove('hidden');
                    }
                    return;
                }

                const options = {
                    key: payload.key,
                    amount: payload.amount,
                    currency: payload.currency,
                    name: payload.name,
                    description: payload.description,
                    order_id: payload.order_id,
                    prefill: payload.prefill || {},
                    notes: payload.notes || {},
                    theme: payload.theme || { color: '#5a0506' },
                    handler: function (response) {
                        if (isVerifying) return;
                        isVerifying = true;
                        if (payButton) {
                            payButton.disabled = true;
                            payButton.textContent = 'VERIFYING PAYMENT...';
                        }
                        document.getElementById('rzp_order_id_input').value = response.razorpay_order_id || payload.order_id;
                        document.getElementById('rzp_payment_id_input').value = response.razorpay_payment_id || '';
                        document.getElementById('rzp_signature_input').value = response.razorpay_signature || '';
                        verifyForm.submit();
                    },
                    modal: {
                        ondismiss: function () {
                            if (!isVerifying && banner) {
                                banner.classList.remove('hidden');
                            }
                        }
                    }
                };

                const rzp = new window.Razorpay(options);
                rzp.on('payment.failed', function (response) {
                    if (banner) {
                        const desc = response?.error?.description || 'Payment failed. Please retry or use another payment method.';
                        banner.textContent = desc + ' (For international cards, ensure international e-commerce & 3D Secure are enabled on your card.)';
                        banner.classList.remove('hidden');
                    }
                });
                rzp.open();
            }

            if (payButton) {
                payButton.addEventListener('click', openCheckoutModal);
            }

            window.addEventListener('DOMContentLoaded', function () {
                setTimeout(openCheckoutModal, 150);
            });
        })();
    </script>
</x-app-layout>
