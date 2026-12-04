{{-- Items Container --}}
@php
    $displayItems = (isset($cartItems) && $cartItems instanceof \Illuminate\Support\Collection) 
        ? $cartItems->sortByDesc('id') 
        : ($cart ? $cart->items()->orderBy('id', 'desc')->get() : collect());
@endphp
<div class="flex-1 overflow-y-auto px-7 py-6 space-y-6">
    @if($displayItems->count() > 0)
        @foreach($displayItems as $item)
            <div class="flex gap-4 pb-6 border-b border-[#DFD9CE]/40 last:border-b-0">
                {{-- Thumbnail (Strict 80x80 Size Container) --}}
                <div class="w-20 h-20 shrink-0 bg-[#F5F2EB] border border-[#DFD9CE]/60 overflow-hidden rounded-xl" style="width: 80px; height: 80px; min-width: 80px; min-height: 80px; max-width: 80px; max-height: 80px;">
                    @php $itemImg = $item->primary_image_url; @endphp
                    @if($itemImg)
                        <img src="{{ $itemImg }}"
                             alt="{{ $item->product_name }}"
                             class="w-full h-full object-cover"
                             style="width: 100%; height: 100%; object-fit: cover;">
                    @else
                        <div class="w-full h-full flex items-center justify-center text-[10px] text-[#A8A29E] font-medium uppercase tracking-wider">Piece</div>
                    @endif
                </div>

                {{-- Details --}}
                <div class="flex-1 flex flex-col justify-between">
                    <div class="flex justify-between items-start gap-2">
                        <div>
                            <h3 class="font-editorial text-[1.05rem] text-[#1C1917] font-light leading-snug">
                                <a href="{{ route('shop.show', $item->product?->slug ?? '#') }}" class="hover:text-[#8E877D] transition-colors">
                                    {{ $item->product_name }}
                                </a>
                            </h3>
                            @php
                                $optParts = [];
                                if(!empty($item->options['gold_purity'])) $optParts[] = $item->options['gold_purity'];
                                if(!empty($item->options['metal_color'])) $optParts[] = $item->options['metal_color'];
                                if(!empty($item->options['size'])) $optParts[] = $item->options['size'];
                                if(!empty($item->options['diamond_carat'])) $optParts[] = !empty($item->options['side_diamond_carat']) ? ('Center ' . $item->options['diamond_carat'] . ' + Side ' . $item->options['side_diamond_carat']) : $item->options['diamond_carat'];
                                elseif(!empty($item->options['carat'])) $optParts[] = $item->options['carat'];
                                elseif(!empty($item->options['side_diamond_carat'])) $optParts[] = $item->options['side_diamond_carat'];
                                if(!empty($item->options['diamond_clarity'])) $optParts[] = $item->options['diamond_clarity'];
                                elseif(!empty($item->options['clarity'])) $optParts[] = $item->options['clarity'];
                            @endphp
                            <p class="text-[9.5px] uppercase tracking-[0.18em] text-[#8E877D] font-light mt-0.5">
                                @if(count($optParts) > 0)
                                    {{ implode(' · ', $optParts) }}
                                @else
                                    {{ $item->product?->category?->name ?? 'FINE JEWELLERY' }}
                                @endif
                            </p>
                        </div>
                        <span class="font-editorial text-lg text-[#1C1917] font-light whitespace-nowrap">
                            {{ currency_format($item->subtotal) }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between mt-3">
                        {{-- Oval Quantity Pill (Matching Screenshot) --}}
                        <form method="POST" action="{{ route('cart.update') }}" class="cart-drawer-update-form inline-flex items-center">
                            @csrf
                            <input type="hidden" name="item_id" value="{{ $item->id }}">
                            <div class="flex items-center border border-[#DFD9CE] rounded-full px-3 py-1 bg-white gap-3 shadow-2xs">
                                <button type="submit" name="quantity" value="{{ max(0, $item->quantity - 1) }}"
                                        class="text-[#78716C] hover:text-[#1C1917] text-sm leading-none font-light cursor-pointer px-1">−</button>
                                <span class="text-xs font-semibold text-[#1C1917] min-w-[14px] text-center">{{ $item->quantity }}</span>
                                <button type="submit" name="quantity" value="{{ $item->quantity + 1 }}"
                                        class="text-[#78716C] hover:text-[#1C1917] text-sm leading-none font-light cursor-pointer px-1">+</button>
                            </div>
                        </form>

                        {{-- Remove Link --}}
                        <form method="POST" action="{{ route('cart.remove') }}" class="cart-drawer-remove-form inline">
                            @csrf
                            <input type="hidden" name="item_id" value="{{ $item->id }}">
                            <button type="submit"
                                    class="text-[9px] uppercase tracking-[0.22em] text-[#8E877D] hover:text-[#1C1917] font-medium transition-colors cursor-pointer">
                                REMOVE
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    @else
        <div class="py-20 text-center space-y-3">
            <p class="font-editorial text-2xl text-[#1C1917] font-light italic">Still empty.</p>
            <p class="text-xs text-[#8E877D] font-light">Every piece is one of one — begin with the index.</p>
            <a href="{{ route('shop.index') }}" @click="cartOpen = false"
               class="inline-block mt-4 bg-[#1C1917] text-white text-[9.5px] uppercase tracking-[0.25em] font-semibold px-8 py-3 rounded-full hover:bg-[#2D2825] transition-colors shadow-xs">
                BROWSE SHOP
            </a>
        </div>
    @endif
</div>

{{-- Footer (Matching Screenshot) --}}
@if($displayItems->count() > 0)
    <div class="border-t border-[#DFD9CE]/60 px-7 py-6 space-y-4 bg-[#FAF8F5]">
        <div class="flex justify-between items-baseline">
            <span class="text-[9.5px] uppercase tracking-[0.25em] font-semibold text-[#8E877D]">SUBTOTAL</span>
            <span class="font-editorial text-2xl text-[#1C1917] font-light">{{ currency_format($cart->total ?? 0) }}</span>
        </div>
        <p class="text-[8.5px] uppercase tracking-[0.2em] font-medium text-[#8E877D] mt-0.5">SHIPPING CALCULATED AT CHECKOUT</p>

        <div class="space-y-2 pt-2">
            <a href="{{ route('checkout.index') }}"
               class="block w-full bg-[#1C1917] hover:bg-[#2D2825] text-white text-center text-[10px] uppercase tracking-[0.25em] font-semibold py-4 rounded-full transition-all shadow-xs">
                CHECKOUT
            </a>
            <a href="{{ route('cart.index') }}"
               class="block w-full border border-[#DFD9CE] hover:border-[#1C1917] text-[#1C1917] text-center text-[10px] uppercase tracking-[0.25em] font-semibold py-3.5 rounded-full transition-all shadow-2xs">
                VIEW BAG
            </a>
        </div>
    </div>
@endif
