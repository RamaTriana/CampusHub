<?php

declare(strict_types=1);

namespace CampusHub\Models;

/**
 * Renders a one-page certificate as PDF 1.4 without external libraries.
 *
 * Uses the standard Helvetica fonts that every PDF reader provides, so no
 * font file is embedded. Text widths come from the Adobe font metrics,
 * which lets us centre lines and wrap long event titles.
 */
final class CertificatePdf
{
    private const WIDTH = 842.0;   // A4 landscape, points
    private const HEIGHT = 595.0;

    /** Adobe Helvetica widths for characters 32..126 (1/1000 em). */
    private const REGULAR = [
        278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
        1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
        333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556,
        556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
    ];

    /** Adobe Helvetica-Bold widths for characters 32..126 (1/1000 em). */
    private const BOLD = [
        278, 333, 474, 556, 556, 889, 722, 238, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 333, 333, 584, 584, 584, 611,
        975, 722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778,
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 333, 278, 333, 584, 556,
        333, 556, 611, 556, 611, 556, 333, 611, 611, 278, 278, 556, 278, 889, 611, 611,
        611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500, 389, 280, 389, 584,
    ];

    private const MONTHS = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    /**
     * @param array{nama: string, judul: string, organisasi: string, tanggal: string,
     *              skkm: string, kode: string, verify_url: string} $data
     */
    public static function render(array $data): string
    {
        $centre = self::WIDTH / 2;
        $ops = [];
        $image = self::jpegInfo($data['background'] ?? null);

        if ($image !== null) {
            // Organisation template: full-page artwork, our text on top.
            $ops[] = sprintf('q %.2F 0 0 %.2F 0 0 cm /Im1 Do Q', self::WIDTH, self::HEIGHT);
        } else {
            // Default CampusHub frame and accent bar.
            $ops[] = '0.11 0.20 0.45 RG 2.5 w 24 24 794 547 re S';
            $ops[] = '0.80 0.65 0.25 RG 1 w 34 34 774 527 re S';
            $ops[] = '0.11 0.20 0.45 rg 34 520 774 41 re f';
            $ops[] = self::text('CAMPUSHUB', $centre, 535, 14, true, [1, 1, 1], 'center');
        }

        $ops[] = self::text('SERTIFIKAT', $centre, 455, 40, true, [0.11, 0.20, 0.45], 'center');
        $ops[] = self::text('Diberikan kepada', $centre, 412, 14, false, [0.2, 0.2, 0.2], 'center');

        $name = self::fit($data['nama'], true, 30, 700);
        $ops[] = self::text($name['text'], $centre, 368, $name['size'], true, [0.05, 0.05, 0.05], 'center');
        $ops[] = '0.80 0.65 0.25 RG 1 w 221 356 m 621 356 l S';

        $ops[] = self::text('atas partisipasinya sebagai peserta', $centre, 326, 14, false, [0.2, 0.2, 0.2], 'center');

        $y = 294.0;
        foreach (array_slice(self::wrap($data['judul'], true, 18, 680), 0, 2) as $line) {
            $ops[] = self::text($line, $centre, $y, 18, true, [0.11, 0.20, 0.45], 'center');
            $y -= 23;
        }

        $held = 'yang diselenggarakan oleh ' . $data['organisasi'] . ' pada ' . self::date($data['tanggal']);
        $ops[] = self::text(self::fit($held, false, 13, 700, true)['text'], $centre, $y - 6, 13, false, [0.2, 0.2, 0.2], 'center');
        $ops[] = self::text('Poin SKKM: ' . $data['skkm'], $centre, $y - 30, 13, true, [0.2, 0.2, 0.2], 'center');

        $ops[] = self::text('Kode verifikasi: ' . $data['kode'], 60, 78, 11, true, [0.1, 0.1, 0.1], 'left');
        $ops[] = self::text('Cek keaslian: ' . $data['verify_url'], 60, 62, 9, false, [0.3, 0.3, 0.3], 'left');
        $ops[] = self::text('Diterbitkan secara digital oleh CampusHub', 782, 62, 9, false, [0.3, 0.3, 0.3], 'right');

        return self::document(implode("\n", $ops), 'Sertifikat - ' . $data['nama'], $image);
    }

    /** @return array{bytes: string, width: int, height: int, space: string}|null */
    private static function jpegInfo(?string $bytes): ?array
    {
        if ($bytes === null || $bytes === '') {
            return null;
        }
        $info = @getimagesizefromstring($bytes);
        if (!is_array($info) || ($info[2] ?? null) !== IMAGETYPE_JPEG) {
            return null;
        }
        $space = match ((int) ($info['channels'] ?? 3)) {
            1 => '/DeviceGray',
            4 => '/DeviceCMYK',
            default => '/DeviceRGB',
        };

        return ['bytes' => $bytes, 'width' => (int) $info[0], 'height' => (int) $info[1], 'space' => $space];
    }

    /** Width of $text in points. */
    public static function width(string $text, bool $bold, float $size): float
    {
        $table = $bold ? self::BOLD : self::REGULAR;
        $units = 0;
        foreach (str_split(self::encode($text)) as $char) {
            $code = ord($char);
            $units += ($code >= 32 && $code <= 126) ? $table[$code - 32] : 556;
        }

        return $units * $size / 1000;
    }

    /** @return list<string> lines no wider than $maxWidth */
    public static function wrap(string $text, bool $bold, float $size, float $maxWidth): array
    {
        $lines = [];
        $current = '';
        foreach (preg_split('/\s+/', trim($text)) ?: [] as $word) {
            $candidate = $current === '' ? $word : $current . ' ' . $word;
            if ($current !== '' && self::width($candidate, $bold, $size) > $maxWidth) {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $candidate;
            }
        }
        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines;
    }

    /**
     * Shrink the font (down to 60%) until $text fits; if it still does not
     * fit and $truncate is set, cut it with an ellipsis.
     *
     * @return array{text: string, size: float}
     */
    public static function fit(string $text, bool $bold, float $size, float $maxWidth, bool $truncate = true): array
    {
        $current = $size;
        while (self::width($text, $bold, $current) > $maxWidth && $current > $size * 0.6) {
            $current -= 1;
        }
        while ($truncate && self::width($text, $bold, $current) > $maxWidth && mb_strlen($text) > 4) {
            $text = rtrim(mb_substr($text, 0, -2)) . '…';
        }

        return ['text' => $text, 'size' => $current];
    }

    public static function date(string $isoDate): string
    {
        $parts = explode('-', substr($isoDate, 0, 10));
        if (count($parts) !== 3 || !checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])) {
            return $isoDate;
        }

        return (int) $parts[2] . ' ' . self::MONTHS[(int) $parts[1] - 1] . ' ' . $parts[0];
    }

    /** UTF-8 to Windows-1252 (WinAnsiEncoding); characters without an equivalent are transliterated. */
    private static function encode(string $text): string
    {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);

        return is_string($converted) ? $converted : (string) preg_replace('/[^\x20-\x7E]/', '?', $text);
    }

    /** @param array{0: float|int, 1: float|int, 2: float|int} $rgb */
    private static function text(string $text, float $x, float $y, float $size, bool $bold, array $rgb, string $align): string
    {
        $width = self::width($text, $bold, $size);
        $left = match ($align) {
            'center' => $x - $width / 2,
            'right' => $x - $width,
            default => $x,
        };
        $escaped = strtr(self::encode($text), ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']);

        return sprintf(
            "BT %.3F %.3F %.3F rg /%s %.2F Tf %.2F %.2F Td (%s) Tj ET",
            $rgb[0], $rgb[1], $rgb[2],
            $bold ? 'F2' : 'F1',
            $size,
            $left,
            $y,
            $escaped
        );
    }

    private static function document(string $content, string $title, ?array $image = null): string
    {
        $titleLiteral = strtr(self::encode($title), ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %d %d] /Resources << /Font << /F1 4 0 R /F2 5 0 R >>%s >> /Contents 6 0 R >>',
                (int) self::WIDTH,
                (int) self::HEIGHT,
                $image !== null ? ' /XObject << /Im1 8 0 R >>' : ''
            ),
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "\nendstream",
            '<< /Title (' . $titleLiteral . ') /Producer (CampusHub) >>',
        ];
        if ($image !== null) {
            $objects[] = sprintf(
                "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace %s /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n%s\nendstream",
                $image['width'],
                $image['height'],
                $image['space'],
                strlen($image['bytes']),
                $image['bytes']
            );
        }

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $index => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1) . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R /Info 7 0 R >>\n";
        $pdf .= "startxref\n" . $xref . "\n%%EOF\n";

        return $pdf;
    }
}
