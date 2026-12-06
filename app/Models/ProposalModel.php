<?php

declare(strict_types=1);

namespace CampusHub\Models;

use mysqli;

/**
 * Event proposals: panitia propose an event (venue, date, level, funding,
 * rundown); admin approves (event goes live) or rejects with a note.
 * Also owns the SKKM rules that suggest points per category and level.
 */
final class ProposalModel
{
    public const OPEN_STATUSES = ['Diajukan', 'Publish', 'Berlangsung'];

    private mysqli $connection;

    public function __construct(?mysqli $connection = null)
    {
        if ($connection === null) {
            require_once dirname(__DIR__, 2) . '/config/database.php';
            $connection = (new \Database())->conn;
        }
        $this->connection = $connection;
    }

    /** @return array{categories: list<array>, venues: list<array>} */
    public function formOptions(): array
    {
        return [
            'categories' => $this->connection->query(
                'SELECT id_kategori, nama_kategori FROM kategori_event ORDER BY nama_kategori'
            )->fetch_all(MYSQLI_ASSOC),
            'venues' => $this->connection->query(
                'SELECT id_gedung, nama_gedung, kapasitas FROM gedung ORDER BY nama_gedung'
            )->fetch_all(MYSQLI_ASSOC),
        ];
    }

    public function forCommittee(int $committeeId): array
    {
        return PreparedQuery::execute(
            $this->connection,
            'SELECT e.id_event, e.judul, e.tanggal, e.jam, e.status, e.tingkat, e.butuh_dana, e.dana_diajukan,
                    e.catatan_admin, e.diajukan_pada, e.skkm_peserta, e.skkm_panitia,
                    k.nama_kategori, COALESCE(g.nama_gedung, e.lokasi) AS tempat
             FROM event e
             INNER JOIN kategori_event k ON k.id_kategori = e.id_kategori
             LEFT JOIN gedung g ON g.id_gedung = e.id_gedung
             WHERE e.id_panitia = ?
             ORDER BY FIELD(e.status, \'Ditolak\', \'Draft\', \'Diajukan\', \'Publish\', \'Berlangsung\', \'Selesai\', \'Dibatalkan\'),
                      e.tanggal DESC',
            [$committeeId]
        )->fetch_all(MYSQLI_ASSOC);
    }

    /** A proposal the panitia may still edit (Draft or Ditolak). */
    public function editable(int $committeeId, int $eventId): ?array
    {
        $row = PreparedQuery::execute(
            $this->connection,
            'SELECT * FROM event WHERE id_event = ? AND id_panitia = ? AND status IN (\'Draft\', \'Ditolak\')',
            [$eventId, $committeeId]
        )->fetch_assoc();

        return is_array($row) ? $row : null;
    }

    /** @return array{peserta: float, panitia: float} */
    public function suggestedPoints(int $categoryId, string $level): array
    {
        $row = PreparedQuery::execute(
            $this->connection,
            'SELECT poin_peserta, poin_panitia FROM aturan_skkm WHERE id_kategori = ? AND tingkat = ?',
            [$categoryId, $level]
        )->fetch_assoc();

        return ['peserta' => (float) ($row['poin_peserta'] ?? 0), 'panitia' => (float) ($row['poin_panitia'] ?? 0)];
    }

    /** Another live or pending event in the same venue on the same day. */
    public function venueConflict(int $venueId, string $date, int $excludeEventId = 0): ?array
    {
        $row = PreparedQuery::execute(
            $this->connection,
            'SELECT e.id_event, e.judul, o.nama_organisasi
             FROM event e INNER JOIN organisasi o ON o.id_organisasi = e.id_organisasi
             WHERE e.id_gedung = ? AND e.tanggal = ? AND e.id_event <> ?
               AND e.status IN (\'Diajukan\', \'Publish\', \'Berlangsung\')
             LIMIT 1',
            [$venueId, $date, $excludeEventId]
        )->fetch_assoc();

        return is_array($row) ? $row : null;
    }

    /**
     * Create or update a proposal and submit it for review.
     *
     * @param array<string, mixed> $data validated input
     */
    public function submit(int $committeeId, int $organizationId, array $data, ?string $poster, ?int $eventId = null): int
    {
        $points = $this->suggestedPoints((int) $data['id_kategori'], (string) $data['tingkat']);
        $now = date('Y-m-d H:i:s');
        $venueName = '';
        if ($data['id_gedung'] !== null) {
            $venue = PreparedQuery::execute($this->connection, 'SELECT nama_gedung FROM gedung WHERE id_gedung = ?', [(int) $data['id_gedung']])->fetch_assoc();
            $venueName = (string) ($venue['nama_gedung'] ?? '');
        }
        $location = $venueName !== '' ? $venueName : (string) $data['lokasi'];

        if ($eventId === null) {
            PreparedQuery::execute(
                $this->connection,
                'INSERT INTO event (id_organisasi, id_panitia, id_kategori, judul, deskripsi, poster, tanggal, jam, jam_selesai,
                                    lokasi, kuota, status, id_gedung, tingkat, skkm_peserta, skkm_panitia,
                                    butuh_dana, dana_diajukan, proposal, diajukan_pada)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'Diajukan\', ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $organizationId, $committeeId, (int) $data['id_kategori'], $data['judul'], $data['deskripsi'], $poster,
                    $data['tanggal'], $data['jam'], $data['jam_selesai'], $location, (int) $data['kuota'],
                    $data['id_gedung'], $data['tingkat'], $points['peserta'], $points['panitia'],
                    (int) $data['butuh_dana'], (int) $data['dana_diajukan'], $data['proposal'], $now,
                ]
            );

            return (int) $this->connection->insert_id;
        }

        PreparedQuery::execute(
            $this->connection,
            'UPDATE event SET id_kategori = ?, judul = ?, deskripsi = ?, poster = COALESCE(?, poster), tanggal = ?, jam = ?,
                    jam_selesai = ?, lokasi = ?, kuota = ?, status = \'Diajukan\', id_gedung = ?, tingkat = ?,
                    skkm_peserta = ?, skkm_panitia = ?, butuh_dana = ?, dana_diajukan = ?, proposal = ?,
                    diajukan_pada = ?, catatan_admin = NULL
             WHERE id_event = ? AND id_panitia = ? AND status IN (\'Draft\', \'Ditolak\')',
            [
                (int) $data['id_kategori'], $data['judul'], $data['deskripsi'], $poster, $data['tanggal'], $data['jam'],
                $data['jam_selesai'], $location, (int) $data['kuota'], $data['id_gedung'], $data['tingkat'],
                $points['peserta'], $points['panitia'], (int) $data['butuh_dana'], (int) $data['dana_diajukan'],
                $data['proposal'], $now, $eventId, $committeeId,
            ]
        );

        return $eventId;
    }

    /** Proposals for the admin board, newest submissions first. */
    public function adminBoard(): array
    {
        $rows = $this->connection->query(
            'SELECT e.id_event, e.judul, e.tanggal, e.jam, e.status, e.tingkat, e.butuh_dana, e.dana_diajukan,
                    e.diajukan_pada, e.catatan_admin, e.kuota, k.nama_kategori, o.nama_organisasi, u.nama AS nama_panitia,
                    COALESCE(g.nama_gedung, e.lokasi) AS tempat
             FROM event e
             INNER JOIN kategori_event k ON k.id_kategori = e.id_kategori
             INNER JOIN organisasi o ON o.id_organisasi = e.id_organisasi
             INNER JOIN users u ON u.id_user = e.id_panitia
             LEFT JOIN gedung g ON g.id_gedung = e.id_gedung
             WHERE e.diajukan_pada IS NOT NULL
             ORDER BY e.diajukan_pada DESC
             LIMIT 60'
        )->fetch_all(MYSQLI_ASSOC);

        $board = ['Diajukan' => [], 'Disetujui' => [], 'Ditolak' => []];
        foreach ($rows as $row) {
            $column = match ($row['status']) {
                'Diajukan' => 'Diajukan',
                'Ditolak' => 'Ditolak',
                default => 'Disetujui',
            };
            if (count($board[$column]) < 12) {
                $board[$column][] = $row;
            }
        }

        return $board;
    }

    public function adminDetail(int $eventId): ?array
    {
        $row = PreparedQuery::execute(
            $this->connection,
            'SELECT e.*, k.nama_kategori, o.nama_organisasi, u.nama AS nama_panitia, u.email AS email_panitia,
                    g.nama_gedung, g.kapasitas
             FROM event e
             INNER JOIN kategori_event k ON k.id_kategori = e.id_kategori
             INNER JOIN organisasi o ON o.id_organisasi = e.id_organisasi
             INNER JOIN users u ON u.id_user = e.id_panitia
             LEFT JOIN gedung g ON g.id_gedung = e.id_gedung
             WHERE e.id_event = ? AND e.diajukan_pada IS NOT NULL',
            [$eventId]
        )->fetch_assoc();
        if (!is_array($row)) {
            return null;
        }
        $row['conflict'] = $row['id_gedung'] !== null
            ? $this->venueConflict((int) $row['id_gedung'], (string) $row['tanggal'], (int) $row['id_event'])
            : null;

        return $row;
    }

    /** Approve (event is published) or reject (back to panitia with a note). */
    public function decide(int $eventId, bool $approve, string $note, float $pointsParticipant, float $pointsCommittee): string
    {
        $row = PreparedQuery::execute(
            $this->connection,
            'SELECT status, id_gedung, tanggal FROM event WHERE id_event = ?',
            [$eventId]
        )->fetch_assoc();
        if (!is_array($row) || $row['status'] !== 'Diajukan') {
            return 'not_pending';
        }
        if ($approve && $row['id_gedung'] !== null && $this->venueConflict((int) $row['id_gedung'], (string) $row['tanggal'], $eventId) !== null) {
            $conflict = $this->venueConflict((int) $row['id_gedung'], (string) $row['tanggal'], $eventId);
            if (in_array($this->statusOf((int) $conflict['id_event']), ['Publish', 'Berlangsung'], true)) {
                return 'venue_taken';
            }
        }

        PreparedQuery::execute(
            $this->connection,
            'UPDATE event SET status = ?, catatan_admin = ?, skkm_peserta = ?, skkm_panitia = ? WHERE id_event = ?',
            [$approve ? 'Publish' : 'Ditolak', $note !== '' ? $note : null, $pointsParticipant, $pointsCommittee, $eventId]
        );

        return $approve ? 'approved' : 'rejected';
    }

    private function statusOf(int $eventId): string
    {
        $row = PreparedQuery::execute($this->connection, 'SELECT status FROM event WHERE id_event = ?', [$eventId])->fetch_assoc();

        return (string) ($row['status'] ?? '');
    }

    /**
     * Venue usage for the next $days days: every venue with the events booked
     * in it (pending proposals included, so admin sees clashes coming).
     */
    public function venueSchedule(string $from, int $days = 14): array
    {
        $to = (new \DateTimeImmutable($from))->modify('+' . ($days - 1) . ' days')->format('Y-m-d');
        $venues = $this->connection->query('SELECT id_gedung, nama_gedung, kapasitas FROM gedung ORDER BY nama_gedung')->fetch_all(MYSQLI_ASSOC);
        $events = PreparedQuery::execute(
            $this->connection,
            'SELECT e.id_event, e.judul, e.tanggal, e.status, e.id_gedung, o.nama_organisasi
             FROM event e INNER JOIN organisasi o ON o.id_organisasi = e.id_organisasi
             WHERE e.id_gedung IS NOT NULL AND e.tanggal BETWEEN ? AND ?
               AND e.status IN (\'Diajukan\', \'Publish\', \'Berlangsung\')',
            [$from, $to]
        )->fetch_all(MYSQLI_ASSOC);
        $byVenue = [];
        foreach ($events as $event) {
            $byVenue[(int) $event['id_gedung']][(string) $event['tanggal']][] = $event;
        }

        return ['from' => $from, 'days' => $days, 'venues' => $venues, 'bookings' => $byVenue];
    }

    /** SKKM matrix: every category x level with its points (0 when unset). */
    public function rules(): array
    {
        $categories = $this->connection->query(
            'SELECT id_kategori, nama_kategori FROM kategori_event ORDER BY nama_kategori'
        )->fetch_all(MYSQLI_ASSOC);
        $set = [];
        foreach ($this->connection->query('SELECT id_kategori, tingkat, poin_peserta, poin_panitia FROM aturan_skkm')->fetch_all(MYSQLI_ASSOC) as $rule) {
            $set[$rule['id_kategori'] . '|' . $rule['tingkat']] = $rule;
        }

        return ['categories' => $categories, 'rules' => $set];
    }

    /** @param array<int, array<string, array{peserta: float, panitia: float}>> $matrix */
    public function saveRules(array $matrix): void
    {
        $this->connection->begin_transaction();
        try {
            foreach ($matrix as $categoryId => $levels) {
                foreach ($levels as $level => $points) {
                    PreparedQuery::execute(
                        $this->connection,
                        'INSERT INTO aturan_skkm (id_kategori, tingkat, poin_peserta, poin_panitia) VALUES (?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE poin_peserta = VALUES(poin_peserta), poin_panitia = VALUES(poin_panitia)',
                        [(int) $categoryId, (string) $level, (float) $points['peserta'], (float) $points['panitia']]
                    );
                }
            }
            $this->connection->commit();
        } catch (\Throwable $exception) {
            $this->connection->rollback();
            throw $exception;
        }
    }

    /** SKKM the panitia earns from events they ran (completed ones). */
    public function committeePoints(int $committeeId): array
    {
        return PreparedQuery::execute(
            $this->connection,
            'SELECT e.id_event, e.judul, e.tanggal, e.tingkat, e.skkm_panitia
             FROM event e WHERE e.id_panitia = ? AND e.status = \'Selesai\' AND e.skkm_panitia > 0
             ORDER BY e.tanggal DESC',
            [$committeeId]
        )->fetch_all(MYSQLI_ASSOC);
    }
}
