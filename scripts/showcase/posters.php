<?php

declare(strict_types=1);

/**
 * Real event posters for the showcase. Put the poster files you are allowed to
 * use (for example from your own organisation's account) in
 * scripts/showcase/posters/ named after the slug below, e.g. seminar-siber.jpg.
 * Events without a file get no poster; the app then shows a plain stand-in.
 */
const SHOWCASE_POSTERS = [
    'seminar-ai' => 'Seminar AI untuk Pariwisata Bali',
    'pelatihan-git' => 'Pelatihan Git dan GitHub untuk Tim',
    'latihan-pingpong' => 'Kelas Teknik Dasar Tenis Meja',
    'uiux-bootcamp' => 'UI/UX Bootcamp: Figma untuk Pemula',
    'webinar-karier' => 'Webinar Karier: Kerja di Jerman Lulusan Vokasi',
    'seminar-siber' => 'Seminar Nasional Keamanan Siber 2026',
    'workshop-flutter' => 'Workshop Flutter: Dari Nol ke Play Store',
    'pingpong-cup' => 'Turnamen Tenis Meja Antar Jurusan',
    'hackathon' => 'PNB Hackathon 2026: Smart Tourism Bali',
    'bakti-sosial' => 'Bakti Sosial Desa Kampial',
    'makrab' => 'Malam Keakraban HMJ TI 2026',
    'lomba-desain' => 'Lomba Desain Poster Pariwisata',
];

/** Path of the real poster for a slug, or null when none was provided. */
function showcase_poster_source(string $slug): ?string
{
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $path = __DIR__ . '/posters/' . $slug . '.' . $ext;
        if (is_file($path)) {
            $info = @getimagesize($path);
            $allowed = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
            if ($info === false || !in_array($info[2], $allowed, true) || filesize($path) > 5 * 1024 * 1024) {
                fwrite(STDERR, "Lewati $slug.$ext: bukan gambar JPG/PNG/WEBP atau lebih dari 5 MB.\n");
                return null;
            }
            return $path;
        }
    }

    return null;
}

/** Copy a poster into assets/uploads/poster with a random name; returns the stored file name. */
function showcase_poster_install(string $source, string $root): string
{
    $ext = strtolower(pathinfo($source, PATHINFO_EXTENSION)) === 'jpeg' ? 'jpg' : strtolower(pathinfo($source, PATHINFO_EXTENSION));
    $dir = $root . '/assets/uploads/poster';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $name = 'showcase-' . bin2hex(random_bytes(6)) . '.' . $ext;
    copy($source, $dir . '/' . $name);

    return $name;
}
