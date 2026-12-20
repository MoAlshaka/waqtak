@props(['subtitle' => null])
<div class="brand">
    <span class="brand-mark">
        <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round">
            <path d="M4 7h11" opacity=".95"/>
            <path d="M4 12h16" opacity=".7"/>
            <path d="M4 17h7" opacity=".5"/>
        </svg>
    </span>
    <span class="brand-text">
        <span class="brand-name">{{ __('Waqtak') }}</span>
        <span class="brand-sub">{{ $subtitle ?? __('Your time, in blocks') }}</span>
    </span>
</div>
