{{-- Interactive Right-Edge Diamond Jewellery Scrollbar:
     Pixel-aligned 18KT Gold Linked Necklace Chain (clip-path GPU reveal) + Milestone Gem Charms + Draggable Solitaire Diamond locking into 18KT Ring Setting at 100% --}}
@php
    $chainSvgMuted = rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="10" height="16" viewBox="0 0 10 16" fill="none"><rect x="2.75" y="1" width="4.5" height="9" rx="2.25" stroke="#D5CCBC" stroke-width="1.4"/><line x1="5" y1="8.2" x2="5" y2="15" stroke="#D5CCBC" stroke-width="1.5" stroke-linecap="round"/></svg>');
    $chainSvgGold = rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="10" height="16" viewBox="0 0 10 16" fill="none"><rect x="2.75" y="1" width="4.5" height="9" rx="2.25" stroke="#B68938" stroke-width="1.5"/><line x1="5" y1="8.2" x2="5" y2="15" stroke="#DFBD74" stroke-width="1.6" stroke-linecap="round"/></svg>');
    $gemStations = [
        ['pct' => 25, 'title' => '25% · Clarity'],
        ['pct' => 50, 'title' => '50% · Brilliance'],
        ['pct' => 75, 'title' => '75% · Cut'],
    ];
@endphp

<div id="atelier-jewelry-scrollbar"
     class="hidden lg:flex fixed top-4 bottom-4 right-2 z-[9992] w-8 flex-col items-center justify-between select-none opacity-0 pointer-events-none transition-opacity duration-300"
     aria-label="Page scrollbar"
     role="scrollbar"
     aria-orientation="vertical"
     aria-valuemin="0"
     aria-valuemax="100"
     aria-valuenow="0">

    {{-- Top Finial: Sleek 18KT Gold Toggle T-Bar & Micro Diamond Stud (No hover scale/shift) --}}
    <button type="button"
            id="atelier-chain-top"
            title="Scroll to top"
            aria-label="Scroll to top"
            class="relative z-10 w-6 h-4 flex items-center justify-center text-[#B68938] hover:opacity-80 transition-opacity cursor-pointer shrink-0">
        <svg class="w-5 h-4 overflow-visible" viewBox="0 0 20 16" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="aelinaTopClaspGold" x1="2" y1="2" x2="18" y2="14" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#F5E4BE" />
                    <stop offset="50%" stop-color="#C79D52" />
                    <stop offset="100%" stop-color="#8A6930" />
                </linearGradient>
            </defs>
            {{-- Sculpted Horizontal 18KT Gold Toggle Bar --}}
            <rect x="3" y="2.2" width="14" height="2.6" rx="1.3" fill="url(#aelinaTopClaspGold)" />
            <circle cx="3.2" cy="3.5" r="1.6" fill="#B68938" />
            <circle cx="16.8" cy="3.5" r="1.6" fill="#B68938" />
            {{-- Tiny Faceted Stud Drop & Vertical Link Pin connecting seamlessly to the chain --}}
            <path d="M10 4.8V16" stroke="#C79D52" stroke-width="1.5" stroke-linecap="round" />
            <polygon points="10,6.2 12.6,8.8 10,11.4 7.4,8.8" fill="#FAF8F5" stroke="#B68938" stroke-width="1.15" />
            <polygon points="10,7.5 11.3,8.8 10,10.1 8.7,8.8" fill="#E9D39D" />
        </svg>
    </button>

    {{-- Gold Chain Track + Milestone Gems + Sliding Diamond + Bottom Ring Cradle --}}
    <div id="atelier-chain-track"
         class="relative flex-1 w-full mb-5 flex justify-center cursor-pointer touch-none">

        {{-- Unlit Champagne Oval-Link Chain Track (Exact 10x16px SVG grid) --}}
        <div class="w-2.5 h-full pointer-events-none"
             style="background-image: url('data:image/svg+xml,{{ $chainSvgMuted }}'); background-repeat: repeat-y; background-position: center top;">
        </div>

        {{-- Illuminated 18KT Gold Link Trail (clip-path reveal = 0 link distortion, 0 layout reflow) --}}
        <div id="atelier-chain-lit"
             class="absolute inset-y-0 left-1/2 -translate-x-1/2 w-2.5 h-full pointer-events-none will-change-[clip-path]"
             style="clip-path: inset(0 0 100% 0); background-image: url('data:image/svg+xml,{{ $chainSvgGold }}'); background-repeat: repeat-y; background-position: center top;">
        </div>

        {{-- 3 Miniature Milestone Gem Charms with clean ivory backing --}}
        @foreach($gemStations as $station)
            <div data-gem-station="{{ $station['pct'] }}"
                 title="{{ $station['title'] }}"
                 style="top: {{ $station['pct'] }}%;"
                 class="atelier-gem-station absolute left-1/2 -translate-x-1/2 -translate-y-1/2 w-4 h-4 flex items-center justify-center pointer-events-none transition-all duration-300 z-10 text-[#C8BFA8] opacity-85 scale-90">
                <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none">
                    <path d="M8 1L13.5 8L8 15L2.5 8L8 1Z" fill="#FAF8F5" stroke="currentColor" stroke-width="1.25" />
                    <path d="M8 3.2L11.2 8L8 12.8L4.8 8L8 3.2Z" fill="currentColor" opacity="0.35" />
                    <path d="M8 4.8L10 8L8 11.2L6 8L8 4.8Z" fill="#FFFFFF" opacity="0.9" />
                </svg>
            </div>
        @endforeach

        {{-- Bottom Finial: Sculpted 18KT Gold Solitaire Ring Band & Prong Cradle --}}
        <button type="button"
                id="atelier-chain-bottom"
                title="Scroll to bottom · Solitaire Ring Setting"
                aria-label="Scroll to bottom"
                class="absolute bottom-0 left-1/2 -translate-x-1/2 translate-y-[20px] z-10 w-8 h-8 flex items-center justify-center text-[#B68938] hover:text-[#9E7E46] transition-transform duration-300 cursor-pointer">
            <svg class="w-8 h-8 overflow-visible" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                <defs>
                    <linearGradient id="aelinaCradleGold" x1="5" y1="6" x2="27" y2="28" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#F6E5BE" />
                        <stop offset="48%" stop-color="#C9A055" />
                        <stop offset="100%" stop-color="#8A6930" />
                    </linearGradient>
                </defs>
                {{-- Curved Cathedral Prong Basket framing Diamond at y ~ 8 --}}
                <path d="M7.5 11C8 15 10.6 17.5 14 18M24.5 11C24 15 21.4 17.5 18 18"
                      stroke="url(#aelinaCradleGold)"
                      stroke-width="2"
                      stroke-linecap="round" />
                <path d="M9.6 6.4L11.3 12M22.4 6.4L20.7 12"
                      stroke="url(#aelinaCradleGold)"
                      stroke-width="1.6"
                      stroke-linecap="round" />
                {{-- Sculpted 18KT Gold Ring Hoop Band --}}
                <circle cx="16" cy="23.4" r="5.5"
                        stroke="url(#aelinaCradleGold)"
                        stroke-width="2.4"
                        fill="#FAF8F5"
                        fill-opacity="0.16" />
                <path d="M12.2 20.4A4.8 4.8 0 0 1 19.8 20.4"
                      stroke="#FFF6DF"
                      stroke-width="0.95"
                      stroke-linecap="round"
                      opacity="0.8" />
            </svg>
        </button>

        {{-- Draggable Thumb: Jeweller's Loupe Prism Bezel + Rotating Brilliant-Cut Solitaire Diamond --}}
        <div id="atelier-diamond-thumb"
             role="slider"
             tabindex="0"
             aria-label="Drag to scroll page"
             aria-valuemin="0"
             aria-valuemax="100"
             aria-valuenow="0"
             style="top: 0; transform: translate3d(-50%, -18px, 0);"
             class="group/thumb absolute left-1/2 w-9 h-9 flex items-center justify-center cursor-grab active:cursor-grabbing z-20 touch-none will-change-transform">

            {{-- Subtle Diamond Fire Prism Refraction Ring --}}
            <span class="atelier-prism-ring absolute w-8 h-8 rounded-full opacity-50 group-hover/thumb:opacity-95 transition-all duration-300 pointer-events-none"
                  style="background: conic-gradient(from 0deg, rgba(232,208,162,0.55), rgba(255,255,255,0.92), rgba(212,235,248,0.6), rgba(246,214,206,0.6), rgba(232,208,162,0.55)); filter: blur(1px);">
            </span>

            {{-- Double-Rim 18KT Gold Jeweller's Loupe Halo (fades out cleanly at 100% so Diamond locks into Ring Prongs) --}}
            <span class="atelier-thumb-halo absolute w-7 h-7 rounded-full bg-[#FAF8F5]/95 border-[1.5px] border-[#C7A46B] shadow-[0_3px_10px_rgba(28,25,23,0.22)] group-hover/thumb:border-[#9E7E46] transition-colors duration-200 pointer-events-none"></span>

            {{-- Crisp Faceted Brilliant-Cut White Diamond SVG --}}
            <svg id="atelier-diamond-gem"
                 class="relative w-5 h-5 will-change-transform transition-transform duration-150"
                 viewBox="0 0 32 32"
                 fill="none"
                 aria-hidden="true">
                <defs>
                    <linearGradient id="aelinaScrollGoldRim" x1="4" y1="4" x2="28" y2="28" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#F5E4BE" />
                        <stop offset="50%" stop-color="#C79D52" />
                        <stop offset="100%" stop-color="#8C6B32" />
                    </linearGradient>
                    <linearGradient id="aelinaDiamondFacet" x1="6" y1="6" x2="26" y2="26" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#FFFFFF" />
                        <stop offset="52%" stop-color="#F4F8FB" />
                        <stop offset="100%" stop-color="#E5DDD0" />
                    </linearGradient>
                </defs>
                <circle cx="16" cy="16" r="12" stroke="url(#aelinaScrollGoldRim)" stroke-width="1.2" opacity="0.65" />
                <polygon points="16,4 24.5,7.5 28,16 24.5,24.5 16,28 7.5,24.5 4,16 7.5,7.5"
                         fill="url(#aelinaDiamondFacet)"
                         stroke="#A68240"
                         stroke-width="1.15"
                         stroke-linejoin="round" />
                <polygon points="16,9.2 20.8,11.2 22.8,16 20.8,20.8 16,22.8 11.2,20.8 9.2,16 11.2,11.2"
                         fill="#FFFFFF"
                         stroke="#C7A46B"
                         stroke-width="0.9"
                         stroke-linejoin="round" />
                <path d="M16 4v5.2M24.5 7.5l-3.7 3.7M28 16h-5.2M24.5 24.5l-3.7-3.7M16 28v-5.2M7.5 24.5l3.7-3.7M4 16h5.2M7.5 7.5l3.7 3.7"
                      stroke="#B89452"
                      stroke-width="0.8"
                      opacity="0.85" />
                <polygon points="16,12 18.8,13.2 20,16 18.8,18.8 16,20 13.2,18.8 12,16 13.2,13.2"
                         fill="#FFFFFF"
                         stroke="#E0CA99"
                         stroke-width="0.7" />
            </svg>

            {{-- Crisp 4-Point Diamond Fire Sparkle --}}
            <svg class="atelier-diamond-glint absolute -top-0.5 -right-0.5 w-3 h-3 text-[#D4AF37] pointer-events-none" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                <path d="M8 0L9.7 6.3L16 8L9.7 9.7L8 16L6.3 9.7L0 8L6.3 6.3L8 0Z" />
            </svg>

            {{-- Whisper-Quiet Depth Pill (Visible on Hover / Drag only) --}}
            <span id="atelier-scroll-tag"
                  class="pointer-events-none absolute right-10 top-1/2 -translate-y-1/2 bg-[#1C1917] text-[#FAF8F5] text-[9.5px] uppercase tracking-[0.2em] font-medium px-2.5 py-1 rounded-full shadow-md opacity-0 group-hover/thumb:opacity-100 transition-opacity duration-200 whitespace-nowrap border border-[#C7A46B]/40 flex items-center gap-1.5">
                <span class="text-[#D4AF37]">&#9670;</span>
                <span id="atelier-scroll-pct">0%</span>
            </span>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.__atelierJewelryScrollBound) return;
        window.__atelierJewelryScrollBound = true;

        let rafId = null;
        let isDragging = false;
        let cachedTrackHeight = 0;
        let cachedMaxScroll = 0;
        let lastLitStations = {};
        let els = null;

        function resolveElements() {
            if (!els) {
                els = {
                    root: document.getElementById('atelier-jewelry-scrollbar'),
                    track: document.getElementById('atelier-chain-track'),
                    lit: document.getElementById('atelier-chain-lit'),
                    thumb: document.getElementById('atelier-diamond-thumb'),
                    gem: document.getElementById('atelier-diamond-gem'),
                    pct: document.getElementById('atelier-scroll-pct'),
                    tag: document.getElementById('atelier-scroll-tag'),
                    topClasp: document.getElementById('atelier-chain-top'),
                    bottomCrown: document.getElementById('atelier-chain-bottom'),
                    stations: Array.from(document.querySelectorAll('[data-gem-station]')).map(function (node) {
                        return { node: node, pct: parseInt(node.getAttribute('data-gem-station') || '0', 10) };
                    }),
                };
            }
            return els;
        }

        function measureDimensions() {
            const e = resolveElements();
            if (!e.root || !e.track) return;

            const docEl = document.documentElement;
            cachedMaxScroll = Math.max(0, docEl.scrollHeight - window.innerHeight);
            cachedTrackHeight = e.track.clientHeight || 0;

            const scrollable = cachedMaxScroll > 40 && cachedTrackHeight > 40;
            e.root.classList.toggle('opacity-0', !scrollable);
            e.root.classList.toggle('pointer-events-none', !scrollable);
            e.root.classList.toggle('opacity-100', scrollable);
            e.root.classList.toggle('pointer-events-auto', scrollable);
        }

        function renderScrollFrame() {
            rafId = null;
            const e = resolveElements();
            if (!e.root || !e.thumb || !e.track) return;

            if (cachedMaxScroll <= 40 || cachedTrackHeight <= 40) {
                measureDimensions();
                if (cachedMaxScroll <= 40) return;
            }

            const scrollTop = window.scrollY || document.documentElement.scrollTop || 0;
            const ratio = Math.min(1, Math.max(0, scrollTop / cachedMaxScroll));
            const pctValue = Math.round(ratio * 100);

            // Travel from just below the Gold Toggle Bar (16px) down into the Gold Ring Prong Cradle (H - 5px)
            const minTravelPx = 16;
            const maxTravelPx = Math.max(minTravelPx + 1, cachedTrackHeight - 5);
            const travelPx = minTravelPx + ratio * (maxTravelPx - minTravelPx);
            e.thumb.style.transform = `translate3d(-50%, ${(travelPx - 18).toFixed(2)}px, 0)`;

            // Reveal illuminated 18KT gold links smoothly from top bar down to the diamond's exact center
            if (e.lit) {
                const litRatio = Math.min(1, Math.max(0, travelPx / Math.max(1, cachedTrackHeight)));
                const unlitBottomPct = Math.max(0, Math.min(100, (1 - litRatio) * 100));
                e.lit.style.clipPath = `inset(0 0 ${unlitBottomPct.toFixed(2)}% 0)`;
            }

            const crowned = pctValue >= 97;
            e.thumb.classList.toggle('is-ring-crowned', crowned);

            if (e.gem && !crowned) {
                const spinDeg = (scrollTop * 0.2) % 360;
                e.gem.style.transform = `rotate(${spinDeg.toFixed(1)}deg)`;
            }

            if (e.pct) {
                e.pct.textContent = crowned ? 'RING SET' : pctValue + '%';
            }

            e.root.setAttribute('aria-valuenow', String(pctValue));
            e.thumb.setAttribute('aria-valuenow', String(pctValue));

            for (let i = 0; i < e.stations.length; i++) {
                const st = e.stations[i];
                const lit = pctValue >= st.pct;
                if (lastLitStations[st.pct] !== lit) {
                    lastLitStations[st.pct] = lit;
                    st.node.classList.toggle('text-[#D4AF37]', lit);
                    st.node.classList.toggle('opacity-100', lit);
                    st.node.classList.toggle('scale-110', lit);
                    st.node.classList.toggle('text-[#C8BFA8]', !lit);
                    st.node.classList.toggle('opacity-85', !lit);
                    st.node.classList.toggle('scale-90', !lit);
                }
            }

            if (e.bottomCrown) {
                e.bottomCrown.classList.toggle('scale-110', crowned);
            }
        }

        function scheduleRender() {
            if (rafId === null) {
                rafId = window.requestAnimationFrame(renderScrollFrame);
            }
        }

        function scrollToClientY(clientY, smooth) {
            const e = resolveElements();
            if (!e.track) return;
            const rect = e.track.getBoundingClientRect();
            const minTravelPx = 16;
            const maxTravelPx = Math.max(minTravelPx + 1, rect.height - 5);
            const usableHeight = Math.max(1, maxTravelPx - minTravelPx);
            const ratio = Math.min(1, Math.max(0, (clientY - rect.top - minTravelPx) / usableHeight));
            const maxScroll = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);

            window.scrollTo({
                top: ratio * maxScroll,
                behavior: smooth ? 'smooth' : 'auto',
            });
        }

        document.addEventListener('DOMContentLoaded', function () {
            const e = resolveElements();
            if (!e.root || !e.track || !e.thumb) return;

            e.thumb.addEventListener('pointerdown', function (ev) {
                ev.preventDefault();
                ev.stopPropagation();
                isDragging = true;
                e.thumb.setPointerCapture(ev.pointerId);
                if (e.tag) e.tag.classList.add('!opacity-100');
                measureDimensions();
                scrollToClientY(ev.clientY, false);
            });

            e.thumb.addEventListener('pointermove', function (ev) {
                if (!isDragging) return;
                scrollToClientY(ev.clientY, false);
            });

            function endDrag(ev) {
                if (!isDragging) return;
                isDragging = false;
                if (e.thumb.hasPointerCapture(ev.pointerId)) {
                    e.thumb.releasePointerCapture(ev.pointerId);
                }
                if (e.tag) e.tag.classList.remove('!opacity-100');
            }

            e.thumb.addEventListener('pointerup', endDrag);
            e.thumb.addEventListener('pointercancel', endDrag);

            e.track.addEventListener('click', function (ev) {
                if (ev.target.closest('#atelier-diamond-thumb') || ev.target.closest('#atelier-chain-bottom')) return;
                scrollToClientY(ev.clientY, true);
            });

            if (e.topClasp) {
                e.topClasp.addEventListener('click', function () {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                });
            }

            if (e.bottomCrown) {
                e.bottomCrown.addEventListener('click', function (ev) {
                    ev.stopPropagation();
                    window.scrollTo({ top: document.documentElement.scrollHeight, behavior: 'smooth' });
                });
            }

            e.thumb.addEventListener('keydown', function (ev) {
                if (ev.key === 'ArrowDown' || ev.key === 'PageDown') {
                    ev.preventDefault();
                    window.scrollBy({ top: window.innerHeight * 0.65, behavior: 'smooth' });
                } else if (ev.key === 'ArrowUp' || ev.key === 'PageUp') {
                    ev.preventDefault();
                    window.scrollBy({ top: -window.innerHeight * 0.65, behavior: 'smooth' });
                } else if (ev.key === 'Home') {
                    ev.preventDefault();
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } else if (ev.key === 'End') {
                    ev.preventDefault();
                    window.scrollTo({ top: document.documentElement.scrollHeight, behavior: 'smooth' });
                }
            });

            if (typeof ResizeObserver !== 'undefined') {
                const ro = new ResizeObserver(function () {
                    measureDimensions();
                    scheduleRender();
                });
                ro.observe(document.body);
                ro.observe(e.track);
            }

            measureDimensions();
            renderScrollFrame();
        });

        window.addEventListener('scroll', scheduleRender, { passive: true });
        window.addEventListener('resize', function () {
            measureDimensions();
            scheduleRender();
        }, { passive: true });
    })();
</script>
