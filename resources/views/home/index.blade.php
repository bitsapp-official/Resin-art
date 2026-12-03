<x-app-layout title="Aelina Jewel — Luxury That Lasts Forever">

    <div class="min-h-screen bg-transparent space-y-14 sm:space-y-20 lg:space-y-24 pb-16 sm:pb-24 overflow-x-clip">

        {{-- ══════════════════════════════════════════════════════════════════
             1. HERO SECTION (Full 100vh Widescreen Carousel Slider)
             ══════════════════════════════════════════════════════════════════ --}}
        @php
            $slidesData = $homeSlides->isNotEmpty() ? $homeSlides->map(function($slide) {
                return [
                    'tag' => $slide->tag ?: 'CERTIFIED NATURAL DIAMONDS & FINE GOLD',
                    'title' => $slide->title,
                    'desc' => $slide->description ?: 'Every piece is a quiet declaration. Crafted in 18KT gold, set with certified natural diamonds — jewellery made to be worn for a lifetime.',
                    'image' => $slide->image_url,
                    'badge_title' => $slide->badge_title ?: 'Natural Diamond Solitaire',
                    'badge_sub' => $slide->badge_sub ?: '18KT Gold · Certified Natural Diamond',
                    'link' => $slide->link ?: route('collections.index'),
                ];
            })->values()->toArray() : [
                [
                    'tag' => 'CERTIFIED NATURAL DIAMONDS & FINE GOLD',
                    'title' => 'Where diamonds meet craftsmanship.',
                    'desc' => 'Every piece is a quiet declaration. Crafted in 18KT gold, set with certified natural diamonds — jewellery made to be worn for a lifetime.',
                    'image' => asset('images/hero/jewellery_solitaire_banner.jpg'),
                    'badge_title' => 'Forever Yours · 2.83ct Solitaire',
                    'badge_sub' => '18KT Gold · Certified Natural Diamond',
                    'link' => route('collections.index'),
                ]
            ];
        @endphp

        <section class="relative w-full overflow-hidden bg-[#1C1917] group" x-data="{
            currentSlide: 0,
            slides: {{ json_encode($slidesData) }},
            timer: null,
            swipeStartX: 0,
            swipeStartY: 0,
            init() {
                if (this.slides.length > 1) {
                    this.startTimer();
                }
            },
            startTimer() {
                if (this.timer) clearInterval(this.timer);
                this.timer = setInterval(() => { this.next(); }, 6000);
            },
            next() {
                this.currentSlide = (this.currentSlide + 1) % this.slides.length;
                this.startTimer();
            },
            prev() {
                this.currentSlide = (this.currentSlide - 1 + this.slides.length) % this.slides.length;
                this.startTimer();
            },
            goTo(index) {
                this.currentSlide = index;
                this.startTimer();
            },
            handleSwipeStart(e) {
                if (this.slides.length <= 1) return;
                if (e.target && e.target.closest('a, button')) return;
                const pt = e.touches ? e.touches[0] : e;
                this.swipeStartX = pt.clientX;
                this.swipeStartY = pt.clientY;
            },
            handleSwipeEnd(e) {
                if (this.slides.length <= 1 || !this.swipeStartX) return;
                const pt = e.changedTouches ? e.changedTouches[0] : e;
                const dx = pt.clientX - this.swipeStartX;
                const dy = pt.clientY - this.swipeStartY;
                this.swipeStartX = 0;
                this.swipeStartY = 0;
                if (Math.abs(dx) > 36 && Math.abs(dx) > Math.abs(dy)) {
                    if (dx < 0) {
                        this.next();
                    } else {
                        this.prev();
                    }
                }
            }
        }">
            {{-- Widescreen 100svh Hero Banner Height Container (Touch Swipe + Drag enabled) --}}
            <div class="relative w-full h-[100svh] min-h-[600px] flex items-center touch-pan-y select-none cursor-grab active:cursor-grabbing"
                 @touchstart.passive="handleSwipeStart($event)"
                 @touchend.passive="handleSwipeEnd($event)"
                 @mousedown="handleSwipeStart($event)"
                 @mouseup="handleSwipeEnd($event)">
                
                {{-- Slide Background Images --}}
                <template x-for="(slide, index) in slides" :key="index">
                    <div x-show="currentSlide === index"
                         x-transition:enter="transition duration-1000 ease-out"
                         x-transition:enter-start="opacity-0 scale-105"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition duration-700 ease-in"
                         x-transition:leave-start="opacity-100"
                         x-transition:leave-end="opacity-0"
                         class="absolute inset-0 w-full h-full">
                        <img :src="slide.image" 
                             :alt="slide.title" 
                             class="w-full h-full object-cover object-center">
                    </div>
                </template>

                {{-- Cinematic Dark Gradient Vignette Overlay --}}
                <div class="absolute inset-0 bg-gradient-to-r from-black/80 via-black/45 to-transparent pointer-events-none"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-black/20 pointer-events-none"></div>

                {{-- Hero Content Overlay --}}
                <div class="relative z-10 max-w-[1400px] w-full mx-auto px-4 sm:px-6 lg:px-12 xl:px-16 pt-16 sm:pt-20 pb-10 sm:pb-12 min-w-0">
                    <div class="max-w-2xl lg:max-w-3xl space-y-4 sm:space-y-5 text-white min-w-0">
                        
                        {{-- Clean Borderless Editorial Eyebrow --}}
                        <p class="text-[10px] sm:text-[11px] uppercase tracking-[0.28em] font-medium text-[#E5D0AC] animate-fade-up truncate" x-text="slides[currentSlide].tag"></p>

                        {{-- Big Editorial Headline (Full Scale Preserved) --}}
                        <h1 class="font-editorial text-3xl sm:text-5xl md:text-6xl lg:text-7xl font-light leading-[1.12] sm:leading-[1.08] tracking-tight text-white drop-shadow-sm min-h-[2.1em] sm:min-h-[1.9em] flex items-center" x-text="slides[currentSlide].title">
                        </h1>

                        {{-- Subtitle Paragraph --}}
                        <p class="text-xs sm:text-base lg:text-lg text-white/85 font-light leading-relaxed max-w-xl drop-shadow-xs" x-text="slides[currentSlide].desc">
                        </p>

                        {{-- Action Buttons --}}
                        <div class="pt-2 sm:pt-3 flex flex-wrap items-center gap-3 sm:gap-4">
                            <a :href="slides[currentSlide].link" 
                               class="inline-flex items-center justify-center rounded-full bg-[#AD9575] text-white hover:bg-white hover:text-[#1C1917] px-6 sm:px-9 py-3.5 sm:py-4 text-[10px] sm:text-[10.5px] uppercase tracking-[0.22em] sm:tracking-[0.25em] font-semibold transition-all duration-300 shadow-lg group/btn whitespace-nowrap">
                                <span>Explore Collection</span>
                                <svg class="w-3.5 h-3.5 ml-2 group-hover/btn:translate-x-1 transition-transform stroke-[2]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                                </svg>
                            </a>

                            <a href="{{ route('custom.index') }}" 
                               class="inline-flex items-center justify-center rounded-full bg-black/35 hover:bg-white/20 text-white backdrop-blur-md px-6 sm:px-8 py-3.5 sm:py-4 text-[10px] sm:text-[10.5px] uppercase tracking-[0.22em] sm:tracking-[0.25em] font-semibold transition-all duration-300 whitespace-nowrap">
                                <span>Bespoke Inquiry</span>
                            </a>
                        </div>

                        {{-- Slide Progress Indicator Dots --}}
                        @if(count($slidesData) > 1)
                            <div class="pt-3 sm:pt-4 flex items-center space-x-2">
                                @foreach($slidesData as $sIndex => $sItem)
                                    <button type="button" 
                                            @click.stop.prevent="goTo({{ $sIndex }})" 
                                            :class="currentSlide === {{ $sIndex }} ? 'w-7 bg-[#E5D0AC]' : 'w-2 bg-white/40 hover:bg-white/80'"
                                            aria-label="Go to slide {{ $sIndex + 1 }}"
                                            class="h-1.5 rounded-full transition-all duration-300 focus:outline-none cursor-pointer">
                                    </button>
                                @endforeach
                            </div>
                        @endif

                    </div>
                </div>


                {{-- Navigation Controls (Prev/Next Arrows on Screen Edges) --}}
                @if(count($slidesData) > 1)
                    <button type="button" 
                            @click.stop.prevent="prev()" 
                            aria-label="Previous Slide"
                            class="hidden sm:flex absolute top-1/2 -translate-y-1/2 left-6 lg:left-10 z-30 w-11 h-11 rounded-full bg-black/35 hover:bg-white text-white hover:text-[#1C1917] backdrop-blur-md items-center justify-center opacity-0 group-hover:opacity-100 transition-all duration-300 shadow-lg cursor-pointer hover:scale-105 active:scale-95">
                        <svg class="w-5 h-5 stroke-[2]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
                    </button>

                    <button type="button" 
                            @click.stop.prevent="next()" 
                            aria-label="Next Slide"
                            class="hidden sm:flex absolute top-1/2 -translate-y-1/2 right-6 lg:right-10 z-30 w-11 h-11 rounded-full bg-black/35 hover:bg-white text-white hover:text-[#1C1917] backdrop-blur-md items-center justify-center opacity-0 group-hover:opacity-100 transition-all duration-300 shadow-lg cursor-pointer hover:scale-105 active:scale-95">
                        <svg class="w-5 h-5 stroke-[2]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                    </button>
                @endif

            </div>
        </section>


        {{-- ══════════════════════════════════════════════════════════════════
             1.5 EXPLORE BY CATEGORY (Horizontal Scroll Carousel with Side Arrows)
             ══════════════════════════════════════════════════════════════════ --}}
        @if($categories->isNotEmpty())
        <section class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-12 xl:px-16 py-2 sm:py-4 w-full min-w-0"
                 x-data="{
                     activeMobileIndex: 0,
                     scrollLeft() { 
                         const el = this.$refs.catSlider;
                         const step = window.innerWidth < 640 ? el.clientWidth : 300;
                         el.scrollBy({ left: -step, behavior: 'smooth' }); 
                     },
                     scrollRight() { 
                         const el = this.$refs.catSlider;
                         const step = window.innerWidth < 640 ? el.clientWidth : 300;
                         el.scrollBy({ left: step, behavior: 'smooth' }); 
                     },
                     canScrollLeft: false,
                     canScrollRight: true,
                     checkScroll() {
                         const el = this.$refs.catSlider;
                         if (!el) return;
                         this.canScrollLeft = el.scrollLeft > 10;
                         this.canScrollRight = el.scrollLeft < (el.scrollWidth - el.clientWidth - 10);
                         if (window.innerWidth < 640 && el.clientWidth > 0) {
                             this.activeMobileIndex = Math.min(Math.max(0, Math.round(el.scrollLeft / el.clientWidth)), {{ $categories->count() - 1 }});
                         }
                     },
                     scrollToIndex(index) {
                         const el = this.$refs.catSlider;
                         if (el) {
                             el.scrollTo({ left: index * el.clientWidth, behavior: 'smooth' });
                         }
                     }
                 }"
                 x-init="$nextTick(() => checkScroll())">
            
            {{-- Section Header --}}
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 sm:gap-6 mb-4 sm:mb-6">
                <div class="space-y-1">
                    <span class="text-[10px] uppercase tracking-[0.28em] font-bold text-[#6E675E]">
                        Curated Categories
                    </span>
                    <h2 class="font-editorial text-2xl sm:text-4xl lg:text-5xl text-[#1C1917] font-light">
                        Browse by <em class="italic text-[#846B49]">category.</em>
                    </h2>
                </div>
                <a href="{{ route('shop.index') }}" class="inline-flex items-center space-x-2 text-[10.5px] uppercase tracking-[0.22em] font-semibold text-[#1C1917] hover:text-[#AD9575] transition-colors group">
                    <span>Explore catalog</span>
                    <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                </a>
            </div>

            <div class="relative">

                {{-- Left Side Floating Arrow --}}
                <button type="button" 
                        x-show="canScrollLeft"
                        x-transition
                        @click.prevent="scrollLeft()"
                        aria-label="Scroll categories left"
                        class="flex absolute left-1 sm:-left-4 lg:-left-6 top-[42%] -translate-y-1/2 z-20 w-9 h-9 sm:w-11 sm:h-11 rounded-full bg-white shadow-[0_4px_18px_rgba(28,25,23,0.12)] items-center justify-center text-[#1C1917] hover:bg-[#1C1917] hover:text-white active:scale-95 transition-all duration-200 cursor-pointer">
                    <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/>
                    </svg>
                </button>

                {{-- Right Side Floating Arrow --}}
                <button type="button" 
                        x-show="canScrollRight"
                        x-transition
                        @click.prevent="scrollRight()"
                        aria-label="Scroll categories right"
                        class="flex absolute right-1 sm:-right-4 lg:-right-6 top-[42%] -translate-y-1/2 z-20 w-9 h-9 sm:w-11 sm:h-11 rounded-full bg-white shadow-[0_4px_18px_rgba(28,25,23,0.12)] items-center justify-center text-[#1C1917] hover:bg-[#1C1917] hover:text-white active:scale-95 transition-all duration-200 cursor-pointer">
                    <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
                    </svg>
                </button>

                {{-- Scrollable Row (On mobile: 1 item per slide w-full with snap; on desktop: flex items gap-8 sm:gap-10 lg:gap-12) --}}
                <div x-ref="catSlider"
                     @scroll.passive="checkScroll()"
                     style="-ms-overflow-style:none; scrollbar-width:none; -webkit-overflow-scrolling:touch;"
                     class="flex items-start overflow-x-auto scroll-smooth snap-x snap-mandatory py-4 sm:gap-10 lg:gap-12 [&::-webkit-scrollbar]:hidden">
                    @foreach($categories as $category)
                        @php
                            $imageUrl = $category->image_url;
                        @endphp

                        <a href="{{ route('shop.index', ['category' => $category->slug]) }}" 
                           class="w-1/2 sm:w-auto shrink-0 flex flex-col items-center text-center snap-start sm:snap-center cursor-pointer group px-2 sm:px-0">
                            
                            {{-- Uniform Round Circle (2 per screen on mobile e-commerce look, full size on desktop) --}}
                            <div class="w-32 h-32 sm:w-44 sm:h-44 lg:w-52 lg:h-52 rounded-full bg-[#F3ECE2] p-2.5 sm:p-3.5 group-hover:bg-[#E6DCD0] group-hover:-translate-y-1.5 group-hover:shadow-lg transition-all duration-300 ease-out">
                                <div class="w-full h-full rounded-full overflow-hidden bg-white">
                                    <img src="{{ $imageUrl }}" 
                                         alt="{{ $category->name }}" 
                                         loading="lazy"
                                         decoding="async"
                                         class="w-full h-full object-cover object-center group-hover:scale-110 transition-transform duration-500 ease-out">
                                </div>
                            </div>

                            {{-- Category Name --}}
                            <h3 class="mt-2.5 sm:mt-3.5 text-[13px] sm:text-[15px] lg:text-base font-semibold text-[#1C1917] group-hover:text-[#8E7558] transition-colors leading-snug">
                                {{ $category->name }}
                            </h3>
                        </a>
                    @endforeach
                </div>

                {{-- Mobile Slide Dots Indicator --}}
                <div class="flex sm:hidden items-center justify-center space-x-1.5 mt-2">
                    @foreach($categories as $dIndex => $dCat)
                        <button type="button" 
                                @click="scrollToIndex({{ $dIndex }})"
                                :class="activeMobileIndex === {{ $dIndex }} ? 'w-5 bg-[#846B49]' : 'w-1.5 bg-[#DFD9CE]'"
                                class="h-1.5 rounded-full transition-all duration-300 cursor-pointer"
                                aria-label="Go to {{ $dCat->name }}">
                        </button>
                    @endforeach
                </div>

            </div>

        </section>
        @endif


         {{-- ══════════════════════════════════════════════════════════════════
             5. MOST LOVED (Curated Published Products & Bestsellers)
             ══════════════════════════════════════════════════════════════════ --}}
        @if($mostLoved->isNotEmpty())
        <section class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-12 xl:px-16 space-y-6 sm:space-y-8 w-full min-w-0">
            
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 sm:gap-6">
                <div class="space-y-1">
                    <span class="text-[10px] uppercase tracking-[0.28em] font-bold text-[#6E675E]">
                        Most Loved
                    </span>
                    <h2 class="font-editorial text-2xl sm:text-4xl lg:text-5xl text-[#1C1917] font-light">
                        Small pieces, <em class="italic text-[#846B49]">quietly loved.</em>
                    </h2>
                </div>
                <a href="{{ route('shop.index') }}" class="inline-flex items-center space-x-2 text-[10.5px] uppercase tracking-[0.22em] font-semibold text-[#1C1917] hover:text-[#AD9575] transition-colors">
                    <span>View all objects</span>
                    <span>&rarr;</span>
                </a>
            </div>

            {{-- 4-Column Product Grid (2 columns on mobile e-commerce style) --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-x-3.5 gap-y-7 sm:gap-6 lg:gap-8">
                @foreach($mostLoved as $product)
                    @include('components.product-card', ['product' => $product, 'wishlistIds' => $wishlistIds])
                @endforeach
            </div>

        </section>
        @endif


        {{-- ══════════════════════════════════════════════════════════════════
             5b. BESTSELLERS (Products marked as bestseller in admin)
             ══════════════════════════════════════════════════════════════════ --}}
        @if($bestsellers->isNotEmpty())
        <section class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-12 xl:px-16 space-y-6 sm:space-y-8 w-full min-w-0" aria-labelledby="bestsellers-heading">
            
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 sm:gap-6">
                <div class="space-y-1">
                    <span class="text-[10px] uppercase tracking-[0.28em] font-bold text-[#8E877D]">
                        BESTSELLERS
                    </span>
                    <h2 class="font-editorial text-2xl sm:text-4xl lg:text-5xl text-[#1C1917] font-light">
                        Pieces the world <em class="italic text-[#AD9575]">keeps choosing.</em>
                    </h2>
                </div>
                <a href="{{ route('shop.best-sellers') }}" class="inline-flex items-center space-x-2 text-[10.5px] uppercase tracking-[0.22em] font-semibold text-[#1C1917] hover:text-[#AD9575] transition-colors group">
                    <span>Shop bestsellers</span>
                    <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                </a>
            </div>

            {{-- 4-Column Product Grid (2 columns on mobile e-commerce style) --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-x-3.5 gap-y-7 sm:gap-6 lg:gap-8">
                @foreach($bestsellers as $product)
                    @include('components.product-card', ['product' => $product, 'wishlistIds' => $wishlistIds])
                @endforeach
            </div>

            {{-- Mobile Show More Button --}}
            <div class="text-center pt-2 sm:hidden">
                <a href="{{ route('shop.best-sellers') }}" class="inline-flex items-center justify-center bg-[#EFEAE0] hover:bg-[#1C1917] text-[#1C1917] hover:text-white text-[10px] uppercase tracking-[0.22em] font-semibold px-7 py-3 rounded-full transition-all duration-300">
                    <span>Show More Bestsellers &rarr;</span>
                </a>
            </div>

        </section>
        @endif


        {{-- ══════════════════════════════════════════════════════════════════
             5c. NEW ARRIVALS (Recently added or marked as new)
             ══════════════════════════════════════════════════════════════════ --}}
        @if($newArrivals->isNotEmpty())
        <section class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-12 xl:px-16 space-y-6 sm:space-y-8 w-full min-w-0">
            
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 sm:gap-6">
                <div class="space-y-1">
                    <span class="text-[10px] uppercase tracking-[0.28em] font-bold text-[#6E675E]">
                        NEW ARRIVALS
                    </span>
                    <h2 class="font-editorial text-2xl sm:text-4xl lg:text-5xl text-[#1C1917] font-light">
                        Fresh from the <em class="italic text-[#846B49]">atelier.</em>
                    </h2>
                </div>
                <a href="{{ route('shop.new-arrivals') }}" class="inline-flex items-center space-x-2 text-[10.5px] uppercase tracking-[0.22em] font-semibold text-[#1C1917] hover:text-[#AD9575] transition-colors group">
                    <span>See what's new</span>
                    <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                </a>
            </div>

            {{-- 4-Column Product Grid (2 columns on mobile e-commerce style) --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-x-3.5 gap-y-7 sm:gap-6 lg:gap-8">
                @foreach($newArrivals as $product)
                    @include('components.product-card', ['product' => $product, 'wishlistIds' => $wishlistIds])
                @endforeach
            </div>

            {{-- Mobile Show More Button --}}
            <div class="text-center pt-2 sm:hidden">
                <a href="{{ route('shop.new-arrivals') }}" class="inline-flex items-center justify-center bg-[#EFEAE0] hover:bg-[#1C1917] text-[#1C1917] hover:text-white text-[10px] uppercase tracking-[0.22em] font-semibold px-7 py-3 rounded-full transition-all duration-300">
                    <span>Show More New Arrivals &rarr;</span>
                </a>
            </div>

        </section>
        @endif


        {{-- ══════════════════════════════════════════════════════════════════
             2. FEATURED HIGH JEWELLERY SUITES (Curated Collections)
             ══════════════════════════════════════════════════════════════════ --}}
        @if($featuredCollections->isNotEmpty())
        <section class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-12 xl:px-16 space-y-6 sm:space-y-9 w-full min-w-0">
            
            {{-- Header --}}
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-3 sm:gap-6">
                <div class="space-y-1">
                    <span class="text-[10px] uppercase tracking-[0.28em] font-bold text-[#6E675E]">
                        CURATED HIGH JEWELLERY
                    </span>
                    <h2 class="font-editorial text-2xl sm:text-4xl lg:text-5xl text-[#1C1917] font-light">
                        The Aelina & <em class="italic text-[#846B49]">Signature Suites.</em>
                    </h2>
                </div>
                <a href="{{ route('collections.index') }}" class="inline-flex items-center space-x-2 text-[10.5px] uppercase tracking-[0.22em] font-semibold text-[#1C1917] hover:text-[#AD9575] transition-colors group">
                    <span>View all suites</span>
                    <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                </a>
            </div>

            {{-- Asymmetric Dynamic Collections Grid --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-8">
                
                {{-- Card 1: Tall Featured Collection (Left 7 Cols) --}}
                @if(isset($featuredCollections[0]))
                    @php 
                        $col1 = $featuredCollections[0]; 
                        $col1Img = $col1->cover_image_url;
                    @endphp
                    <a href="{{ route('collections.show', $col1->slug) }}" 
                       class="lg:col-span-7 group relative rounded-[1.5rem] sm:rounded-[2rem] overflow-hidden min-h-[380px] sm:min-h-[480px] lg:min-h-[580px] bg-[#EBE5DB] flex flex-col justify-between p-5 sm:p-10 shadow-sm transition-all duration-500 hover:shadow-xl">
                        
                        <img src="{{ $col1Img }}" 
                             alt="{{ $col1->name }}" 
                             class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 ease-out">
                        
                        <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-black/15"></div>

                        {{-- Top Label --}}
                        <div class="relative z-10 flex justify-between items-center">
                            <span class="text-[9.5px] sm:text-[10px] uppercase tracking-[0.24em] font-semibold text-[#E5D0AC]">
                                N°01 · SIGNATURE SUITE
                            </span>
                            <div class="w-9 h-9 rounded-full bg-black/25 backdrop-blur-sm text-white flex items-center justify-center group-hover:bg-white group-hover:text-[#1C1917] transition-all duration-300">
                                <svg class="w-4 h-4 stroke-[2]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                            </div>
                        </div>

                        {{-- Bottom Description --}}
                        <div class="relative z-10 space-y-1 sm:space-y-1.5 text-white">
                            <h3 class="font-editorial text-2xl sm:text-4xl text-white font-normal">
                                {{ $col1->name }}
                            </h3>
                            <p class="text-xs sm:text-sm text-white/80 font-light tracking-wide">
                                {{ $col1->subtitle ?: $col1->effective_short_description ?: 'Handcrafted Atelier Jewellery' }}
                            </p>
                        </div>
                    </a>
                @endif

                {{-- Right Stacked Cards (5 Cols desktop, 2-column side-by-side on mobile) --}}
                <div class="lg:col-span-5 grid grid-cols-2 lg:grid-cols-1 gap-3.5 sm:gap-8">
                    
                    {{-- Card 2: Top Right --}}
                    @if(isset($featuredCollections[1]))
                        @php 
                            $col2 = $featuredCollections[1]; 
                            $col2Img = $col2->cover_image_url;
                        @endphp
                        <a href="{{ route('collections.show', $col2->slug) }}" 
                           class="group relative rounded-[1.25rem] sm:rounded-[2rem] overflow-hidden min-h-[200px] sm:min-h-[275px] bg-[#EBE5DB] flex flex-col justify-between p-4 sm:p-8 shadow-sm transition-all duration-500 hover:shadow-lg">
                            
                            <img src="{{ $col2Img }}" 
                                 alt="{{ $col2->name }}" 
                                 class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 ease-out">
                            
                            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-black/15"></div>

                            <div class="relative z-10 flex justify-between items-center gap-2">
                                <span class="text-[8px] sm:text-[9.5px] uppercase tracking-[0.2em] font-semibold text-[#E5D0AC] truncate">
                                    N°02 · BRIDAL SUITE
                                </span>
                                <div class="hidden sm:flex w-8 h-8 rounded-full bg-black/25 backdrop-blur-sm text-white items-center justify-center group-hover:bg-white group-hover:text-[#1C1917] transition-all duration-300 shrink-0">
                                    <svg class="w-3.5 h-3.5 stroke-[2]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                                </div>
                            </div>

                            <div class="relative z-10 space-y-0.5 sm:space-y-1 text-white">
                                <h3 class="font-editorial text-lg sm:text-3xl text-white font-normal leading-snug">
                                    {{ $col2->name }}
                                </h3>
                                <p class="text-[11px] sm:text-xs text-white/80 font-light line-clamp-2">
                                    {{ $col2->subtitle ?: $col2->effective_short_description ?: 'Fine Diamond & Gold Jewellery' }}
                                </p>
                            </div>
                        </a>
                    @endif

                    {{-- Card 3: Bottom Right --}}
                    @if(isset($featuredCollections[2]))
                        @php 
                            $col3 = $featuredCollections[2]; 
                            $col3Img = $col3->cover_image_url;
                        @endphp
                        <a href="{{ route('collections.show', $col3->slug) }}" 
                           class="group relative rounded-[1.25rem] sm:rounded-[2rem] overflow-hidden min-h-[200px] sm:min-h-[275px] bg-[#EBE5DB] flex flex-col justify-between p-4 sm:p-8 shadow-sm transition-all duration-500 hover:shadow-lg">
                            
                            <img src="{{ $col3Img }}" 
                                 alt="{{ $col3->name }}" 
                                 class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 ease-out">
                            
                            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-black/15"></div>

                            <div class="relative z-10 flex justify-between items-center gap-2">
                                <span class="text-[8px] sm:text-[9.5px] uppercase tracking-[0.2em] font-semibold text-[#E5D0AC] truncate">
                                    N°03 · HIGH JEWELS
                                </span>
                                <div class="hidden sm:flex w-8 h-8 rounded-full bg-black/25 backdrop-blur-sm text-white items-center justify-center group-hover:bg-white group-hover:text-[#1C1917] transition-all duration-300 shrink-0">
                                    <svg class="w-3.5 h-3.5 stroke-[2]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                                </div>
                            </div>

                            <div class="relative z-10 space-y-0.5 sm:space-y-1 text-white">
                                <h3 class="font-editorial text-lg sm:text-3xl text-white font-normal leading-snug">
                                    {{ $col3->name }}
                                </h3>
                                <p class="text-[11px] sm:text-xs text-white/80 font-light line-clamp-2">
                                    {{ $col3->subtitle ?: $col3->effective_short_description ?: 'Fine Diamond & Gold Jewellery' }}
                                </p>
                            </div>
                        </a>
                    @endif

                </div>
            </div>

        </section>
        @endif


        {{-- ══════════════════════════════════════════════════════════════════
             2.5 FINE JEWELLERY TRUST PILLARS BAR (Clean Borderless Luxury Standard)
             ══════════════════════════════════════════════════════════════════ --}}
        <section class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-12 xl:px-16 w-full min-w-0">
            <div class="rounded-2xl sm:rounded-3xl bg-[#FAF7F2]/90 px-5 py-7 sm:px-10 sm:py-9">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 sm:gap-8">
                    
                    {{-- Pillar 1: Certified Diamonds --}}
                    <div class="flex items-start space-x-3.5">
                        <div class="pt-0.5 text-[#846B49] shrink-0">
                            <svg class="w-6 h-6 stroke-[1.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.746 3.746 0 011.043 3.296A3.745 3.745 0 0121 12z" />
                            </svg>
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-sm font-semibold text-[#1C1917] tracking-tight">100% Certified Diamonds</h4>
                            <p class="text-xs text-[#6E675E] font-light leading-relaxed">Every natural diamond is backed by authentic laboratory grading with laser inscription.</p>
                        </div>
                    </div>

                    {{-- Pillar 2: BIS Hallmarked Gold --}}
                    <div class="flex items-start space-x-3.5">
                        <div class="pt-0.5 text-[#846B49] shrink-0">
                            <svg class="w-6 h-6 stroke-[1.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                            </svg>
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-sm font-semibold text-[#1C1917] tracking-tight">BIS Hallmarked Gold</h4>
                            <p class="text-xs text-[#6E675E] font-light leading-relaxed">Certified 14KT, 18KT & 22KT gold hallmarking guaranteeing pure assayed metal standards.</p>
                        </div>
                    </div>

                    {{-- Pillar 3: Lifetime Exchange --}}
                    <div class="flex items-start space-x-3.5">
                        <div class="pt-0.5 text-[#846B49] shrink-0">
                            <svg class="w-6 h-6 stroke-[1.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 12c0-1.232-.046-2.453-.138-3.662a4.006 4.006 0 00-3.7-3.7 48.678 48.678 0 00-7.324 0 4.006 4.006 0 00-3.7 3.7c-.017.22-.032.441-.046.662M19.5 12l3-3m-3 3l-3-3m-12 3c0 1.232.046 2.453.138 3.662a4.006 4.006 0 003.7 3.7 48.656 48.656 0 007.324 0 4.006 4.006 0 003.7-3.7c.017-.22.032-.441.046-.662M4.5 12l3 3m-3-3l-3 3" />
                            </svg>
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-sm font-semibold text-[#1C1917] tracking-tight">Lifetime Exchange & Buyback</h4>
                            <p class="text-xs text-[#6E675E] font-light leading-relaxed">Transparent valuation guarantee on diamonds and prevailing live daily gold rates.</p>
                        </div>
                    </div>

                    {{-- Pillar 4: Insured Transit --}}
                    <div class="flex items-start space-x-3.5">
                        <div class="pt-0.5 text-[#846B49] shrink-0">
                            <svg class="w-6 h-6 stroke-[1.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.25V3.75m0 3.75l-4.5-4.5m4.5 4.5l4.5-4.5" />
                            </svg>
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-sm font-semibold text-[#1C1917] tracking-tight">Insured Security Transit</h4>
                            <p class="text-xs text-[#6E675E] font-light leading-relaxed">Tamper-evident, fully insured delivery straight from our atelier vault to your doorstep.</p>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        {{-- ══════════════════════════════════════════════════════════════════
             3. BRAND QUOTE BANNER (Dynamic from Admin Settings)
             ══════════════════════════════════════════════════════════════════ --}}
        <section class="max-w-4xl mx-auto px-4 sm:px-6 text-center py-2 w-full min-w-0">
            <div class="space-y-4">
                <blockquote class="font-editorial text-xl sm:text-3xl md:text-4xl text-[#1C1917] font-light italic leading-relaxed">
                    &ldquo;{{ $homeQuoteText }}&rdquo;
                </blockquote>
                <p class="text-[10px] sm:text-[11px] uppercase tracking-[0.28em] font-semibold text-[#6E675E]">
                    — {{ $homeQuoteAuthor }}
                </p>
            </div>
        </section>


        {{-- ══════════════════════════════════════════════════════════════════
             4. THE 4Cs OF NATURAL DIAMONDS & ATELIER HERITAGE
             ══════════════════════════════════════════════════════════════════ --}}
        <section class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-12 xl:px-16 w-full min-w-0">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 sm:gap-12 lg:gap-16 items-center">
                
                {{-- Left Image --}}
                <div class="lg:col-span-6 relative">
                    <div class="relative aspect-[4/3.2] max-h-[440px] rounded-[1.5rem] sm:rounded-[2rem] overflow-hidden bg-[#F0EBE1] shadow-md">
                        @php
                            $storyImgSrc = $homeStoryImage ? (str_starts_with($homeStoryImage, 'http') || str_starts_with($homeStoryImage, '/') ? $homeStoryImage : (file_exists(public_path($homeStoryImage)) ? asset($homeStoryImage) : asset('storage/' . $homeStoryImage))) : asset('images/hero/jewellery_necklace_banner.jpg');
                        @endphp
                        <img src="{{ $storyImgSrc }}" 
                             alt="{{ $homeStoryTitle }}" 
                             loading="lazy"
                             decoding="async"
                             class="w-full h-full object-cover">
                        <div class="absolute bottom-4 left-4 sm:bottom-6 sm:left-6 z-10">
                            <span class="bg-white/95 backdrop-blur-md text-[#1C1917] text-[9px] sm:text-[9.5px] uppercase tracking-[0.24em] font-semibold px-3.5 sm:px-4 py-1.5 sm:py-2 rounded-full shadow-sm">
                                {{ $homeStoryBadge }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Right Narrative & 4Cs Diamond Mastery --}}
                <div class="lg:col-span-6 space-y-4 sm:space-y-5">
                    <span class="text-[10px] uppercase tracking-[0.28em] font-bold text-[#6E675E] block">
                        {{ $homeStoryTag }}
                    </span>

                    <h2 class="font-editorial text-3xl sm:text-5xl lg:text-6xl text-[#1C1917] font-light leading-[1.12]">
                        {{ $homeStoryTitle }}
                    </h2>

                    <p class="text-[14px] sm:text-[16px] text-[#57534E] font-light leading-relaxed">
                        {{ $homeStoryParagraph1 }}
                    </p>

                    @if($homeStoryParagraph2)
                    <p class="text-[13px] sm:text-[14px] text-[#6E675E] font-light leading-relaxed italic">
                        {{ $homeStoryParagraph2 }}
                    </p>
                    @endif

                    {{-- 4Cs Standards (Borderless Clean Layout) --}}
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-2">
                        <div class="p-3.5 rounded-xl bg-[#F6F2EB]/80">
                            <span class="text-[9px] uppercase tracking-[0.2em] font-bold text-[#846B49] block">CUT</span>
                            <span class="text-xs font-semibold text-[#1C1917] mt-0.5 block">Ideal Light</span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-[#F6F2EB]/80">
                            <span class="text-[9px] uppercase tracking-[0.2em] font-bold text-[#846B49] block">COLOR</span>
                            <span class="text-xs font-semibold text-[#1C1917] mt-0.5 block">D - H Grades</span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-[#F6F2EB]/80">
                            <span class="text-[9px] uppercase tracking-[0.2em] font-bold text-[#846B49] block">CLARITY</span>
                            <span class="text-xs font-semibold text-[#1C1917] mt-0.5 block">VVS - VS Eye</span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-[#F6F2EB]/80">
                            <span class="text-[9px] uppercase tracking-[0.2em] font-bold text-[#846B49] block">CARAT</span>
                            <span class="text-xs font-semibold text-[#1C1917] mt-0.5 block">0.30 - 5.0+ ct</span>
                        </div>
                    </div>

                    <div class="pt-2">
                        <a href="{{ $homeStoryLinkUrl }}" 
                           class="inline-flex items-center space-x-2 text-[10px] sm:text-[10.5px] uppercase tracking-[0.24em] font-semibold text-[#1C1917] hover:text-[#AD9575] transition-colors group">
                            <span>{{ $homeStoryLinkText }}</span>
                            <span class="group-hover:translate-x-1.5 transition-transform">&rarr;</span>
                        </a>
                    </div>
                </div>

            </div>
        </section>


        {{-- ══════════════════════════════════════════════════════════════════
             5. BESPOKE FINE JEWELLERY CONCIERGE (Clean Obsidian Surface)
             ══════════════════════════════════════════════════════════════════ --}}
        <section class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-12 xl:px-16 w-full min-w-0">
            <div class="rounded-[1.5rem] sm:rounded-[2rem] bg-[#1C1917] text-white p-6 sm:p-10 lg:p-14 shadow-xl">

                <div class="space-y-8 sm:space-y-10">
                    
                    {{-- Header Row --}}
                    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                        <div class="space-y-3 max-w-2xl">
                            <span class="text-[10px] uppercase tracking-[0.28em] font-bold text-[#AD9575] block">
                                {{ $homeCustomTag }}
                            </span>
                            <h2 class="font-editorial text-3xl sm:text-5xl lg:text-6xl font-light leading-tight">
                                {!! str_replace(['exclusively for you.', 'your space.'], ['<em class="italic text-[#AD9575]">exclusively for you.</em>', '<em class="italic text-[#AD9575]">your space.</em>'], e($homeCustomTitle)) !!}
                            </h2>
                            <p class="text-[13.5px] sm:text-[14.5px] text-white/75 font-light leading-relaxed">
                                {{ $homeCustomDesc }}
                            </p>
                        </div>

                        <div class="shrink-0">
                            <a href="{{ $homeCustomBtnUrl }}" 
                               class="inline-flex items-center justify-center rounded-full bg-[#AD9575] hover:bg-white text-[#1C1917] px-6 sm:px-9 py-3.5 sm:py-4 text-[10px] sm:text-[10.5px] uppercase tracking-[0.22em] sm:tracking-[0.24em] font-semibold transition-all duration-300 shadow-md whitespace-nowrap">
                                {{ $homeCustomBtnText }}
                            </a>
                        </div>
                    </div>

                    {{-- 3-Step Bespoke Process (Borderless Quiet Columns) --}}
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 sm:gap-10 pt-2">
                        
                        {{-- Step 1 --}}
                        <div class="space-y-2.5">
                            <div class="flex items-center space-x-2 text-[#AD9575]">
                                <span class="font-mono text-xs font-semibold">01</span>
                                <span class="text-[9px] uppercase tracking-[0.22em] font-semibold text-white/60">Step</span>
                            </div>
                            <h3 class="font-editorial text-xl sm:text-2xl text-white font-normal">{{ $homeCustomStep1Title }}</h3>
                            <p class="text-xs sm:text-[13px] text-white/75 font-light leading-relaxed">
                                {{ $homeCustomStep1Desc }}
                            </p>
                        </div>

                        {{-- Step 2 --}}
                        <div class="space-y-2.5">
                            <div class="flex items-center space-x-2 text-[#AD9575]">
                                <span class="font-mono text-xs font-semibold">02</span>
                                <span class="text-[9px] uppercase tracking-[0.22em] font-semibold text-white/60">Step</span>
                            </div>
                            <h3 class="font-editorial text-xl sm:text-2xl text-white font-normal">{{ $homeCustomStep2Title }}</h3>
                            <p class="text-xs sm:text-[13px] text-white/75 font-light leading-relaxed">
                                {{ $homeCustomStep2Desc }}
                            </p>
                        </div>

                        {{-- Step 3 --}}
                        <div class="space-y-2.5">
                            <div class="flex items-center space-x-2 text-[#AD9575]">
                                <span class="font-mono text-xs font-semibold">03</span>
                                <span class="text-[9px] uppercase tracking-[0.22em] font-semibold text-white/60">Step</span>
                            </div>
                            <h3 class="font-editorial text-xl sm:text-2xl text-white font-normal">{{ $homeCustomStep3Title }}</h3>
                            <p class="text-xs sm:text-[13px] text-white/75 font-light leading-relaxed">
                                {{ $homeCustomStep3Desc }}
                            </p>
                        </div>

                    </div>

                </div>

            </div>
        </section>


        {{-- ══════════════════════════════════════════════════════════════════
             8. CLIENT FEEDBACK (Dynamic Reviews Auto-Scrolling Carousel - Exactly 3 Per View)
             ══════════════════════════════════════════════════════════════════ --}}
        @if(isset($featuredReviews) && $featuredReviews->isNotEmpty())
        <section class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-12 xl:px-16 space-y-6 sm:space-y-8 w-full min-w-0"
                 x-data="{
                     scrollLeft() {
                         const el = this.$refs.reviewSlider;
                         const card = el.querySelector('.review-card');
                         const step = card ? (card.offsetWidth + 24) : 400;
                         el.scrollBy({ left: -step, behavior: 'smooth' });
                     },
                     scrollRight() {
                         const el = this.$refs.reviewSlider;
                         const card = el.querySelector('.review-card');
                         const step = card ? (card.offsetWidth + 24) : 400;
                         el.scrollBy({ left: step, behavior: 'smooth' });
                     },
                     canScrollLeft: false,
                     canScrollRight: true,
                     checkScroll() {
                         const el = this.$refs.reviewSlider;
                         this.canScrollLeft = el.scrollLeft > 10;
                         this.canScrollRight = el.scrollLeft < (el.scrollWidth - el.clientWidth - 10);
                     },
                     autoScrollTimer: null,
                     startAutoScroll() {
                         this.stopAutoScroll();
                         this.autoScrollTimer = setInterval(() => {
                             const el = this.$refs.reviewSlider;
                             if (!el) return;
                             const card = el.querySelector('.review-card');
                             const step = card ? (card.offsetWidth + 24) : 400;
                             if (el.scrollLeft >= (el.scrollWidth - el.clientWidth - 15)) {
                                 el.scrollTo({ left: 0, behavior: 'smooth' });
                             } else {
                                 el.scrollBy({ left: step, behavior: 'smooth' });
                             }
                         }, 4000);
                     },
                     stopAutoScroll() {
                         if (this.autoScrollTimer) clearInterval(this.autoScrollTimer);
                     }
                 }"
                 x-init="$nextTick(() => { checkScroll(); startAutoScroll(); })"
                 @mouseenter="stopAutoScroll()"
                 @mouseleave="startAutoScroll()"
                 @touchstart.passive="stopAutoScroll()"
                 @touchend.passive="startAutoScroll()">
            
            {{-- Header with Nav Arrows --}}
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 sm:gap-6">
                <div class="space-y-1">
                    <span class="text-[10px] uppercase tracking-[0.28em] font-bold text-[#6E675E]">
                        Words from our clients
                    </span>
                    <h2 class="font-editorial text-2xl sm:text-4xl lg:text-5xl text-[#1C1917] font-light">
                        Trusted by <em class="italic text-[#846B49]">collectors.</em>
                    </h2>
                </div>

                {{-- Interactive Arrows --}}
                <div class="flex items-center space-x-2.5">
                    <button type="button" 
                            @click="scrollLeft()"
                            :class="canScrollLeft ? 'opacity-100 cursor-pointer hover:bg-[#1C1917] hover:text-white' : 'opacity-40 cursor-not-allowed'"
                            aria-label="Previous review"
                            class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white shadow-sm flex items-center justify-center text-[#1C1917] transition-all duration-200 active:scale-95">
                        <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/>
                        </svg>
                    </button>
                    <button type="button" 
                            @click="scrollRight()"
                            :class="canScrollRight ? 'opacity-100 cursor-pointer hover:bg-[#1C1917] hover:text-white' : 'opacity-40 cursor-not-allowed'"
                            aria-label="Next review"
                            class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white shadow-sm flex items-center justify-center text-[#1C1917] transition-all duration-200 active:scale-95">
                        <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Exactly 3 Cards Per View Container (Zero Cutting) --}}
            <div class="relative overflow-hidden w-full">
                <div x-ref="reviewSlider"
                     @scroll.passive="checkScroll()"
                     style="-ms-overflow-style:none; scrollbar-width:none;"
                     class="flex items-stretch gap-6 overflow-x-auto scroll-smooth snap-x snap-mandatory py-3 px-1 [&::-webkit-scrollbar]:hidden">
                    
                    @foreach($featuredReviews as $review)
                    @php
                        $initials = collect(explode(' ', $review->reviewer_name))->map(fn($n) => mb_substr($n, 0, 1))->take(2)->join('');
                    @endphp
                    <div class="review-card shrink-0 snap-start w-full sm:w-[calc(50%-12px)] lg:w-[calc(33.333%-16px)] rounded-[1.5rem] bg-[#FBF9F5] p-5 sm:p-7 shadow-[0_2px_18px_rgba(28,25,23,0.04)] hover:shadow-[0_12px_30px_rgba(142,117,88,0.10)] hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between space-y-5">
                        
                        <div class="space-y-3.5">
                            {{-- Rating Stars --}}
                            <div class="flex items-center space-x-1 text-[#AD9575]">
                                @for($i = 0; $i < ($review->rating ?: 5); $i++)
                                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>
                                @endfor
                            </div>

                            {{-- Title & Body --}}
                            <h3 class="font-editorial text-lg sm:text-2xl text-[#1C1917] font-normal leading-snug">
                                {{ $review->title ?: 'Unbelievable craftsmanship' }}
                            </h3>
                            <p class="text-xs sm:text-sm text-[#5C554E] font-light leading-relaxed italic line-clamp-4">
                                &ldquo;{{ $review->comment }}&rdquo;
                            </p>
                        </div>

                        {{-- Reviewer Info & Purchased Item --}}
                        <div class="pt-3 space-y-2">
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-[#EFE9DF] text-[#8E7558] font-semibold text-xs flex items-center justify-center shrink-0">
                                    {{ $initials ?: 'AJ' }}
                                </div>
                                <div class="overflow-hidden">
                                    <p class="text-xs uppercase tracking-wider font-semibold text-[#1C1917] truncate">
                                        {{ $review->reviewer_name }}
                                    </p>
                                    @if($review->created_at)
                                        <p class="text-[10px] text-[#6E6963] tracking-wide">
                                            {{ $review->created_at->format('M Y') }}
                                        </p>
                                    @endif
                                </div>
                            </div>

                            @if($review->product)
                                <a href="{{ route('shop.show', $review->product->slug) }}" class="inline-flex items-center space-x-1 text-[10.5px] text-[#8E7558] hover:text-[#1C1917] font-medium tracking-wide transition-colors group/item truncate max-w-full">
                                    <span class="truncate">Purchased: {{ $review->product->name }}</span>
                                    <span class="group-hover/item:translate-x-0.5 transition-transform">&rarr;</span>
                                </a>
                            @endif
                        </div>

                    </div>
                    @endforeach

                </div>
            </div>

        </section>
        @endif


        {{-- ══════════════════════════════════════════════════════════════════
             9. THE ATELIER JOURNAL / EDITORIAL BLOG SHOWCASE (Admin Toggle Controlled)
             ══════════════════════════════════════════════════════════════════ --}}
        @if(!empty($homeBlogEnabled) && isset($homeBlogPosts) && $homeBlogPosts->isNotEmpty())
        <section class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-12 xl:px-16 py-4 sm:py-6 space-y-6 sm:space-y-8 w-full min-w-0">
            
            {{-- Header Row --}}
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 sm:gap-6">
                <div class="space-y-1 max-w-2xl">
                    <span class="text-[10px] uppercase tracking-[0.28em] font-bold text-[#AD9575] block">
                        {{ $homeBlogTag ?? 'THE ATELIER JOURNAL' }}
                    </span>
                    <h2 class="font-editorial text-2xl sm:text-4xl lg:text-5xl text-[#1C1917] font-light">
                        {{ $homeBlogTitle ?? 'Stories of Brilliance & Craft' }}
                    </h2>
                    <p class="text-xs sm:text-sm text-[#78716C] font-light leading-relaxed">
                        {{ $homeBlogSubtitle ?? 'Master guides on solitaires, 4Cs of diamonds, hallmarked gold, and fine jewellery styling.' }}
                    </p>
                </div>

                <div class="shrink-0">
                    <a href="{{ route('blog.index') }}" 
                       class="inline-flex items-center space-x-2 text-[10.5px] uppercase tracking-[0.24em] font-semibold text-[#1C1917] hover:text-[#AD9575] transition-colors group">
                        <span>All Journal Articles</span>
                        <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                    </a>
                </div>
            </div>

            {{-- 3-Card Luxury Editorial Showcase Grid (Strictly max 3 toggled articles) --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8">
                @foreach($homeBlogPosts as $post)
                    @include('blog.components.post-card', ['post' => $post, 'featured' => false])
                @endforeach
            </div>

        </section>
        @endif


    </div>

</x-app-layout>
