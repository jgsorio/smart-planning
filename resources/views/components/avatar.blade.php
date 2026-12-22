@props(['gender' => 'male', 'seed' => 0])
@php
    $h = crc32('avatar'.$seed);
    $skin = ['#f5d0b0', '#e8b98e', '#c68e63', '#8d5a3b', '#5e3a24'][$h % 5];
    $hair = ['#2b1d14', '#5a3a22', '#b5651d', '#111827', '#d6b25e', '#7c2d12'][($h >> 3) % 6];
    $shirt = ['#38bdf8', '#f472b6', '#a78bfa', '#fb923c', '#34d399', '#f87171', '#facc15', '#60a5fa'][($h >> 6) % 8];
    $bg = ['#1e3a5f', '#3b1f4a', '#14463a', '#4a2c1a', '#2b2f55'][($h >> 9) % 5];
    $female = $gender === 'female';
@endphp
<svg viewBox="0 0 100 100" {{ $attributes->merge(['class' => 'block rounded-full']) }} role="img" aria-label="{{ $female ? 'Avatar feminino' : 'Avatar masculino' }}">
    <circle cx="50" cy="50" r="50" fill="{{ $bg }}"/>
    @if ($female)
        <path d="M24 52C20 20 38 12 50 12S80 20 76 52C76 68 80 74 74 82L26 82C20 74 24 68 24 52Z" fill="{{ $hair }}"/>
    @endif
    <path d="M12 100C14 78 30 70 50 70S86 78 88 100Z" fill="{{ $shirt }}"/>
    <rect x="43" y="58" width="14" height="16" rx="5" fill="{{ $skin }}"/>
    <ellipse cx="50" cy="46" rx="17" ry="20" fill="{{ $skin }}"/>
    @if ($female)
        <path d="M32 47C31 26 44 21 50 21S69 27 68 47C62 37 55 33 46 30C40 35 35 40 32 47Z" fill="{{ $hair }}"/>
        <circle cx="33" cy="53" r="2" fill="#fbbf24"/><circle cx="67" cy="53" r="2" fill="#fbbf24"/>
    @else
        <path d="M32 45C30 22 42 17 50 17S70 24 68 45C64 37 58 32 50 32S36 37 32 45Z" fill="{{ $hair }}"/>
    @endif
    <circle cx="43" cy="48" r="2.2" fill="#1f2937"/><circle cx="57" cy="48" r="2.2" fill="#1f2937"/>
    <path d="M44 56Q50 61 56 56" stroke="#7c2d12" stroke-width="1.8" fill="none" stroke-linecap="round"/>
</svg>
