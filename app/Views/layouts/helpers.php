<?php

// Small formatting helpers shared by the portal views (output still goes
// through View::escape at the call site).
require_once __DIR__ . '/guard.php';

if (!function_exists('ch_date')) {
    function ch_date(?string $date, bool $long = false): string
    {
        $ts = $date !== null ? strtotime($date) : false;
        if ($ts === false) {
            return (string) $date;
        }
        $months = $long
            ? ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']
            : ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        return date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
    }

    function ch_day(?string $date): string
    {
        $ts = $date !== null ? strtotime($date) : false;

        return $ts === false ? '' : ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'][(int) date('w', $ts)];
    }

    function ch_rupiah(int|float|string $amount): string
    {
        return 'Rp' . number_format((float) $amount, 0, ',', '.');
    }

    /** Stamp colour for a status word. */
    function ch_tone(string $status): string
    {
        return match ($status) {
            'Disetujui', 'Publish', 'Hadir', 'Terbit', 'Selesai' => 'is-success',
            'Menunggu', 'Diajukan', 'Draft', 'Berlangsung' => 'is-warning',
            'Ditolak', 'Dibatalkan', 'Tidak Hadir', 'Dicabut' => 'is-danger',
            default => 'is-neutral',
        };
    }

    function ch_points(int|float|string $points): string
    {
        $value = (float) $points;

        return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
    }
}

if (!function_exists('ch_poster_placeholder')) {
    /** Typographic stand-in for an event without a real poster. Returns escaped HTML. */
    function ch_poster_placeholder(array $event): string
    {
        $e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $ts = strtotime((string) ($event['tanggal'] ?? '')) ?: null;
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        return '<span class="ch-ph" aria-hidden="true">'
            . '<small>' . $e($event['nama_organisasi'] ?? 'CampusHub') . '</small>'
            . '<strong>' . $e($event['nama_kategori'] ?? 'Event') . '</strong>'
            . ($ts !== null ? '<em><b>' . date('j', $ts) . '</b>' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts) . '</em>' : '')
            . '</span>';
    }
}

if (!function_exists('ch_icon')) {
    /** Inline line icon (24px grid, stroke = currentColor). Names are fixed. */
    function ch_icon(string $name): string
    {
        $paths = [
            'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
            'building' => '<path d="M3 21h18M5 21V7l7-4 7 4v14M9 10h.01M15 10h.01M9 14h.01M15 14h.01M10 21v-4h4v4"/>',
            'calendar' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M16 3v4M8 3v4M3 10h18"/>',
            'ticket' => '<path d="M3 9a2 2 0 0 0 0 4v4a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-4a2 2 0 0 0 0-4V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2z"/><path d="M13 3v2M13 17v2M13 11v2"/>',
            'award' => '<circle cx="12" cy="9" r="6"/><path d="m8.2 13.8-1.2 8.2 5-3 5 3-1.2-8.2"/>',
            'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'scan' => '<path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2M7 12h10"/>',
            'flame' => '<path d="M12 22a7 7 0 0 0 7-7c0-5-4-6-5-11-2 3-3 4-3 7-1-1-2-2-2-4-2 2-4 5-4 8a7 7 0 0 0 7 7z"/>',
            'trophy' => '<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0zM17 5h3v2a3 3 0 0 1-3 3M7 5H4v2a3 3 0 0 0 3 3"/>',
            'check' => '<path d="M20 6 9 17l-5-5"/>',
            'clipboard' => '<rect x="5" y="4" width="14" height="18" rx="2"/><path d="M9 4V2h6v2M9 11h6M9 15h4"/>',
            'file' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/>',
            'pin' => '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
            'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
            'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
            'plus' => '<path d="M12 5v14M5 12h14"/>',
            'pen' => '<path d="M12 20h9M16.5 3.5a2.1 2.1 0 1 1 3 3L7 19l-4 1 1-4z"/>',
            'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
            'camera' => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>',
        ];

        return '<svg class="ch-i" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">' . ($paths[$name] ?? '') . '</svg>';
    }
}
