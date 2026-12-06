<?php

declare(strict_types=1);

namespace CampusHub\Models;

use mysqli;
use mysqli_sql_exception;

/**
 * Generated, verifiable certificates (issue #10).
 */
final class CertificateModel
{
    private mysqli $connection;

    public function __construct()
    {
        require_once dirname(__DIR__, 2) . '/config/database.php';
        $database = new \Database();
        $this->connection = $database->conn;
    }

    /**
     * Issue a generated PDF certificate to every present participant of one
     * of the committee member's events who does not have a certificate yet.
     *
     * @return array{status: string, issued?: int, judul?: string}
     *   status: done | not_found
     */
    public function generateForEvent(int $committeeId, int $eventId, string $skkmPoints, string $verifyBaseUrl): array
    {
        $event = PreparedQuery::execute(
            $this->connection,
            'SELECT e.judul, e.skkm_peserta, o.template_sertifikat FROM event e
             LEFT JOIN organisasi o ON o.id_organisasi = e.id_organisasi
             WHERE e.id_event = ? AND e.id_panitia = ?',
            [$eventId, $committeeId]
        )->fetch_assoc();
        if (!is_array($event)) {
            return ['status' => 'not_found'];
        }

        $participants = PreparedQuery::execute(
            $this->connection,
            'SELECT k.id_kehadiran, u.nama, e.judul, e.tanggal,
                    COALESCE(o.nama_organisasi, \'CampusHub\') AS organisasi
             FROM pendaftaran p
             INNER JOIN event e ON e.id_event = p.id_event
             INNER JOIN users u ON u.id_user = p.id_user
             INNER JOIN kehadiran k ON k.id_pendaftaran = p.id_pendaftaran
             LEFT JOIN organisasi o ON o.id_organisasi = e.id_organisasi
             LEFT JOIN sertifikat s ON s.id_kehadiran = k.id_kehadiran
             WHERE e.id_event = ? AND e.id_panitia = ?
               AND p.status = ? AND k.status_hadir = ?
               AND s.id_sertifikat IS NULL
             ORDER BY u.nama ASC',
            [$eventId, $committeeId, STATUS_APPROVED, ATTENDANCE_PRESENT]
        )->fetch_all(MYSQLI_ASSOC);

        $files = new CommitteeCertificateFile();
        // Each organisation may provide its own certificate artwork (JPEG).
        $background = null;
        $template = basename((string) ($event['template_sertifikat'] ?? ''));
        $templatePath = dirname(__DIR__, 2) . '/assets/uploads/sertifikat/' . $template;
        if ($template !== '' && preg_match('/\Atemplate-[a-z0-9-]+\.jpg\z/', $template) === 1 && is_file($templatePath)) {
            $background = (string) file_get_contents($templatePath);
        }
        // Empty = use the points approved for this event (SKKM rules).
        if ($skkmPoints === '') {
            $skkmPoints = (string) ($event['skkm_peserta'] ?? '0');
        }
        $points = rtrim(rtrim(number_format((float) $skkmPoints, 2, ',', '.'), '0'), ',');
        $issued = 0;

        foreach ($participants as $participant) {
            for ($attempt = 0; $attempt < 3; $attempt++) {
                $code = AccessCode::verificationCode();
                $filename = $files->storeGenerated(CertificatePdf::render([
                    'nama' => (string) $participant['nama'],
                    'judul' => (string) $participant['judul'],
                    'organisasi' => (string) $participant['organisasi'],
                    'tanggal' => (string) $participant['tanggal'],
                    'skkm' => $points,
                    'kode' => $code,
                    'verify_url' => rtrim($verifyBaseUrl, '/') . '/verify?kode=' . $code,
                    'background' => $background,
                ]));

                try {
                    PreparedQuery::execute(
                        $this->connection,
                        'INSERT INTO sertifikat (id_kehadiran, file_sertifikat, skkm_points, kode_verifikasi, status)
                         VALUES (?, ?, ?, ?, \'Terbit\')',
                        [(int) $participant['id_kehadiran'], $filename, $skkmPoints, $code]
                    );
                    $issued++;
                    break;
                } catch (mysqli_sql_exception $exception) {
                    $files->removeStored($filename);
                    if ($exception->getCode() !== 1062) {
                        throw $exception;
                    }
                    if (str_contains($exception->getMessage(), 'kode_verifikasi')) {
                        continue; // verification code collided: try a new one
                    }
                    break; // already issued by a parallel request: skip this participant
                }
            }
        }

        return ['status' => 'done', 'issued' => $issued, 'judul' => (string) $event['judul']];
    }

    /**
     * Public lookup by verification code. Returns only what a verifier needs:
     * no NIM, e-mail or account details.
     *
     * @return array{status: string, nama: string, judul: string, tanggal: string,
     *               organisasi: string, skkm_points: string, tanggal_terbit: string}|null
     */
    public function verify(string $code): ?array
    {
        $row = PreparedQuery::execute(
            $this->connection,
            'SELECT s.status, s.skkm_points, s.tanggal_upload AS tanggal_terbit,
                    u.nama, e.judul, e.tanggal,
                    COALESCE(o.nama_organisasi, \'CampusHub\') AS organisasi
             FROM sertifikat s
             INNER JOIN kehadiran k ON k.id_kehadiran = s.id_kehadiran
             INNER JOIN pendaftaran p ON p.id_pendaftaran = k.id_pendaftaran
             INNER JOIN users u ON u.id_user = p.id_user
             INNER JOIN event e ON e.id_event = p.id_event
             LEFT JOIN organisasi o ON o.id_organisasi = e.id_organisasi
             WHERE s.kode_verifikasi = ?
             LIMIT 1',
            [$code]
        )->fetch_assoc();

        return is_array($row) ? $row : null;
    }
}
