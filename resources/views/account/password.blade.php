<x-account-layout 
    title="Change Password" 
    header-title="Security" 
    header-italic=" & password." 
    header-subtitle="Update your security credentials to keep your account safe.">
    
    <div class="glass rounded-[1.75rem] p-7 sm:p-9 space-y-6">
        
        <form method="POST" action="{{ route('account.password.update') }}" class="space-y-5 text-xs max-w-lg">
            @csrf
            @method('PUT')

            <div class="space-y-1.5">
                <label class="block text-[9.5px] uppercase tracking-[0.2em] font-medium text-[#8E877D]">CURRENT PASSWORD *</label>
                <x-password-input name="current_password" required autofocus autocomplete="current-password" placeholder="••••••••" rounded="rounded-[1.125rem]" :has-error="$errors->has('current_password')" />
                @error('current_password')
                    <p class="text-[10px] text-red-600 pl-2 pt-0.5 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label class="block text-[9.5px] uppercase tracking-[0.2em] font-medium text-[#8E877D]">NEW PASSWORD *</label>
                <x-password-input name="password" required autocomplete="new-password" placeholder="••••••••" rounded="rounded-[1.125rem]" :has-error="$errors->has('password')" />
                @error('password')
                    <p class="text-[10px] text-red-600 pl-2 pt-0.5 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label class="block text-[9.5px] uppercase tracking-[0.2em] font-medium text-[#8E877D]">CONFIRM NEW PASSWORD *</label>
                <x-password-input name="password_confirmation" required autocomplete="new-password" placeholder="••••••••" rounded="rounded-[1.125rem]" :has-error="$errors->has('password_confirmation')" />
                @error('password_confirmation')
                    <p class="text-[10px] text-red-600 pl-2 pt-0.5 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-2">
                <button type="submit" class="bg-[#1C1917] hover:bg-[#2C2724] text-white text-[10px] uppercase tracking-[0.25em] font-semibold py-3.5 px-8 rounded-full transition-all duration-300 shadow-xs cursor-pointer">
                    UPDATE PASSWORD
                </button>
            </div>
        </form>
    </div>
</x-account-layout>
