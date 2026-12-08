@props(['type' => 'fox', 'size' => '96'])

@php
$avatars = [
    'fox' => <<<SVG
<circle cx="50" cy="58" r="29" fill="#E8A83A"/>
<polygon points="24,42 18,14 40,34" fill="#E8A83A"/>
<polygon points="76,42 82,14 60,34" fill="#E8A83A"/>
<polygon points="26,38 21,17 38,31" fill="#f9d08a"/>
<polygon points="74,38 79,17 62,31" fill="#f9d08a"/>
<ellipse cx="50" cy="66" rx="14" ry="10" fill="#f9d08a"/>
<circle cx="38" cy="52" r="5.5" fill="#172522"/>
<circle cx="62" cy="52" r="5.5" fill="#172522"/>
<circle cx="39.5" cy="50.5" r="2" fill="#fff"/>
<circle cx="63.5" cy="50.5" r="2" fill="#fff"/>
<ellipse cx="50" cy="61" rx="4" ry="2.5" fill="#172522"/>
<path d="M46,63 Q50,67 54,63" fill="none" stroke="#172522" stroke-width="1.5" stroke-linecap="round"/>
SVG,
    'owl' => <<<SVG
<ellipse cx="50" cy="66" rx="20" ry="22" fill="#8B6336"/>
<circle cx="50" cy="44" r="28" fill="#A07840"/>
<polygon points="30,24 25,8 40,22" fill="#8B6336"/>
<polygon points="70,24 75,8 60,22" fill="#8B6336"/>
<circle cx="38" cy="45" r="12" fill="#F7F6F0"/>
<circle cx="62" cy="45" r="12" fill="#F7F6F0"/>
<circle cx="38" cy="45" r="8" fill="#D99A45"/>
<circle cx="62" cy="45" r="8" fill="#D99A45"/>
<circle cx="38" cy="45" r="5" fill="#172522"/>
<circle cx="62" cy="45" r="5" fill="#172522"/>
<circle cx="39.5" cy="43.5" r="2" fill="#fff"/>
<circle cx="63.5" cy="43.5" r="2" fill="#fff"/>
<polygon points="50,52 46,59 54,59" fill="#D99A45"/>
SVG,
    'robot' => <<<SVG
<line x1="50" y1="10" x2="50" y2="22" stroke="#53635b" stroke-width="3.5"/>
<circle cx="50" cy="8" r="5" fill="#D99A45"/>
<rect x="18" y="22" width="64" height="54" rx="12" fill="#8fa5a0"/>
<rect x="10" y="38" width="10" height="20" rx="4" fill="#6b8880"/>
<rect x="80" y="38" width="10" height="20" rx="4" fill="#6b8880"/>
<rect x="27" y="34" width="18" height="13" rx="5" fill="#176B5B"/>
<rect x="55" y="34" width="18" height="13" rx="5" fill="#176B5B"/>
<rect x="31" y="37.5" width="10" height="6" rx="2.5" fill="#a8e6d4"/>
<rect x="59" y="37.5" width="10" height="6" rx="2.5" fill="#a8e6d4"/>
<rect x="30" y="57" width="40" height="5" rx="2.5" fill="#53635b"/>
<circle cx="38" cy="66" r="2.5" fill="#53635b"/>
<circle cx="50" cy="66" r="2.5" fill="#53635b"/>
<circle cx="62" cy="66" r="2.5" fill="#53635b"/>
SVG,
    'guardian' => <<<SVG
<path d="M50 8 L82 24 L82 62 Q82 84 50 94 Q18 84 18 62 L18 24 Z" fill="#176B5B"/>
<path d="M50 16 L76 29 L76 62 Q76 80 50 88 Q24 80 24 62 L24 29 Z" fill="#1a7e6b"/>
<polygon points="50,30 54.4,43.1 68.5,43.1 57.1,51.4 61.5,64.5 50,56.2 38.5,64.5 42.9,51.4 31.5,43.1 45.6,43.1" fill="#D99A45"/>
SVG,
    'princess' => <<<SVG
<rect x="14" y="58" width="72" height="28" rx="6" fill="#D99A45"/>
<polygon points="14,58 14,22 32,44 50,12 68,44 86,22 86,58" fill="#D99A45"/>
<circle cx="50" cy="52" r="7" fill="#176B5B"/>
<circle cx="25" cy="55" r="6" fill="#176B5B"/>
<circle cx="75" cy="55" r="6" fill="#176B5B"/>
<circle cx="31" cy="26" r="4" fill="#fff9"/>
<circle cx="50" cy="18" r="5" fill="#fff9"/>
<circle cx="69" cy="26" r="4" fill="#fff9"/>
<line x1="14" y1="72" x2="86" y2="72" stroke="#b87d2f" stroke-width="1.5"/>
SVG,
    'explorer' => <<<SVG
<circle cx="50" cy="50" r="42" fill="#F7F6F0" stroke="#D7DED4" stroke-width="2"/>
<circle cx="50" cy="50" r="36" fill="#F7F6F0"/>
<line x1="50" y1="18" x2="50" y2="82" stroke="#D7DED4" stroke-width="1"/>
<line x1="18" y1="50" x2="82" y2="50" stroke="#D7DED4" stroke-width="1"/>
<text x="50" y="22" text-anchor="middle" font-size="10" font-weight="800" fill="#25342F" font-family="sans-serif">N</text>
<text x="50" y="84" text-anchor="middle" font-size="9" fill="#53635b" font-family="sans-serif">S</text>
<text x="82" y="54" text-anchor="middle" font-size="9" fill="#53635b" font-family="sans-serif">E</text>
<text x="18" y="54" text-anchor="middle" font-size="9" fill="#53635b" font-family="sans-serif">O</text>
<polygon points="50,22 46,54 54,54" fill="#D99A45"/>
<polygon points="50,78 46,54 54,54" fill="#53635b"/>
<circle cx="50" cy="50" r="5" fill="#25342F"/>
<circle cx="50" cy="50" r="2.5" fill="#D99A45"/>
SVG,
    'skater' => <<<SVG
<circle cx="52" cy="20" r="15" fill="#D99A45"/>
<rect x="40" y="34" width="24" height="30" rx="8" fill="#176B5B"/>
<line x1="40" y1="45" x2="24" y2="36" stroke="#176B5B" stroke-width="5" stroke-linecap="round"/>
<line x1="62" y1="50" x2="78" y2="40" stroke="#176B5B" stroke-width="5" stroke-linecap="round"/>
<line x1="46" y1="64" x2="38" y2="78" stroke="#176B5B" stroke-width="5" stroke-linecap="round"/>
<line x1="58" y1="64" x2="66" y2="78" stroke="#176B5B" stroke-width="5" stroke-linecap="round"/>
<rect x="22" y="78" width="58" height="9" rx="4.5" fill="#25342F"/>
<circle cx="30" cy="90" r="4.5" fill="#53635b"/>
<circle cx="72" cy="90" r="4.5" fill="#53635b"/>
SVG,
    'musician' => <<<SVG
<path d="M20,58 C20,27 80,27 80,58" fill="none" stroke="#25342F" stroke-width="8" stroke-linecap="round"/>
<rect x="10" y="54" width="18" height="28" rx="8" fill="#176B5B"/>
<rect x="72" y="54" width="18" height="28" rx="8" fill="#176B5B"/>
<circle cx="19" cy="68" r="6" fill="#D99A45"/>
<circle cx="81" cy="68" r="6" fill="#D99A45"/>
<circle cx="19" cy="68" r="3" fill="#b87d2f"/>
<circle cx="81" cy="68" r="3" fill="#b87d2f"/>
<text x="38" y="90" font-size="20" fill="#D99A45" font-family="sans-serif">♪</text>
<text x="55" y="85" font-size="14" fill="#D99A45" font-family="sans-serif">♫</text>
SVG,
    'dragon' => <<<SVG
<polygon points="29,42 22,12 38,36" fill="#105446"/>
<polygon points="71,42 78,12 62,36" fill="#105446"/>
<ellipse cx="50" cy="60" rx="30" ry="27" fill="#176B5B"/>
<ellipse cx="37" cy="52" rx="9" ry="7" fill="#D99A45"/>
<ellipse cx="63" cy="52" rx="9" ry="7" fill="#D99A45"/>
<circle cx="37" cy="52" r="4.5" fill="#172522"/>
<circle cx="63" cy="52" r="4.5" fill="#172522"/>
<circle cx="38.5" cy="50.5" r="1.8" fill="#fff"/>
<circle cx="64.5" cy="50.5" r="1.8" fill="#fff"/>
<ellipse cx="50" cy="69" rx="13" ry="8" fill="#1a7e6b"/>
<circle cx="44" cy="67" r="3" fill="#105446"/>
<circle cx="56" cy="67" r="3" fill="#105446"/>
<ellipse cx="50" cy="80" rx="6" ry="4" fill="#D99A45" opacity="0.65"/>
<ellipse cx="47" cy="86" rx="3.5" ry="2.5" fill="#D99A45" opacity="0.4"/>
<ellipse cx="53" cy="86" rx="3.5" ry="2.5" fill="#D99A45" opacity="0.4"/>
SVG,
];
$svg = $avatars[$type === 'lunar' ? 'princess' : $type] ?? $avatars['fox'];
$image = \App\Services\LuminaAssets::path($type);
@endphp

@if ($image)
    <img src="{{ asset($image) }}" alt="" width="{{ $size }}" height="{{ $size }}" style="object-fit:contain">
@else
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="{{ $size }}" height="{{ $size }}" aria-hidden="true" @style(['filter: hue-rotate(35deg)' => $type === 'lunar'])>
        {!! $svg !!}
    </svg>
@endif
