<x-app-layout title="Shop Fine Jewellery & Diamond Rings — Aelina Jewel">
@php
    $baseQuery = collect(request()->only(['q', 'search', 'category', 'color', 'purity', 'price', 'sort', 'collection']))
        ->filter(fn ($v) => filled($v))
        ->all();

    $selectedCategory = $categories->firstWhere('slug', request('category'));
@endphp
<div class="min-h-screen bg-transparent w-full min-w-0">
    <div class="max-w-[1360px] mx-auto px-4 sm:px-6 lg:px-12 xl:px-16 pt-1 sm:pt-2 pb-16 sm:pb-24 w-full min-w-0">

        {{-- ── COMPACT E-COMMERCE CATALOG HEADER ────────────────────────── --}}
        <div class="pt-0 pb-3 sm:pb-4 flex flex-col sm:flex-row sm:items-end justify-between gap-1.5">
            <div>
                <div class="flex items-center space-x-2 text-[9px] uppercase tracking-[0.26em] font-medium text-[#8E877D] mb-0.5">
                    <span class="w-5 h-[1px] bg-[#D9D2C5] inline-block"></span>
                    <span>THE INDEX</span>
                </div>

                <h1 class="font-editorial text-2xl sm:text-3xl lg:text-[34px] text-[#1C1917] font-light leading-[1.12] tracking-tight">
                    @if($selectedCategory)
                        {{ $selectedCategory->name }}
                    @else
                        Every piece, <em class="italic font-normal">one of one.</em>
                    @endif
                </h1>
            </div>

            <p class="hidden sm:block text-[10px] uppercase tracking-[0.2em] text-[#8E877D] font-medium pb-1">
                Hallmarked Gold &middot; Certified Diamonds
            </p>
        </div>

        {{-- ── SEARCH RESULTS BANNER ────────────────────────────────── --}}
        @if(request()->filled('search') || request()->filled('q'))
            @php
                $searchQuery = request('search') ?: request('q');
            @endphp
            <div class="mb-4 px-5 py-3.5 rounded-3xl bg-white/60 backdrop-blur-xs border border-[#E5DFD3] flex flex-col sm:flex-row sm:items-center justify-between gap-3 animate-fade-up">
                <div class="space-y-0.5">
                    <p class="text-[9.5px] uppercase tracking-[0.2em] text-[#8E877D] font-bold">Search Results</p>
                    <h2 class="font-editorial text-xl text-[#1C1917]">
                        Showing results for &ldquo;{{ $searchQuery }}&rdquo;
                        <span class="text-xs font-sans font-normal text-[#8E877D] ml-2">({{ $products->total() }} {{ Str::plural('piece', $products->total()) }} found)</span>
                    </h2>
                </div>
                <a href="{{ route('shop.index') }}" class="inline-flex items-center justify-center rounded-full bg-[#1C1917] px-5 py-2.5 text-[10px] uppercase tracking-[0.22em] font-medium text-white hover:bg-[#AD9575] transition-all shadow-xs">
                    Clear Search
                </a>
            </div>
        @endif

        {{-- ── ATELIER FILTER & SORT TOOLBAR ─────────────────────── --}}
        @php
            $selectedColor = \App\Models\Product::normalizeMetalColor(request('color'));

            $purityOptions = [
                '10KT Gold' => '10KT Gold',
                '14KT Gold' => '14KT Gold',
                '18KT Gold' => '18KT Gold',
                '22KT Gold' => '22KT Gold',
                '925 Silver' => '925 Silver',
            ];
            $purityAliasMap = [
                '10kt' => '10KT Gold', '10k' => '10KT Gold', '10kt gold' => '10KT Gold',
                '14kt' => '14KT Gold', '14k' => '14KT Gold', '14kt gold' => '14KT Gold',
                '18kt' => '18KT Gold', '18k' => '18KT Gold', '18kt gold' => '18KT Gold',
                '22kt' => '22KT Gold', '22k' => '22KT Gold', '22kt gold' => '22KT Gold',
                'silver' => '925 Silver', '925' => '925 Silver', '925 silver' => '925 Silver',
            ];
            $rawPurity = request('purity');
            $selectedPurity = $rawPurity ? ($purityAliasMap[strtolower(trim($rawPurity))] ?? $rawPurity) : null;

            $priceOptions = [
                'under_15000' => 'Under ₹ 15,000',
                'under_50000' => 'Under ₹ 50,000',
                'under_150000' => 'Under ₹ 1,50,000',
                'under_500000' => 'Under ₹ 5,00,000',
            ];
            $selectedPrice = request('price');

            $sortOptions = [
                'curated' => 'Curated',
                'latest' => 'Newest First',
                'price_low' => 'Price: Low to High',
                'price_high' => 'Price: High to Low',
            ];
            $currentSort = request('sort', 'curated');
            if (!array_key_exists($currentSort, $sortOptions)) {
                $currentSort = 'curated';
            }

            $metalTones = [
                [
                    'value' => 'Yellow Gold',
                    'short' => 'Yellow',
                    'style' => 'background: linear-gradient(135deg, #FFE082 0%, #D4AF37 55%, #B8860B 100%);',
                ],
                [
                    'value' => 'White Gold',
                    'short' => 'White',
                    'style' => 'background: linear-gradient(135deg, #FFFFFF 0%, #E8E8E8 55%, #BDBDBD 100%);',
                ],
                [
                    'value' => 'Rose Gold',
                    'short' => 'Rose',
                    'style' => 'background: linear-gradient(135deg, #FAD0C4 0%, #E8A598 55%, #C97D6B 100%);',
                ],
            ];
            $activeToneConfig = collect($metalTones)->firstWhere('value', $selectedColor);
            $hasActiveFilters = request()->filled('category') || request()->filled('color') || request()->filled('purity') || request()->filled('price');
        @endphp

        @php
            $activeDrawerFilterCount = (int) filled($selectedCategory) + (int) filled($selectedColor) + (int) filled($selectedPurity) + (int) filled($selectedPrice);
            $dropdownAlpine = "{
                open: false,
                closeTimer: null,
                canHover() { return window.matchMedia('(hover: hover) and (pointer: fine)').matches; },
                openOnHover() { if (this.canHover()) { clearTimeout(this.closeTimer); this.open = true; } },
                closeOnLeave() { if (this.canHover()) { this.closeTimer = setTimeout(() => { this.open = false; }, 130); } }
            }";
        @endphp
        <div x-data="{ stuck: false }"
             @scroll.window.passive="stuck = (window.scrollY || document.documentElement.scrollTop) > 160"
             class="sticky top-[84px] sm:top-[94px] z-40 mb-5">

            <div :class="{ 'is-stuck': stuck }"
                 class="glass-filter-dock w-full rounded-full px-2 lg:px-5 py-1 lg:py-2 transition-all duration-300">

                {{-- Mobile Sticky Bar: Sleek Compact [ ⇅ Sort | 🎛 Filter ] Capsule --}}
                <div class="flex lg:hidden items-center justify-between">
                    <button type="button"
                            @click="$dispatch('open-mobile-filters', { tab: 'sort' })"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 h-7 rounded-full text-[9.5px] uppercase tracking-[0.16em] font-medium text-[#1C1917] active:bg-[#EFECE4]/80 transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5 stroke-[1.75]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5L7.5 3m0 0L12 7.5M7.5 3v13.5m13.5 0L16.5 21m0 0L12 16.5m4.5 4.5V7.5" />
                        </svg>
                        <span>Sort</span>
                        @if($currentSort !== 'curated')
                            <span class="w-1.5 h-1.5 rounded-full bg-[#B89452]"></span>
                        @endif
                    </button>

                    <span class="h-3.5 w-px bg-[#DFD9CE] shrink-0" aria-hidden="true"></span>

                    <button type="button"
                            @click="$dispatch('open-mobile-filters', { tab: 'category' })"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 h-7 rounded-full text-[9.5px] uppercase tracking-[0.16em] font-medium text-[#1C1917] active:bg-[#EFECE4]/80 transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5 stroke-[1.75]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                        </svg>
                        <span>Filter</span>
                        @if($activeDrawerFilterCount > 0)
                            <span class="inline-flex items-center justify-center min-w-[16px] h-[16px] px-1 rounded-full bg-[#1C1917] text-white text-[8.5px] font-semibold leading-none">{{ $activeDrawerFilterCount }}</span>
                        @endif
                    </button>
                </div>

                <div class="hidden lg:flex items-center justify-between gap-4">

                    {{-- Desktop Left Cluster: Quiet-Luxury Uniform Dropdowns (Category · Metal · Purity · Price) + Inline Clear --}}
                    <div class="flex items-center gap-1.5 min-w-0">

                        {{-- 1. Category Dropdown (Hover + Click) --}}
                        <div class="relative"
                             x-data="{{ $dropdownAlpine }}"
                             @mouseenter="openOnHover()"
                             @mouseleave="closeOnLeave()"
                             @click.outside="open = false"
                             @keydown.escape.window="open = false">
                            <button type="button"
                                    @click="clearTimeout(closeTimer); open = !open"
                                    aria-haspopup="true"
                                    :aria-expanded="open"
                                    class="inline-flex items-center gap-1.5 h-8 rounded-full px-3.5 text-[10px] uppercase tracking-[0.15em] transition-colors duration-200 cursor-pointer {{ $selectedCategory ? 'bg-[#EFEAE0] text-[#1C1917] font-semibold ring-1 ring-[#C7A46B]/55' : 'text-[#4A443C] font-medium hover:text-[#1C1917] hover:bg-[#EFECE4]/70' }}">
                                <span class="truncate">{{ $selectedCategory?->name ?? 'All Categories' }}</span>
                                <svg class="w-3 h-3 shrink-0 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div x-show="open"
                                 x-cloak
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                 class="absolute left-0 top-full pt-2.5 z-50">
                                <div class="glass-filter-menu no-scrollbar min-w-[225px] max-h-72 overflow-y-auto overflow-x-hidden rounded-2xl p-1.5 space-y-0.5">
                                    <a href="{{ route('shop.index', collect($baseQuery)->except(['category', 'page'])->all()) }}"
                                       class="flex items-center justify-between px-3.5 py-2 rounded-xl text-[10px] uppercase tracking-[0.16em] transition-colors {{ !$selectedCategory ? 'bg-[#EFECE4] text-[#1C1917] font-semibold' : 'text-[#575047] hover:bg-white hover:text-[#1C1917]' }}">
                                        <span>All Categories</span>
                                        @if(!$selectedCategory)
                                            <span class="text-[#B87333]">&#10003;</span>
                                        @endif
                                    </a>
                                    @foreach($categories as $cat)
                                        @php $isCatActive = request('category') === $cat->slug; @endphp
                                        <a href="{{ route('shop.index', array_merge(collect($baseQuery)->except(['page'])->all(), ['category' => $cat->slug])) }}"
                                           class="flex items-center justify-between px-3.5 py-2 rounded-xl text-[10px] uppercase tracking-[0.16em] transition-colors {{ $isCatActive ? 'bg-[#EFECE4] text-[#1C1917] font-semibold' : 'text-[#4A443C] hover:bg-white hover:text-[#1C1917]' }}">
                                            <span>{{ $cat->name }}</span>
                                            @if($isCatActive)
                                                <span class="text-[#B87333]">&#10003;</span>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        {{-- 2. Metal Tone Dropdown (Hover + Click with Metallic Swatches) --}}
                        <div class="relative"
                             x-data="{{ $dropdownAlpine }}"
                             @mouseenter="openOnHover()"
                             @mouseleave="closeOnLeave()"
                             @click.outside="open = false"
                             @keydown.escape.window="open = false">
                            <button type="button"
                                    @click="clearTimeout(closeTimer); open = !open"
                                    aria-haspopup="true"
                                    :aria-expanded="open"
                                    class="inline-flex items-center gap-1.5 h-8 rounded-full px-3.5 text-[10px] uppercase tracking-[0.15em] transition-colors duration-200 cursor-pointer {{ $selectedColor ? 'bg-[#EFEAE0] text-[#1C1917] font-semibold ring-1 ring-[#C7A46B]/55' : 'text-[#4A443C] font-medium hover:text-[#1C1917] hover:bg-[#EFECE4]/70' }}">
                                @if($activeToneConfig)
                                    <span class="w-2.5 h-2.5 rounded-full ring-1 ring-[#1C1917]/20 shrink-0" style="{{ $activeToneConfig['style'] }}"></span>
                                @endif
                                <span class="truncate">{{ $selectedColor ?? 'Metal Tone' }}</span>
                                <svg class="w-3 h-3 shrink-0 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div x-show="open"
                                 x-cloak
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                 class="absolute left-0 top-full pt-2.5 z-50">
                                <div class="glass-filter-menu min-w-[195px] overflow-hidden rounded-2xl p-1.5 space-y-0.5">
                                    <a href="{{ route('shop.index', collect($baseQuery)->except(['color', 'page'])->all()) }}"
                                       class="flex items-center justify-between px-3.5 py-2 rounded-xl text-[10px] uppercase tracking-[0.16em] transition-colors {{ !$selectedColor ? 'bg-[#EFECE4] text-[#1C1917] font-semibold' : 'text-[#575047] hover:bg-white hover:text-[#1C1917]' }}">
                                        <span>All Metal Tones</span>
                                        @if(!$selectedColor)
                                            <span class="text-[#B87333]">&#10003;</span>
                                        @endif
                                    </a>
                                    @foreach($metalTones as $tone)
                                        @php $isToneActive = $selectedColor && strcasecmp($selectedColor, $tone['value']) === 0; @endphp
                                        <a href="{{ route('shop.index', array_merge(collect($baseQuery)->except(['page'])->all(), ['color' => $tone['value']])) }}"
                                           title="Filter by {{ $tone['value'] }}"
                                           aria-label="Filter by {{ $tone['value'] }}"
                                           class="flex items-center justify-between px-3.5 py-2 rounded-xl text-[10px] uppercase tracking-[0.16em] transition-colors {{ $isToneActive ? 'bg-[#EFECE4] text-[#1C1917] font-semibold' : 'text-[#4A443C] hover:bg-white hover:text-[#1C1917]' }}">
                                            <span class="inline-flex items-center gap-2">
                                                <span class="w-3 h-3 rounded-full ring-1 ring-[#1C1917]/20 shrink-0" style="{{ $tone['style'] }}"></span>
                                                <span>{{ $tone['value'] }}</span>
                                            </span>
                                            @if($isToneActive)
                                                <span class="text-[#B87333]">&#10003;</span>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        {{-- 3. Purity Dropdown (Hover + Click) --}}
                        <div class="relative"
                             x-data="{{ $dropdownAlpine }}"
                             @mouseenter="openOnHover()"
                             @mouseleave="closeOnLeave()"
                             @click.outside="open = false"
                             @keydown.escape.window="open = false">
                            <button type="button"
                                    @click="clearTimeout(closeTimer); open = !open"
                                    aria-haspopup="true"
                                    :aria-expanded="open"
                                    class="inline-flex items-center gap-1.5 h-8 rounded-full px-3.5 text-[10px] uppercase tracking-[0.15em] transition-colors duration-200 cursor-pointer {{ $selectedPurity ? 'bg-[#EFEAE0] text-[#1C1917] font-semibold ring-1 ring-[#C7A46B]/55' : 'text-[#4A443C] font-medium hover:text-[#1C1917] hover:bg-[#EFECE4]/70' }}">
                                <span class="truncate">{{ $selectedPurity ?? 'Purity' }}</span>
                                <svg class="w-3 h-3 shrink-0 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div x-show="open"
                                 x-cloak
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                 class="absolute left-0 top-full pt-2.5 z-50">
                                <div class="glass-filter-menu min-w-[190px] overflow-hidden rounded-2xl p-1.5 space-y-0.5">
                                    <a href="{{ route('shop.index', collect($baseQuery)->except(['purity', 'page'])->all()) }}"
                                       class="flex items-center justify-between px-3.5 py-2 rounded-xl text-[10px] uppercase tracking-[0.16em] transition-colors {{ !$selectedPurity ? 'bg-[#EFECE4] text-[#1C1917] font-semibold' : 'text-[#575047] hover:bg-white hover:text-[#1C1917]' }}">
                                        <span>All Purities</span>
                                        @if(!$selectedPurity)
                                            <span class="text-[#B87333]">&#10003;</span>
                                        @endif
                                    </a>
                                    @foreach($purityOptions as $val => $label)
                                        @php $isPurityActive = $selectedPurity === $val; @endphp
                                        <a href="{{ route('shop.index', array_merge(collect($baseQuery)->except(['page'])->all(), ['purity' => $val])) }}"
                                           class="flex items-center justify-between px-3.5 py-2 rounded-xl text-[10px] uppercase tracking-[0.16em] transition-colors {{ $isPurityActive ? 'bg-[#EFECE4] text-[#1C1917] font-semibold' : 'text-[#4A443C] hover:bg-white hover:text-[#1C1917]' }}">
                                            <span>{{ $label }}</span>
                                            @if($isPurityActive)
                                                <span class="text-[#B87333]">&#10003;</span>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        {{-- 4. Price Dropdown (Hover + Click) --}}
                        <div class="relative"
                             x-data="{{ $dropdownAlpine }}"
                             @mouseenter="openOnHover()"
                             @mouseleave="closeOnLeave()"
                             @click.outside="open = false"
                             @keydown.escape.window="open = false">
                            <button type="button"
                                    @click="clearTimeout(closeTimer); open = !open"
                                    aria-haspopup="true"
                                    :aria-expanded="open"
                                    class="inline-flex items-center gap-1.5 h-8 rounded-full px-3.5 text-[10px] uppercase tracking-[0.15em] transition-colors duration-200 cursor-pointer {{ $selectedPrice ? 'bg-[#EFEAE0] text-[#1C1917] font-semibold ring-1 ring-[#C7A46B]/55' : 'text-[#4A443C] font-medium hover:text-[#1C1917] hover:bg-[#EFECE4]/70' }}">
                                <span class="truncate">{{ $priceOptions[$selectedPrice] ?? 'Price' }}</span>
                                <svg class="w-3 h-3 shrink-0 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div x-show="open"
                                 x-cloak
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                 class="absolute left-0 top-full pt-2.5 z-50">
                                <div class="glass-filter-menu min-w-[205px] overflow-hidden rounded-2xl p-1.5 space-y-0.5">
                                    <a href="{{ route('shop.index', collect($baseQuery)->except(['price', 'page'])->all()) }}"
                                       class="flex items-center justify-between px-3.5 py-2 rounded-xl text-[10px] uppercase tracking-[0.16em] transition-colors {{ !$selectedPrice ? 'bg-[#EFECE4] text-[#1C1917] font-semibold' : 'text-[#575047] hover:bg-white hover:text-[#1C1917]' }}">
                                        <span>All Ranges</span>
                                        @if(!$selectedPrice)
                                            <span class="text-[#B87333]">&#10003;</span>
                                        @endif
                                    </a>
                                    @foreach($priceOptions as $val => $label)
                                        @php $isPriceActive = $selectedPrice === $val; @endphp
                                        <a href="{{ route('shop.index', array_merge(collect($baseQuery)->except(['page'])->all(), ['price' => $val])) }}"
                                           class="flex items-center justify-between px-3.5 py-2 rounded-xl text-[10px] uppercase tracking-[0.16em] transition-colors {{ $isPriceActive ? 'bg-[#EFECE4] text-[#1C1917] font-semibold' : 'text-[#4A443C] hover:bg-white hover:text-[#1C1917]' }}">
                                            <span>{{ $label }}</span>
                                            @if($isPriceActive)
                                                <span class="text-[#B87333]">&#10003;</span>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        {{-- 5. Subtle Inline Clear Action (Only when filters active — no duplicate chip row below) --}}
                        @if($hasActiveFilters)
                            <span class="h-4 w-px bg-[#DFD9CE] mx-0.5 shrink-0" aria-hidden="true"></span>
                            <a href="{{ route('shop.index', request()->only(['q', 'search', 'collection'])) }}"
                               title="Clear all active filters"
                               class="inline-flex items-center gap-1.5 h-8 px-3 rounded-full text-[10px] uppercase tracking-[0.15em] leading-none font-medium text-[#787066] hover:text-[#1C1917] hover:bg-[#EFECE4]/75 transition-colors shrink-0">
                                <span>Clear</span>
                                <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </a>
                        @endif
                    </div>

                    {{-- Right Side Desktop: Sort --}}
                    <div class="flex items-center ml-auto shrink-0">

                        <div class="relative"
                             x-data="{{ $dropdownAlpine }}"
                             @mouseenter="openOnHover()"
                             @mouseleave="closeOnLeave()"
                             @click.outside="open = false"
                             @keydown.escape.window="open = false">
                            <button type="button"
                                    @click="clearTimeout(closeTimer); open = !open"
                                    aria-haspopup="true"
                                    :aria-expanded="open"
                                    class="inline-flex items-center gap-1.5 h-8 rounded-full px-3.5 text-[10px] uppercase tracking-[0.15em] font-medium text-[#1C1917] hover:bg-[#EFECE4]/70 transition-colors duration-200 cursor-pointer {{ $currentSort !== 'curated' ? 'bg-[#EFEAE0] ring-1 ring-[#C7A46B]/55' : '' }}">
                                <span><span class="text-[#8E877D]">Sort:</span> <span class="font-semibold">{{ $sortOptions[$currentSort] }}</span></span>
                                <svg class="w-3 h-3 shrink-0 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div x-show="open"
                                 x-cloak
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                 class="absolute right-0 top-full pt-2.5 z-50">
                                <div class="glass-filter-menu min-w-[205px] overflow-hidden rounded-2xl p-1.5 space-y-0.5">
                                    @foreach($sortOptions as $val => $label)
                                        @php $isSortActive = $currentSort === $val; @endphp
                                        <a href="{{ route('shop.index', array_merge(collect($baseQuery)->except(['page'])->all(), ['sort' => $val])) }}"
                                           class="flex items-center justify-between px-3.5 py-2 rounded-xl text-[10px] uppercase tracking-[0.16em] transition-colors {{ $isSortActive ? 'bg-[#EFECE4] text-[#1C1917] font-semibold' : 'text-[#4A443C] hover:bg-white hover:text-[#1C1917]' }}">
                                            <span>{{ $label }}</span>
                                            @if($isSortActive)
                                                <span class="text-[#B87333]">&#10003;</span>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <style>
            @keyframes luxuryShimmer {
                0% { transform: translateX(-100%); }
                100% { transform: translateX(100%); }
            }
            .animate-luxury-shimmer {
                animation: luxuryShimmer 1.6s infinite ease-in-out;
            }
        </style>

        {{-- ── PRODUCT GRID WITH INFINITE SCROLL & SKELETON LOADERS ── --}}
        @if($products->count() > 0)
            <div x-data="{
                    nextPageUrl: @js($products->nextPageUrl()),
                    hasMore: @js($products->hasMorePages()),
                    loading: false,
                    observer: null,
                    init() {
                        this.setupObserver();
                    },
                    setupObserver() {
                        if (!this.hasMore || !this.nextPageUrl) return;
                        if (this.observer) this.observer.disconnect();

                        this.observer = new IntersectionObserver((entries) => {
                            if (entries[0] && entries[0].isIntersecting && !this.loading && this.hasMore && this.nextPageUrl) {
                                this.loadMore();
                            }
                        }, {
                            rootMargin: '300px 0px'
                        });

                        this.$nextTick(() => {
                            if (this.$refs.scrollTrigger) {
                                this.observer.observe(this.$refs.scrollTrigger);
                            }
                        });
                    },
                    async loadMore() {
                        if (this.loading || !this.hasMore || !this.nextPageUrl) return;
                        this.loading = true;

                        try {
                            const url = new URL(this.nextPageUrl, window.location.origin);
                            url.searchParams.set('ajax', '1');

                            const res = await fetch(url.toString(), {
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json'
                                }
                            });

                            if (!res.ok) throw new Error('Network error');

                            const data = await res.json();

                            if (data.html && this.$refs.productGrid) {
                                const tempDiv = document.createElement('div');
                                tempDiv.innerHTML = data.html;
                                const newCards = Array.from(tempDiv.children);
                                newCards.forEach(card => {
                                    this.$refs.productGrid.appendChild(card);
                                    if (window.Alpine) {
                                        window.Alpine.initTree(card);
                                    }
                                });
                            }

                            this.hasMore = !!data.has_more;
                            this.nextPageUrl = data.next_page_url;

                            if (this.hasMore && this.nextPageUrl) {
                                this.$nextTick(() => this.setupObserver());
                            } else if (this.observer) {
                                this.observer.disconnect();
                            }
                        } catch (e) {
                            console.error('Infinite scroll error:', e);
                        } finally {
                            this.loading = false;
                        }
                    }
                 }"
                 class="w-full">

                {{-- Product Grid Container (2 columns on mobile e-commerce layout) --}}
                <div x-ref="productGrid" class="grid grid-cols-2 lg:grid-cols-3 gap-x-3.5 gap-y-7 sm:gap-x-6 sm:gap-y-10 lg:gap-x-8 lg:gap-y-12 pt-2 sm:pt-4 pb-8">
                    @include('shop.partials.product-grid-items', ['products' => $products, 'wishlistIds' => $wishlistIds])
                </div>

                {{-- Skeleton Loading Grid (Shown during scroll fetching) --}}
                <div x-show="loading" x-cloak class="grid grid-cols-2 lg:grid-cols-3 gap-x-3.5 gap-y-7 sm:gap-x-6 sm:gap-y-10 lg:gap-x-8 lg:gap-y-12 pb-12 transition-opacity duration-300">
                    @for($i = 0; $i < 4; $i++)
                        <div class="space-y-3 sm:space-y-4 animate-pulse">
                            {{-- Skeleton Image Card with Luxury Shimmer --}}
                            <div class="relative overflow-hidden aspect-[4/5] rounded-[1.25rem] sm:rounded-[2rem] bg-[#EFECE6] border border-[#DFD9CE]/50">
                                <div class="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/50 to-transparent animate-luxury-shimmer"></div>
                                <div class="absolute bottom-4 left-4 flex gap-1.5 px-3 py-1.5 rounded-full bg-white/60">
                                    <div class="w-3.5 h-3.5 rounded-full bg-[#DFD9CE]"></div>
                                    <div class="w-3.5 h-3.5 rounded-full bg-[#DFD9CE]"></div>
                                    <div class="w-3.5 h-3.5 rounded-full bg-[#DFD9CE]"></div>
                                </div>
                            </div>
                            {{-- Skeleton Typography Bars --}}
                            <div class="flex items-start justify-between gap-3 px-1 pt-1">
                                <div class="space-y-2 flex-1">
                                    <div class="h-4 bg-[#E5DFD3] rounded-full w-3/4"></div>
                                    <div class="h-3 bg-[#EAE4D9] rounded-full w-1/2"></div>
                                </div>
                                <div class="h-4 bg-[#E5DFD3] rounded-full w-20 shrink-0"></div>
                            </div>
                        </div>
                    @endfor
                </div>

                {{-- Intersection Observer Sentinel Trigger --}}
                <div x-ref="scrollTrigger" class="h-10 w-full pointer-events-none"></div>

                {{-- End of Catalog Subtle Indicator --}}
                <div x-show="!hasMore" class="text-center pt-6 pb-14">
                    <span class="inline-flex items-center justify-center border border-[#DFD9CE] text-[#8E877D] text-[10px] uppercase tracking-[0.25em] font-medium px-8 py-3 rounded-full bg-white/60 shadow-2xs cursor-default">
                        ALL PIECES SHOWN
                    </span>
                </div>
            </div>
        @else
            <div class="py-24 text-center space-y-4">
                <p class="font-editorial text-4xl italic text-[#1C1917]">No pieces found.</p>
                <p class="text-sm text-[#78716C] font-light">Try adjusting your filters or search keywords.</p>
                <a href="{{ route('shop.index') }}"
                   class="inline-block mt-4 border border-[#1C1917] text-[#1C1917] text-[10.5px] uppercase tracking-[0.22em] font-semibold px-8 py-3.5 rounded-full hover:bg-[#1C1917] hover:text-white transition-colors">
                    CLEAR FILTERS
                </a>
            </div>
        @endif

    </div>
</div>

{{-- ── LUXURY SPLIT-RAIL MOBILE FILTER BOTTOM SHEET (Sits cleanly above Navbar & WhatsApp) ── --}}
<div x-data="{
        open: false,
        tab: 'category',
        selCategory: @js(request('category', '')),
        selColor: @js($selectedColor ?? ''),
        selPurity: @js($selectedPurity ?? ''),
        selPrice: @js($selectedPrice ?? ''),
        selSort: @js($currentSort ?? 'curated'),
        baseUrl: @js(route('shop.index')),
        preservedQuery: @js(request()->only(['q', 'search', 'collection'])),
        openSheet(detail) {
            if (detail && detail.tab) {
                this.tab = detail.tab;
            } else {
                this.tab = 'category';
            }
            this.open = true;
            document.body.classList.add('overflow-hidden');
        },
        closeSheet() {
            this.open = false;
            document.body.classList.remove('overflow-hidden');
        },
        resetDraft() {
            this.selCategory = '';
            this.selColor = '';
            this.selPurity = '';
            this.selPrice = '';
            this.selSort = 'curated';
        },
        applyFilters() {
            const params = new URLSearchParams();
            for (const [k, v] of Object.entries(this.preservedQuery || {})) {
                if (v) params.set(k, v);
            }
            if (this.selCategory) params.set('category', this.selCategory);
            if (this.selColor) params.set('color', this.selColor);
            if (this.selPurity) params.set('purity', this.selPurity);
            if (this.selPrice) params.set('price', this.selPrice);
            if (this.selSort && this.selSort !== 'curated') params.set('sort', this.selSort);
            const qs = params.toString();
            this.closeSheet();
            window.location.href = qs ? `${this.baseUrl}?${qs}` : this.baseUrl;
        }
     }"
     @open-mobile-filters.window="openSheet($event.detail)"
     @keydown.escape.window="if (open) closeSheet()"
     x-show="open"
     x-cloak
     class="lg:hidden fixed inset-0 z-[9998] flex flex-col justify-end"
     role="dialog"
     aria-modal="true"
     aria-label="Filter and sort jewellery">

    {{-- Scrim Backdrop --}}
    <div x-show="open"
         x-transition:enter="transition-opacity ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="closeSheet()"
         class="absolute inset-0 bg-black/50 backdrop-blur-xs"></div>

    {{-- Slide-Up Sheet Panel --}}
    <div x-show="open"
         x-transition:enter="transition ease-out duration-250"
         x-transition:enter-start="translate-y-full"
         x-transition:enter-end="translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="translate-y-0"
         x-transition:leave-end="translate-y-full"
         class="relative w-full max-h-[80vh] rounded-t-[1.75rem] bg-[#FAF8F5] shadow-2xl flex flex-col overflow-hidden">

        {{-- Sheet Header --}}
        <div class="flex items-center justify-between px-5 py-4 bg-white border-b border-[#E5DFD3]">
            <div>
                <p class="text-[9.5px] uppercase tracking-[0.22em] font-semibold text-[#8E877D]">Refine Collection</p>
                <p class="font-editorial text-lg text-[#1C1917] leading-tight">{{ $products->total() }} {{ \Illuminate\Support\Str::plural('Piece', $products->total()) }}</p>
            </div>
            <button type="button"
                    @click="closeSheet()"
                    aria-label="Close filters"
                    class="w-9 h-9 rounded-full bg-[#FAF8F5] border border-[#DFD9CE] flex items-center justify-center text-[#1C1917]">
                <svg class="w-4 h-4 stroke-[2]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Split-Rail Body --}}
        <div class="flex flex-1 min-h-[290px] max-h-[54vh] overflow-hidden border-b border-[#E5DFD3]">

            {{-- Left Dimension Tabs --}}
            <div class="w-[38%] bg-[#F2ECE2] overflow-y-auto no-scrollbar divide-y divide-[#E5DFD3]/60 shrink-0">
                <button type="button" @click="tab = 'category'"
                        :class="tab === 'category' ? 'bg-[#FAF8F5] text-[#1C1917] font-semibold border-l-[3px] border-[#1C1917]' : 'text-[#575047]'"
                        class="w-full text-left px-3.5 py-3.5 text-[10px] uppercase tracking-[0.14em] flex items-center justify-between transition-colors">
                    <span>Category</span>
                    <span x-show="selCategory" class="w-1.5 h-1.5 rounded-full bg-[#C7A46B]"></span>
                </button>
                <button type="button" @click="tab = 'color'"
                        :class="tab === 'color' ? 'bg-[#FAF8F5] text-[#1C1917] font-semibold border-l-[3px] border-[#1C1917]' : 'text-[#575047]'"
                        class="w-full text-left px-3.5 py-3.5 text-[10px] uppercase tracking-[0.14em] flex items-center justify-between transition-colors">
                    <span>Metal Tone</span>
                    <span x-show="selColor" class="w-1.5 h-1.5 rounded-full bg-[#C7A46B]"></span>
                </button>
                <button type="button" @click="tab = 'purity'"
                        :class="tab === 'purity' ? 'bg-[#FAF8F5] text-[#1C1917] font-semibold border-l-[3px] border-[#1C1917]' : 'text-[#575047]'"
                        class="w-full text-left px-3.5 py-3.5 text-[10px] uppercase tracking-[0.14em] flex items-center justify-between transition-colors">
                    <span>Purity</span>
                    <span x-show="selPurity" class="w-1.5 h-1.5 rounded-full bg-[#C7A46B]"></span>
                </button>
                <button type="button" @click="tab = 'price'"
                        :class="tab === 'price' ? 'bg-[#FAF8F5] text-[#1C1917] font-semibold border-l-[3px] border-[#1C1917]' : 'text-[#575047]'"
                        class="w-full text-left px-3.5 py-3.5 text-[10px] uppercase tracking-[0.14em] flex items-center justify-between transition-colors">
                    <span>Price</span>
                    <span x-show="selPrice" class="w-1.5 h-1.5 rounded-full bg-[#C7A46B]"></span>
                </button>
                <button type="button" @click="tab = 'sort'"
                        :class="tab === 'sort' ? 'bg-[#FAF8F5] text-[#1C1917] font-semibold border-l-[3px] border-[#1C1917]' : 'text-[#575047]'"
                        class="w-full text-left px-3.5 py-3.5 text-[10px] uppercase tracking-[0.14em] flex items-center justify-between transition-colors">
                    <span>Sort By</span>
                    <span x-show="selSort && selSort !== 'curated'" class="w-1.5 h-1.5 rounded-full bg-[#C7A46B]"></span>
                </button>
            </div>

            {{-- Right Option List --}}
            <div class="w-[62%] bg-[#FAF8F5] overflow-y-auto no-scrollbar p-2.5 space-y-1">
                {{-- Tab: Category --}}
                <div x-show="tab === 'category'" class="space-y-1">
                    <button type="button" @click="selCategory = ''"
                            :class="!selCategory ? 'bg-[#EFECE4] text-[#1C1917] font-semibold' : 'text-[#4A443C]'"
                            class="w-full min-h-[42px] px-3 py-2 rounded-xl flex items-center justify-between text-left text-[10.5px] uppercase tracking-[0.14em]">
                        <span>All Categories</span>
                        <span x-show="!selCategory" class="text-[#B87333]">&#10003;</span>
                    </button>
                    @foreach($categories as $cat)
                        <button type="button" @click="selCategory = @js($cat->slug)"
                                :class="selCategory === @js($cat->slug) ? 'bg-[#EFECE4] text-[#1C1917] font-semibold' : 'text-[#4A443C]'"
                                class="w-full min-h-[42px] px-3 py-2 rounded-xl flex items-center justify-between text-left text-[10.5px] uppercase tracking-[0.14em]">
                            <span>{{ $cat->name }}</span>
                            <span x-show="selCategory === @js($cat->slug)" class="text-[#B87333]">&#10003;</span>
                        </button>
                    @endforeach
                </div>

                {{-- Tab: Metal Tone --}}
                <div x-show="tab === 'color'" class="space-y-1">
                    <button type="button" @click="selColor = ''"
                            :class="!selColor ? 'bg-[#EFECE4] text-[#1C1917] font-semibold' : 'text-[#4A443C]'"
                            class="w-full min-h-[42px] px-3 py-2 rounded-xl flex items-center justify-between text-left text-[10.5px] uppercase tracking-[0.14em]">
                        <span>All Metal Tones</span>
                        <span x-show="!selColor" class="text-[#B87333]">&#10003;</span>
                    </button>
                    @foreach($metalTones as $tone)
                        <button type="button" @click="selColor = @js($tone['value'])"
                                :class="selColor === @js($tone['value']) ? 'bg-[#EFECE4] text-[#1C1917] font-semibold' : 'text-[#4A443C]'"
                                class="w-full min-h-[42px] px-3 py-2 rounded-xl flex items-center justify-between text-left text-[10.5px] uppercase tracking-[0.14em]">
                            <span class="inline-flex items-center gap-2">
                                <span class="w-3.5 h-3.5 rounded-full ring-1 ring-[#1C1917]/15 shrink-0" style="{{ $tone['style'] }}"></span>
                                <span>{{ $tone['value'] }}</span>
                            </span>
                            <span x-show="selColor === @js($tone['value'])" class="text-[#B87333]">&#10003;</span>
                        </button>
                    @endforeach
                </div>

                {{-- Tab: Gold Purity --}}
                <div x-show="tab === 'purity'" class="space-y-1">
                    <button type="button" @click="selPurity = ''"
                            :class="!selPurity ? 'bg-[#EFECE4] text-[#1C1917] font-semibold' : 'text-[#4A443C]'"
                            class="w-full min-h-[42px] px-3 py-2 rounded-xl flex items-center justify-between text-left text-[10.5px] uppercase tracking-[0.14em]">
                        <span>All Purities</span>
                        <span x-show="!selPurity" class="text-[#B87333]">&#10003;</span>
                    </button>
                    @foreach($purityOptions as $val => $label)
                        <button type="button" @click="selPurity = @js($val)"
                                :class="selPurity === @js($val) ? 'bg-[#EFECE4] text-[#1C1917] font-semibold' : 'text-[#4A443C]'"
                                class="w-full min-h-[42px] px-3 py-2 rounded-xl flex items-center justify-between text-left text-[10.5px] uppercase tracking-[0.14em]">
                            <span>{{ $label }}</span>
                            <span x-show="selPurity === @js($val)" class="text-[#B87333]">&#10003;</span>
                        </button>
                    @endforeach
                </div>

                {{-- Tab: Price Range --}}
                <div x-show="tab === 'price'" class="space-y-1">
                    <button type="button" @click="selPrice = ''"
                            :class="!selPrice ? 'bg-[#EFECE4] text-[#1C1917] font-semibold' : 'text-[#4A443C]'"
                            class="w-full min-h-[42px] px-3 py-2 rounded-xl flex items-center justify-between text-left text-[10.5px] uppercase tracking-[0.14em]">
                        <span>All Ranges</span>
                        <span x-show="!selPrice" class="text-[#B87333]">&#10003;</span>
                    </button>
                    @foreach($priceOptions as $val => $label)
                        <button type="button" @click="selPrice = @js($val)"
                                :class="selPrice === @js($val) ? 'bg-[#EFECE4] text-[#1C1917] font-semibold' : 'text-[#4A443C]'"
                                class="w-full min-h-[42px] px-3 py-2 rounded-xl flex items-center justify-between text-left text-[10.5px] uppercase tracking-[0.14em]">
                            <span>{{ $label }}</span>
                            <span x-show="selPrice === @js($val)" class="text-[#B87333]">&#10003;</span>
                        </button>
                    @endforeach
                </div>

                {{-- Tab: Sort By --}}
                <div x-show="tab === 'sort'" class="space-y-1">
                    @foreach($sortOptions as $val => $label)
                        <button type="button" @click="selSort = @js($val)"
                                :class="selSort === @js($val) ? 'bg-[#EFECE4] text-[#1C1917] font-semibold' : 'text-[#4A443C]'"
                                class="w-full min-h-[42px] px-3 py-2 rounded-xl flex items-center justify-between text-left text-[10.5px] uppercase tracking-[0.14em]">
                            <span>{{ $label }}</span>
                            <span x-show="selSort === @js($val)" class="text-[#B87333]">&#10003;</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Pinned Action Footer --}}
        <div class="bg-white px-4 py-3 flex items-center gap-3 shrink-0 pb-[calc(0.75rem+env(safe-area-inset-bottom))]">
            <button type="button"
                    @click="resetDraft()"
                    class="px-5 py-3 rounded-full border border-[#DFD9CE] text-[10px] uppercase tracking-[0.18em] font-semibold text-[#6E675E] hover:text-[#1C1917]">
                Clear All
            </button>
            <button type="button"
                    @click="applyFilters()"
                    class="flex-1 py-3 rounded-full bg-[#1C1917] text-white text-[10px] uppercase tracking-[0.2em] font-semibold shadow-sm hover:bg-[#5a0506] transition-colors">
                Apply Filters
            </button>
        </div>
    </div>
</div>
</x-app-layout>
