<script>
    // Show entrance on first session visit OR explicit Home ('/') page reload; skip internal navigation & currency-switch reloads
    (function () {
        var navEntry = (window.performance && performance.getEntriesByType)
            ? performance.getEntriesByType('navigation')[0]
            : null;
        var isHomeReload = navEntry && navEntry.type === 'reload' && (window.location.pathname === '/' || window.location.pathname === '');
        var isCurrencyReturn = sessionStorage.getItem('atelier_currency_scroll') !== null;

        window.__shouldShowAtelierLoader = !isCurrencyReturn && (isHomeReload || !sessionStorage.getItem('aelina_atelier_visited'));
        if (!window.__shouldShowAtelierLoader) {
            document.documentElement.classList.add('skip-site-loader');
        }
    })();
</script>

<style>
    .skip-site-loader #atelier-site-loader,
    .preloader-done #atelier-site-loader {
        display: none !important;
    }
</style>

<noscript>
    <style>
        #atelier-site-loader { display: none !important; }
    </style>
</noscript>

{{-- Haute-Joaillerie Entrance Curtain --}}
<div id="atelier-site-loader"
     class="fixed inset-0 z-[999999] flex flex-col items-center justify-center overflow-hidden transition-all duration-700 ease-out"
     style="background: radial-gradient(circle at 50% 44%, #FFFFFF 0%, #FAF8F5 54%, #F1EAE0 100%);"
     role="status"
     aria-label="Loading Aelina Jewel">

    {{-- Subtle Silk Grain --}}
    <div class="absolute inset-0 bg-noise opacity-25 pointer-events-none"></div>

    {{-- Center Haute-Joaillerie Presentation --}}
    <div class="relative z-10 flex flex-col items-center px-6 text-center select-none">

        {{-- Act I: Precision Solitaire Diamond Crest inside Slow Rotating 18KT Bezel Loupe --}}
        <div class="relative w-16 h-16 sm:w-20 sm:h-20 flex items-center justify-center mb-4 sm:mb-5">
            {{-- Outer Rotating Hairline Bezel Halo --}}
            <svg class="absolute inset-0 w-full h-full animate-loupe-halo text-[#C7A46B]/60" viewBox="0 0 80 80" fill="none" aria-hidden="true">
                <circle cx="40" cy="40" r="37" stroke="currentColor" stroke-width="0.75" stroke-dasharray="2 4" />
                <circle cx="40" cy="40" r="32" stroke="currentColor" stroke-width="0.5" opacity="0.45" />
            </svg>

            {{-- Center Brilliant-Cut Diamond Facet Trace --}}
            <svg class="relative w-8 h-8 sm:w-9 sm:h-9 text-[#B89452]" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                <polygon points="14,10 34,10 42,20 24,41 6,20"
                         stroke="currentColor" stroke-width="1.35" stroke-linejoin="round"
                         class="animate-diamond-facet" />
                <path d="M6 20H42 M14 10L18 20L24 41L30 20L34 10 M18 20L24 10L30 20"
                      stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round"
                      class="animate-diamond-facet" />
            </svg>

            {{-- Specular Diamond Light Sparkle --}}
            <svg class="absolute -top-0.5 right-1 w-4 h-4 text-[#D4AF37] animate-solitaire-spark" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12 1L14.2 9.8L23 12L14.2 14.2L12 23L9.8 14.2L1 12L9.8 9.8L12 1Z" />
            </svg>
        </div>

        {{-- Act II: Brand Logo & Monogram Reveal --}}
        <div class="animate-brand-reveal">
            <x-brand-logo width="228" height="122" class="w-44 sm:w-56 lg:w-64 h-auto mx-auto" />
        </div>

        {{-- Act III: Twin Gold Hairlines & Diamond Mark --}}
        <div class="flex items-center justify-center gap-3 mt-4 sm:mt-5 w-48 sm:w-56" aria-hidden="true">
            <span class="h-[1px] flex-1 bg-gradient-to-r from-transparent to-[#C7A46B]/80 origin-right animate-atelier-thread"></span>
            <svg class="w-2 h-2 text-[#B89452] shrink-0 animate-brand-reveal-sub" viewBox="0 0 10 10" fill="currentColor">
                <polygon points="5,0 10,5 5,10 0,5" />
            </svg>
            <span class="h-[1px] flex-1 bg-gradient-to-l from-transparent to-[#C7A46B]/80 origin-left animate-atelier-thread"></span>
        </div>

        {{-- Sleek 18KT Champagne Filament Progress --}}
        <div class="w-32 sm:w-36 h-[1.5px] bg-[#E8E0D2] rounded-full overflow-hidden mt-6 relative">
            <div id="site-loader-progress"
                 class="h-full w-0 rounded-full"
                 style="background: linear-gradient(90deg, #E2CFAF 0%, #B89452 60%, #5A0506 100%); transition: width 1850ms cubic-bezier(0.22, 1, 0.36, 1);"></div>
        </div>
    </div>
</div>

<script>
(function () {
    const loader = document.getElementById('atelier-site-loader');
    const progressBar = document.getElementById('site-loader-progress');
    if (!loader) return;

    if (!window.__shouldShowAtelierLoader) {
        if (loader.parentNode) loader.parentNode.removeChild(loader);
        document.body.classList.add('preloader-done');
        return;
    }

    const isReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (isReducedMotion) {
        loader.style.display = 'none';
        document.body.classList.add('preloader-done');
        sessionStorage.setItem('aelina_atelier_visited', 'true');
        return;
    }

    const minDuration = 2000;
    const startTime = Date.now();
    let dismissed = false;

    requestAnimationFrame(function () {
        requestAnimationFrame(function () {
            if (progressBar) {
                progressBar.style.width = '100%';
            }
        });
    });

    function dismissLoader() {
        if (dismissed) return;
        dismissed = true;

        const elapsed = Date.now() - startTime;
        const remaining = Math.max(0, minDuration - elapsed);

        setTimeout(function () {
            loader.classList.add('opacity-0', '-translate-y-3', 'pointer-events-none');
            document.body.classList.add('preloader-done');
            window.dispatchEvent(new CustomEvent('atelier-loader-done'));
            sessionStorage.setItem('aelina_atelier_visited', 'true');

            setTimeout(function () {
                if (loader && loader.parentNode) {
                    loader.parentNode.removeChild(loader);
                }
            }, 720);
        }, remaining);
    }

    if (document.readyState === 'complete') {
        dismissLoader();
    } else {
        window.addEventListener('load', dismissLoader, { once: true });
        setTimeout(dismissLoader, 2500);
    }
})();
</script>
