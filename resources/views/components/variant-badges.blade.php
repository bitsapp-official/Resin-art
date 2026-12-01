@props([
    'purity' => null,
    'color' => null,
    'size' => null,
    'carat' => null,
    'clarity' => null,
    'diamondColor' => null,
])

@php
    $normalizedSize = null;
    if (!empty($size)) {
        $s = trim((string) $size);
        $normalizedSize = str_starts_with(strtolower($s), 'size') ? $s : 'Size ' . $s;
    }

    $normalizedCarat = null;
    if (!empty($carat)) {
        $c = trim((string) $carat);
        $normalizedCarat = (str_contains(strtolower($c), 'ct') || str_contains(strtolower($c), 'carat')) ? $c : $c . ' ct';
    }
@endphp

@if($purity || $color || $normalizedSize || $normalizedCarat || $clarity || $diamondColor)
    <div {{ $attributes->merge(['class' => 'flex items-center gap-1.5 flex-wrap pt-1 pb-0.5']) }}>
        @if($purity)
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[9.5px] uppercase tracking-[0.1em] font-medium bg-[#F5F2EB] text-[#1C1917] border border-[#DFD9CE]">
                {{ $purity }}
            </span>
        @endif
        @if($color)
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[9.5px] uppercase tracking-[0.1em] font-medium bg-[#F5F2EB] text-[#7A6038] border border-[#DFD9CE]">
                {{ $color }}
            </span>
        @endif
        @if($normalizedSize)
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[9.5px] uppercase tracking-[0.1em] font-medium bg-[#F5F2EB] text-[#57534E] border border-[#DFD9CE]">
                {{ $normalizedSize }}
            </span>
        @endif
        @if($normalizedCarat)
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[9.5px] uppercase tracking-[0.1em] font-medium bg-[#F5F2EB] text-[#57534E] border border-[#DFD9CE]">
                {{ $normalizedCarat }}
            </span>
        @endif
        @if($clarity)
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[9.5px] uppercase tracking-[0.1em] font-semibold bg-[#F7F1EE] text-[#5a0506] border border-[#E2D2CD]">
                {{ $clarity }}
            </span>
        @endif
        @if($diamondColor)
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[9.5px] uppercase tracking-[0.1em] font-medium bg-[#F5F2EB] text-[#57534E] border border-[#DFD9CE]">
                {{ $diamondColor }}
            </span>
        @endif
    </div>
@endif
