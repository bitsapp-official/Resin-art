<x-app-layout title="Terms & Conditions — Aelina Jewel">
    <div class="min-h-[70vh] max-w-4xl mx-auto px-4 sm:px-6 pt-2 sm:pt-4 pb-12 sm:pb-16 space-y-6 sm:space-y-8 w-full min-w-0">
        
        <div class="space-y-2 sm:space-y-2.5 border-b border-[#E5DFD3]/80 pb-4 sm:pb-6">
            <div class="flex items-center space-x-2.5 text-[9.5px] uppercase tracking-[0.26em] font-medium text-[#8E877D]">
                <span class="w-6 h-[1px] bg-[#D9D2C5] inline-block"></span>
                <span>ATELIER AGREEMENTS</span>
            </div>
            <h1 class="font-editorial text-2xl sm:text-3xl lg:text-[38px] text-[#1C1917] font-light leading-tight">
                Terms & <em class="italic font-normal">conditions.</em>
            </h1>
        </div>

        <div class="prose prose-[#1C1917] max-w-none text-[14px] text-[#524C46] font-light leading-relaxed space-y-8">
            {!! \App\Models\SiteSetting::get('terms_and_conditions', '<p>Terms and conditions content will appear here.</p>') !!}
        </div>

    </div>
</x-app-layout>
