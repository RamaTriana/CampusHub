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
