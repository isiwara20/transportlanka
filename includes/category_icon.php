<?php
declare(strict_types=1);

/**
 * Modern duotone side-profile vehicle category icons (2026 mobility app style).
 * Expects $slug and optional $class, $size ('sm'|'md'|'lg'), $label.
 */
$slug = (string)($slug ?? ($cat['slug'] ?? $c['slug'] ?? ''));
$class = (string)($class ?? 'tl-cat-glyph');
$size = (string)($size ?? 'md');
$label = (string)($label ?? ($cat['name'] ?? $c['name'] ?? ucwords(str_replace('-', ' ', $slug))));

$themes = [
    'economy-cars'      => ['tone' => 1, 'body' => '#0F766E', 'accent' => '#5EEAD4'],
    'hatchbacks'        => ['tone' => 2, 'body' => '#1D4ED8', 'accent' => '#93C5FD'],
    'sedans'            => ['tone' => 3, 'body' => '#102C43', 'accent' => '#64748B'],
    'premium-cars'      => ['tone' => 4, 'body' => '#B45309', 'accent' => '#FCD34D'],
    'suvs'              => ['tone' => 5, 'body' => '#047857', 'accent' => '#6EE7B7'],
    'luxury-vehicles'   => ['tone' => 6, 'body' => '#7C2D12', 'accent' => '#F5A45D'],
    'vans'              => ['tone' => 1, 'body' => '#0E7490', 'accent' => '#67E8F9'],
    'mini-buses'        => ['tone' => 2, 'body' => '#1E40AF', 'accent' => '#93C5FD'],
    'passenger-buses'   => ['tone' => 3, 'body' => '#0F172A', 'accent' => '#35B7A9'],
    '4x4-vehicles'      => ['tone' => 5, 'body' => '#166534', 'accent' => '#86EFAC'],
    'wedding-vehicles'  => ['tone' => 6, 'body' => '#9D174D', 'accent' => '#F9A8D4'],
    'goods-transport'   => ['tone' => 4, 'body' => '#92400E', 'accent' => '#FBBF24'],
    'recovery-vehicles' => ['tone' => 2, 'body' => '#B91C1C', 'accent' => '#FCA5A5'],
];

$t = $themes[$slug] ?? $themes['sedans'];
$body = $t['body'];
$acc = $t['accent'];

// Crisp 80x52 duotone side-profile SVG icons
$svgs = [
    'economy-cars' => '
        <rect x="8" y="38" width="64" height="3" rx="1.5" fill="currentColor" opacity=".12"/>
        <path d="M16 34l3.5-9.5c1-2.5 3.4-4 6.1-4H47c2.6 0 4.9 1.4 6 3.7L57 28h5.5c2.2 0 4 1.8 4 4v2c0 1.7-1.3 3-3 3H16a3 3 0 0 1-3-3v0a3 3 0 0 1 3-3z" fill="'.$body.'"/>
        <path d="M23.5 23.5h12v5.5H20.8l2.7-5.5zm14.5 0h9.2l4.2 5.5H38v-5.5z" fill="'.$acc.'" opacity=".85"/>
        <rect x="61" y="30" width="4.5" height="2.4" rx="1.2" fill="#FEF08A"/>
        <circle cx="24" cy="36.5" r="5.5" fill="#0F172A"/><circle cx="24" cy="36.5" r="2.4" fill="#E2E8F0"/>
        <circle cx="53" cy="36.5" r="5.5" fill="#0F172A"/><circle cx="53" cy="36.5" r="2.4" fill="#E2E8F0"/>',

    'hatchbacks' => '
        <rect x="8" y="38" width="64" height="3" rx="1.5" fill="currentColor" opacity=".12"/>
        <path d="M14 34v-4c0-5 3.2-10 8.5-11.5h23c2.8 0 5.4 1.5 6.8 4L56 28h6.5c2.2 0 4 1.8 4 4v2a3 3 0 0 1-3 3H17a3 3 0 0 1-3-3z" fill="'.$body.'"/>
        <path d="M21 22.5h13v6H18.5c.4-2.8 1.1-4.8 2.5-6zm15.5 0h8.5l4.2 6H36.5v-6z" fill="'.$acc.'" opacity=".85"/>
        <rect x="61.5" y="30" width="4" height="2.4" rx="1.2" fill="#FEF08A"/>
        <circle cx="23" cy="36.5" r="5.6" fill="#0F172A"/><circle cx="23" cy="36.5" r="2.4" fill="#E2E8F0"/>
        <circle cx="54" cy="36.5" r="5.6" fill="#0F172A"/><circle cx="54" cy="36.5" r="2.4" fill="#E2E8F0"/>',

    'sedans' => '
        <rect x="6" y="38" width="68" height="3" rx="1.5" fill="currentColor" opacity=".12"/>
        <path d="M10 34v-2c0-2.2 1.8-4 4-4h6l5-7c1.2-1.7 3.2-2.7 5.3-2.7h19.2c2.2 0 4.3 1.1 5.5 2.9L60 28h6c2.2 0 4 1.8 4 4v2a3 3 0 0 1-3 3H13a3 3 0 0 1-3-3z" fill="'.$body.'"/>
        <path d="M25.5 21.5h13v6.5H22.2l3.3-6.5zm15.5 0h10.2l4.6 6.5H41v-6.5z" fill="'.$acc.'" opacity=".85"/>
        <rect x="64.5" y="30" width="4.5" height="2.4" rx="1.2" fill="#FEF08A"/>
        <circle cx="23" cy="36.5" r="5.5" fill="#0F172A"/><circle cx="23" cy="36.5" r="2.4" fill="#E2E8F0"/>
        <circle cx="57" cy="36.5" r="5.5" fill="#0F172A"/><circle cx="57" cy="36.5" r="2.4" fill="#E2E8F0"/>',

    'premium-cars' => '
        <rect x="5" y="38" width="70" height="3" rx="1.5" fill="currentColor" opacity=".12"/>
        <path d="M9 33.5v-1.5c0-2.5 2-4.5 4.5-4.5h6.5l5.5-7.2c1.2-1.6 3.1-2.5 5.1-2.5h19.8c2.3 0 4.5 1.1 5.8 3l5.3 6.7h6c2.2 0 4 1.8 4 4v2a3 3 0 0 1-3 3H12a3 3 0 0 1-3-3z" fill="'.$body.'"/>
        <path d="M26 21h13v6.5H22.5L26 21zm15.5 0h10.5l4.8 6.5H41.5V21z" fill="'.$acc.'" opacity=".9"/>
        <path d="M12 31h56" stroke="'.$acc.'" stroke-width="1.2" opacity=".5"/>
        <circle cx="23" cy="36.5" r="5.6" fill="#0F172A"/><circle cx="23" cy="36.5" r="2.6" fill="#FDE68A"/>
        <circle cx="58" cy="36.5" r="5.6" fill="#0F172A"/><circle cx="58" cy="36.5" r="2.6" fill="#FDE68A"/>',

    'suvs' => '
        <rect x="7" y="39" width="66" height="3" rx="1.5" fill="currentColor" opacity=".12"/>
        <path d="M12 33V20.5c0-2.5 2-4.5 4.5-4.5h32c2.2 0 4.3 1.2 5.4 3.1L58 26h6.5c2.2 0 4 1.8 4 4v3a3 3 0 0 1-3 3H15a3 3 0 0 1-3-3z" fill="'.$body.'"/>
        <path d="M16 19.5h14v7H16v-7zm16.5 0h16l3.5 7H32.5v-7z" fill="'.$acc.'" opacity=".85"/>
        <rect x="20" y="13.5" width="24" height="2" rx="1" fill="#0F172A" opacity=".55"/>
        <circle cx="24" cy="36.5" r="6.2" fill="#0F172A"/><circle cx="24" cy="36.5" r="2.6" fill="#E2E8F0"/>
        <circle cx="55" cy="36.5" r="6.2" fill="#0F172A"/><circle cx="55" cy="36.5" r="2.6" fill="#E2E8F0"/>',

    'luxury-vehicles' => '
        <rect x="4" y="38" width="72" height="3" rx="1.5" fill="currentColor" opacity=".12"/>
        <path d="M8 33.5v-1.5c0-2.5 2-4.5 4.5-4.5H19l5.5-7c1.2-1.6 3.1-2.5 5.1-2.5h21.8c2.3 0 4.5 1.1 5.8 3l5.3 6.5h6c2.2 0 4 1.8 4 4v2a3 3 0 0 1-3 3H11a3 3 0 0 1-3-3z" fill="'.$body.'"/>
        <path d="M25.5 21h14v6.5h-17l3-6.5zm16.5 0h10.5l4.8 6.5H42V21z" fill="'.$acc.'" opacity=".9"/>
        <path d="M35 12l2.5 3.5L40 12l2.5 3.5L45 12v4.5H35V12z" fill="#F5A45D"/>
        <circle cx="22.5" cy="36.5" r="5.6" fill="#0F172A"/><circle cx="22.5" cy="36.5" r="2.6" fill="#F5A45D"/>
        <circle cx="58.5" cy="36.5" r="5.6" fill="#0F172A"/><circle cx="58.5" cy="36.5" r="2.6" fill="#F5A45D"/>',

    'vans' => '
        <rect x="8" y="39" width="64" height="3" rx="1.5" fill="currentColor" opacity=".12"/>
        <path d="M12 34V18.5c0-2.8 2.2-5 5-5h33.5c2 0 3.8 1.1 4.7 2.8L62 29h2c2.2 0 4 1.8 4 4v1a3 3 0 0 1-3 3H15a3 3 0 0 1-3-3z" fill="'.$body.'"/>
        <path d="M16 17.5h12v9H16v-9zm14.5 0H43v9H30.5v-9zm15 0h6.8l4.8 9H45.5v-9z" fill="'.$acc.'" opacity=".88"/>
        <circle cx="23.5" cy="37" r="5.5" fill="#0F172A"/><circle cx="23.5" cy="37" r="2.4" fill="#E2E8F0"/>
        <circle cx="55.5" cy="37" r="5.5" fill="#0F172A"/><circle cx="55.5" cy="37" r="2.4" fill="#E2E8F0"/>',

    'mini-buses' => '
        <rect x="6" y="40" width="68" height="3" rx="1.5" fill="currentColor" opacity=".12"/>
        <path d="M10 34V17c0-3 2.5-5.5 5.5-5.5h41c3 0 5.5 2.5 5.5 5.5l4.5 11.5V34a3 3 0 0 1-3 3H13a3 3 0 0 1-3-3z" fill="'.$body.'"/>
        <path d="M14 16h10v9H14v-9zm12.5 0h10v9h-10v-9zm12.5 0h10v9H39v-9zm12.5 0h7.8l3.5 9H51.5v-9z" fill="'.$acc.'" opacity=".88"/>
        <circle cx="22" cy="37.5" r="5.2" fill="#0F172A"/><circle cx="22" cy="37.5" r="2.2" fill="#E2E8F0"/>
        <circle cx="56" cy="37.5" r="5.2" fill="#0F172A"/><circle cx="56" cy="37.5" r="2.2" fill="#E2E8F0"/>',

    'passenger-buses' => '
        <rect x="4" y="40" width="72" height="3" rx="1.5" fill="currentColor" opacity=".12"/>
        <path d="M7 34V14.5c0-3 2.5-5.5 5.5-5.5h50.5c3 0 5.5 2.5 5.5 5.5l3 14.5V34a3 3 0 0 1-3 3H10a3 3 0 0 1-3-3z" fill="'.$body.'"/>
        <path d="M11 13h10v9H11v-9zm12 0h10v9H23v-9zm12 0h10v9H35v-9zm12 0h10v9H47v-9zm12 0h7.5l2 9H59v-9z" fill="'.$acc.'" opacity=".9"/>
        <rect x="11" y="26" width="56" height="3" rx="1.5" fill="'.$acc.'" opacity=".4"/>
        <circle cx="19" cy="37.5" r="5" fill="#0F172A"/><circle cx="19" cy="37.5" r="2" fill="#E2E8F0"/>
        <circle cx="58" cy="37.5" r="5" fill="#0F172A"/><circle cx="58" cy="37.5" r="2" fill="#E2E8F0"/>',

    '4x4-vehicles' => '
        <rect x="6" y="39" width="68" height="3" rx="1.5" fill="currentColor" opacity=".12"/>
        <rect x="8" y="22" width="4" height="10" rx="1.5" fill="#0F172A"/>
        <path d="M12 32V20c0-2.2 1.8-4 4-4h28c2.2 0 4.3 1.2 5.4 3.1L54 25h8.5c2.2 0 4 1.8 4 4v3a3 3 0 0 1-3 3H15a3 3 0 0 1-3-3z" fill="'.$body.'"/>
        <path d="M16 19.5h13v6H16v-6zm15.5 0H45l3.5 6H31.5v-6z" fill="'.$acc.'" opacity=".85"/>
        <circle cx="24" cy="36.5" r="6.8" fill="#0F172A"/><circle cx="24" cy="36.5" r="2.8" fill="#E2E8F0"/>
        <circle cx="54" cy="36.5" r="6.8" fill="#0F172A"/><circle cx="54" cy="36.5" r="2.8" fill="#E2E8F0"/>',

    'wedding-vehicles' => '
        <rect x="6" y="38" width="68" height="3" rx="1.5" fill="currentColor" opacity=".12"/>
        <path d="M10 34v-2c0-2.2 1.8-4 4-4h6l5-7c1.2-1.7 3.2-2.7 5.3-2.7h19.2c2.2 0 4.3 1.1 5.5 2.9L60 28h6c2.2 0 4 1.8 4 4v2a3 3 0 0 1-3 3H13a3 3 0 0 1-3-3z" fill="'.$body.'"/>
        <path d="M25.5 21.5h13v6.5H22.2l3.3-6.5zm15.5 0h10.2l4.6 6.5H41v-6.5z" fill="'.$acc.'" opacity=".9"/>
        <path d="M40 16c-1.8-2.6-5.2-2-5.2 1.2 0 2.5 5.2 5.3 5.2 5.3s5.2-2.8 5.2-5.3c0-3.2-3.4-3.8-5.2-1.2z" fill="#F43F5E"/>
        <circle cx="23" cy="36.5" r="5.5" fill="#0F172A"/><circle cx="23" cy="36.5" r="2.4" fill="#FBCFE8"/>
        <circle cx="57" cy="36.5" r="5.5" fill="#0F172A"/><circle cx="57" cy="36.5" r="2.4" fill="#FBCFE8"/>',

    'goods-transport' => '
        <rect x="5" y="40" width="70" height="3" rx="1.5" fill="currentColor" opacity=".12"/>
        <rect x="8" y="13" width="38" height="24" rx="3" fill="'.$body.'"/>
        <path d="M48 21h12.5c2 0 3.7 1.2 4.5 3l3.5 7.5V34a3 3 0 0 1-3 3H48V21z" fill="'.$acc.'"/>
        <path d="M51 24h9l2.6 5H51v-5z" fill="#102C43" opacity=".8"/>
        <circle cx="21" cy="37.5" r="5.5" fill="#0F172A"/><circle cx="21" cy="37.5" r="2.4" fill="#E2E8F0"/>
        <circle cx="58" cy="37.5" r="5.5" fill="#0F172A"/><circle cx="58" cy="37.5" r="2.4" fill="#E2E8F0"/>',

    'recovery-vehicles' => '
        <rect x="5" y="40" width="70" height="3" rx="1.5" fill="currentColor" opacity=".12"/>
        <path d="M9 32L34 21l2.5 5L11.5 37H9z" fill="'.$acc.'"/>
        <path d="M40 37V19.5c0-1.9 1.6-3.5 3.5-3.5h12c1.8 0 3.5 1 4.4 2.6L66 30v4a3 3 0 0 1-3 3H40z" fill="'.$body.'"/>
        <path d="M44 20h10.5l4.2 8H44v-8z" fill="#FEF2F2" opacity=".9"/>
        <rect x="46" y="13" width="7" height="3" rx="1.5" fill="#F59E0B"/>
        <circle cx="21" cy="37.5" r="5.5" fill="#0F172A"/><circle cx="21" cy="37.5" r="2.4" fill="#E2E8F0"/>
        <circle cx="56" cy="37.5" r="5.5" fill="#0F172A"/><circle cx="56" cy="37.5" r="2.4" fill="#E2E8F0"/>',
];

$markup = $svgs[$slug] ?? $svgs['sedans'];
?>
<span class="tl-cat-tile tl-cat-tone-<?= (int)$t['tone'] ?> tl-cat-size-<?= e($size) ?> <?= e($class) ?>" data-cat-icon="<?= e($slug) ?>" role="img" aria-label="<?= e($label) ?>">
    <svg viewBox="0 0 80 48" fill="none" xmlns="http://www.w3.org/2000/svg" class="tl-cat-svg">
        <?= $markup ?>
    </svg>
</span>
