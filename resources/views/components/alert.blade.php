@props([
    'type' => 'success', // 'success', 'info', 'error'
    'title' => null,
    'message' => null,
    'dismissible' => true,
    'autoClose' => 3500, // Disappears automatically after 3.5 seconds
])

<div x-data="{ show: true }"
     x-init="@if($autoClose) setTimeout(() => { show = false; }, {{ $autoClose }}) @endif"
     x-show="show"
     x-cloak
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0 -translate-y-2 scale-[0.99]"
     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
     x-transition:leave="transition ease-in duration-250"
     x-transition:leave-start="opacity-100 translate-y-0 scale-100 max-h-40"
     x-transition:leave-end="opacity-0 -translate-y-1 scale-[0.99] max-h-0 py-0 overflow-hidden"
     class="atelier-alert-toast atelier-alert-{{ $type }}"
     role="alert">

    {{-- Left Side: Brand-Matched Seal Icon + Typography --}}
    <div class="atelier-alert-body" style="align-items: {{ $title ? 'flex-start' : 'center' }};">
        @if($type === 'success')
            <div class="atelier-alert-icon atelier-alert-icon-success" aria-hidden="true">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
            </div>
        @elseif($type === 'error')
            <div class="atelier-alert-icon atelier-alert-icon-error" aria-hidden="true">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </div>
        @elseif($type === 'warning')
            <div class="atelier-alert-icon atelier-alert-icon-warning" aria-hidden="true">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 9v4"></path>
                    <path d="M12 17h.01"></path>
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                </svg>
            </div>
        @else
            <div class="atelier-alert-icon atelier-alert-icon-info" aria-hidden="true">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
            </div>
        @endif

        <div class="atelier-alert-content">
            @if($title)
                <div class="atelier-alert-title">{{ $title }}</div>
            @endif
            @if($message || $slot->isNotEmpty())
                <div class="{{ $title ? 'atelier-alert-subtitle' : 'atelier-alert-message' }}">
                    {{ $message ?? $slot }}
                </div>
            @endif
        </div>
    </div>

    {{-- Right Side: Subtle Warm-Taupe Close Action --}}
    @if($dismissible)
        <button type="button"
                @click="show = false"
                class="atelier-alert-close"
                aria-label="Close message">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>
    @endif
</div>

@once
<style>
    .atelier-alert-toast:not([style*="display: none"]):not([style*="display:none"]) {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 14px !important;
        width: 100% !important;
        margin-bottom: 18px !important;
        padding: 13px 18px !important;
        border-radius: 14px !important;
        box-sizing: border-box !important;
        box-shadow: 0 10px 26px -10px rgba(28, 25, 23, 0.08), 0 1px 3px rgba(28, 25, 23, 0.03) !important;
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif !important;
        backdrop-filter: blur(10px) !important;
    }
    .atelier-alert-toast[style*="display: none"],
    .atelier-alert-toast[style*="display:none"],
    [x-cloak] {
        display: none !important;
    }
    .atelier-alert-body {
        display: flex !important;
        flex-direction: row !important;
        gap: 12px !important;
        min-width: 0 !important;
        flex: 1 1 auto !important;
    }
    .atelier-alert-icon {
        width: 26px !important;
        height: 26px !important;
        min-width: 26px !important;
        border-radius: 9999px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        flex-shrink: 0 !important;
    }
    .atelier-alert-content {
        min-width: 0 !important;
        flex: 1 1 auto !important;
    }
    .atelier-alert-title {
        font-size: 13px !important;
        font-weight: 600 !important;
        color: #1C1917 !important;
        line-height: 1.35 !important;
        letter-spacing: 0.01em !important;
    }
    .atelier-alert-message {
        font-size: 13px !important;
        font-weight: 500 !important;
        color: #1C1917 !important;
        line-height: 1.4 !important;
        letter-spacing: 0.01em !important;
    }
    .atelier-alert-subtitle {
        font-size: 12px !important;
        font-weight: 400 !important;
        color: #78716C !important;
        line-height: 1.45 !important;
        margin-top: 2px !important;
    }
    .atelier-alert-close {
        background: transparent !important;
        border: none !important;
        color: #8E877D !important;
        cursor: pointer !important;
        padding: 6px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        border-radius: 9999px !important;
        transition: color 0.2s, background-color 0.2s !important;
        flex-shrink: 0 !important;
        margin-left: auto !important;
    }
    .atelier-alert-close:hover {
        color: #1C1917 !important;
        background-color: rgba(28, 25, 23, 0.05) !important;
    }

    /* Brand Palette Variants: Alabaster Ivory (#FAF8F5), Obsidian (#1C1917), Champagne Gold (#C8A96E / #A87432) */
    .atelier-alert-success {
        background: linear-gradient(135deg, #FFFDF9 0%, #F7F2E8 100%) !important;
        border: 1px solid #DFD9CE !important;
        border-left: 3px solid #C8A96E !important;
    }
    .atelier-alert-icon-success {
        background-color: #1C1917 !important;
        color: #E6C993 !important;
        border: 1px solid rgba(200, 169, 110, 0.45) !important;
    }

    .atelier-alert-error {
        background: linear-gradient(135deg, #FFFDFC 0%, #FBF3F2 100%) !important;
        border: 1px solid #E8D2D0 !important;
        border-left: 3px solid #9B2C2C !important;
    }
    .atelier-alert-icon-error {
        background-color: #9B2C2C !important;
        color: #FFFDFC !important;
    }

    .atelier-alert-warning {
        background: linear-gradient(135deg, #FFFDF8 0%, #FAF3E5 100%) !important;
        border: 1px solid #E5D4B3 !important;
        border-left: 3px solid #A87432 !important;
    }
    .atelier-alert-icon-warning {
        background-color: #A87432 !important;
        color: #FFFDF8 !important;
    }

    .atelier-alert-info {
        background: linear-gradient(135deg, #FAF8F5 0%, #F3EDE3 100%) !important;
        border: 1px solid #DFD9CE !important;
        border-left: 3px solid #78716C !important;
    }
    .atelier-alert-icon-info {
        background-color: #F2ECE2 !important;
        color: #57534E !important;
        border: 1px solid #DFD9CE !important;
    }
</style>
@endonce
