<x-app-layout title="Verify Email — Aelina Jewel">
    <div class="min-h-[70vh] flex items-center justify-center pt-2 sm:pt-4 pb-12 sm:pb-16 px-4 sm:px-6 lg:px-12 xl:px-20 w-full min-w-0">
        <div class="max-w-[1060px] w-full grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-16 items-center">
            
            {{-- Left column welcome text --}}
            <div class="lg:col-span-5 space-y-2.5 sm:space-y-3.5 text-left relative z-10">
                <div class="flex items-center space-x-2.5 text-[9.5px] uppercase tracking-[0.25em] font-medium text-[#8E877D]">
                    <span class="w-6 h-[1px] bg-[#D9D2C5] inline-block"></span>
                    <span>VERIFICATION</span>
                </div>
                <h1 class="font-editorial text-3xl sm:text-4xl lg:text-[46px] text-[#1C1917] font-light leading-[1.15] tracking-tight">
                    Verify your <span class="block mt-1 italic font-normal text-[#1C1917]">email.</span>
                </h1>
                <p class="text-[13.5px] sm:text-[14px] text-[#78716C] font-light leading-relaxed max-w-sm pt-1">
                    Please check your inbox for a secure activation link to complete your atelier registration.
                </p>
            </div>

            {{-- Right column verification info container --}}
            <div class="lg:col-span-7 flex justify-center lg:justify-end relative z-10 w-full min-w-0">
                <div class="w-full max-w-[540px] glass rounded-[1.5rem] sm:rounded-[2.25rem] p-5 sm:p-8 md:p-12 space-y-6 sm:space-y-7 relative overflow-hidden shadow-[0_8px_30px_rgb(0,0,0,0.02)]">
                    
                    {{-- Subtle decorative gradient blob behind the card content --}}
                    <div class="absolute -top-24 -right-24 w-64 h-64 bg-[#F2EDE4]/60 rounded-full blur-3xl -z-10 pointer-events-none"></div>

                    @if (session('message'))
                        <div class="mb-4">
                            <x-alert type="success" :message="session('message')" />
                        </div>
                    @endif

                    @if (session('smtp_error'))
                        <div class="mb-4">
                            <x-alert type="warning" :message="session('smtp_error')" />
                        </div>
                    @endif

                    <div class="space-y-4 sm:space-y-5 text-[13.5px] sm:text-[14px] text-[#524C46] leading-relaxed font-light">
                        <p>
                            Before getting started, please verify your email address by clicking on the secure, cryptographically signed link we just emailed to you.
                        </p>
                        <div class="bg-white/70 border border-[#EBE6DD] rounded-xl sm:rounded-2xl p-3.5 sm:p-5 flex items-center space-x-3.5 shadow-xs min-w-0">
                            <div class="w-9 h-9 rounded-full bg-[#FAF7F2] border border-[#E8E2D8] flex items-center justify-center flex-shrink-0">
                                <svg class="w-4 h-4 text-[#A89F91]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-[9.5px] sm:text-[10px] uppercase tracking-[0.18em] text-[#8E877D] font-semibold">Awaiting Verification For</p>
                                <p class="font-medium text-[#1C1917] text-[13px] sm:text-[13.5px] truncate tracking-normal mt-0.5 break-all">{{ auth()->user()->email }}</p>
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('verification.send') }}" class="pt-2">
                        @csrf
                        <button type="submit" class="w-full sm:w-auto bg-[#1A1615] hover:bg-[#2C2724] text-white text-[10.5px] sm:text-[11px] uppercase tracking-[0.22em] font-semibold px-6 sm:px-8 py-3.5 sm:py-4 rounded-full transition-all cursor-pointer shadow-sm hover:shadow-md active:scale-[0.99] whitespace-nowrap">
                            Resend Secure Link
                        </button>
                    </form>

                    <div class="pt-6 border-t border-[#EBE6DD]/80 flex flex-wrap items-center justify-between gap-3 text-xs text-[#78716C] font-normal">
                        <span>Need to switch accounts?</span>
                        <a href="/logout" class="text-[#1C1917] hover:text-[#A89F91] font-medium transition-colors cursor-pointer underline underline-offset-4">
                            Securely Sign Out
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
