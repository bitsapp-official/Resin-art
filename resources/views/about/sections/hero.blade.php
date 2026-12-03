<!-- About Page Hero Section -->
<div class="max-w-3xl mb-5 sm:mb-7 space-y-1.5 sm:space-y-2 animate-fade-up">
    <div class="flex items-center space-x-2.5 text-[9.5px] uppercase tracking-[0.25em] font-medium text-[#8E877D]">
        <span class="w-6 h-[1px] bg-[#D9D2C5] inline-block"></span>
        <span>{{ $aboutPage->eyebrow ?? 'THE HOUSE · EST. 2013' }}</span>
    </div>

    <h1 class="font-editorial text-2xl sm:text-4xl lg:text-[44px] text-[#1C1917] font-light leading-[1.12] tracking-tight">
        {!! $aboutPage->hero_title ?? 'A quiet atelier.' !!}
    </h1>

    @if(!empty($aboutPage->hero_description))
        <p class="text-xs sm:text-[14px] text-[#78716C] font-light leading-relaxed max-w-2xl">
            {{ $aboutPage->hero_description }}
        </p>
    @endif
</div>
