<?php
defined('BASEPATH') or exit('No direct script access allowed');
// Faint destination landmark drawn behind dark cards. Cut-outs use the card colour.
$landmarks = [
    'United Kingdom' => ['big-ben', '0 0 120 300', '
        <path d="M60 0 54 34h12z"/><rect x="51" y="34" width="18" height="16"/>
        <path d="M44 50h32l6 46H38z"/><rect x="40" y="96" width="40" height="34"/>
        <rect x="35" y="130" width="50" height="58"/><rect x="38" y="188" width="44" height="112"/>
        <rect x="36" y="44" width="6" height="22"/><rect x="78" y="44" width="6" height="22"/>
        <g class="sender-landmark-cut"><circle cx="60" cy="159" r="18"/>
        <rect x="47" y="102" width="6" height="22" rx="3"/><rect x="57" y="102" width="6" height="22" rx="3"/><rect x="67" y="102" width="6" height="22" rx="3"/>
        <rect x="46" y="200" width="4" height="90"/><rect x="58" y="200" width="4" height="90"/><rect x="70" y="200" width="4" height="90"/></g>
        <path class="sender-landmark-hand" d="M60 159V146M60 159l9 5" fill="none" stroke-width="2.5" stroke-linecap="round"/>'],
    'Canada' => ['cn-tower', '0 0 120 300', '
        <rect x="58.5" y="0" width="3" height="64"/><path d="M55 64h10l1 22H54z"/>
        <ellipse cx="60" cy="90" rx="9" ry="5"/><path d="M56 94h8l2 22h-12z"/>
        <path d="M34 122c0-8 52-8 52 0v8c0 8-52 8-52 0z"/><path d="M40 138h40l-6 10H46z"/>
        <path d="M53 148h14l10 152H43z"/><path d="M30 300l20-110 5 0-12 110zM90 300 70 190h-5l12 110z"/>
        <g class="sender-landmark-cut"><rect x="38" y="124" width="44" height="4" rx="2"/></g>'],
    'Nigeria' => ['zuma-rock', '0 0 240 300', '
        <path d="M0 300C8 230 30 150 78 122c32-19 74-22 104 2 34 27 50 96 58 176z"/>
        <g class="sender-landmark-cut"><path d="M92 136c-8 40-10 100-6 164h5c-3-62-1-120 6-162zM128 128c4 50 6 110 2 172h5c4-62 3-122-2-171zM160 142c10 44 14 100 12 158h5c2-58-2-114-12-158z"/></g>'],
];
if (!isset($landmarks[$country ?? ''])) {
    return;
}
[$name, $box, $shapes] = $landmarks[$country];
?>
<svg class="sender-landmark sender-landmark-<?= $name ?>" <?= !empty($key) ? 'data-landmark="' . html_escape($country) . '"' : '' ?> viewBox="<?= $box ?>" aria-hidden="true" focusable="false"><?= $shapes ?></svg>
