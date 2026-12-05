<?php
// Shared left panel for login and register: dusk campus silhouette.
require_once dirname(__DIR__, 2) . '/layouts/guard.php';
?>
<aside class="au-side" aria-hidden="true">
    <a class="au-brand" href="/" tabindex="-1">
        <img src="/public/assets/images/logo.png" alt="" width="34" height="34">
        <span>CampusHub</span>
    </a>
    <p class="au-side-line">Organisasi dan event Politeknik Negeri Bali, dari daftar sampai sertifikat.</p>
    <svg class="au-skyline" viewBox="0 0 800 360" preserveAspectRatio="xMidYMax slice">
        <circle cx="610" cy="210" r="46" fill="#f6c66b" opacity=".9"/>
        <path d="M0 300 Q200 270 400 285 T800 280 V360 H0Z" fill="#1d3a3f"/>
        <g fill="#0f1b2d">
            <path d="M70 300 V200 h24 v-24 h16 v-24 h16 v148z M140 300 V160 h16 v24 h16 v24 h24 v92z"/>
            <path d="M250 300 V215 H450 V300z M236 215 L350 160 L464 215z M300 168 L350 140 L400 168z"/>
            <path d="M520 300 V235 H700 V300z M506 235 L610 190 L714 235z"/>
            <path d="M372 300 v-34 h56 v34z M380 266 q20 -40 40 0z M392 238 a8 8 0 1 0 16 0 a8 8 0 1 0 -16 0"/>
        </g>
    </svg>
</aside>
