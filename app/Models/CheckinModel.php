<?php

declare(strict_types=1);

namespace CampusHub\Models;

use mysqli;

/**
 * Self check-in (issue #9).
 *
 * Times are computed in PHP (Asia/Makassar, see config.php) and passed as
 * parameters, never with MySQL NOW(), so the result does not depend on the
 * database server's time zone (MySQL in Docker runs in UTC).
 */
final class CheckinModel
{
    public const SESSION_MINUTES = 15;

    private mysqli $connection;

    public function __construct()
    {
        require_once dirname(__DIR__, 2) . '/config/database.php';
        $database = new \Database();
        $this->connection = $database->conn;
    }

    /**
     * Open a new session for one of the committee member's published events.
     * Any session still open for that event is closed first.
     *
     * @return array{status: string, kode?: string, berlaku_sampai?: string, judul?: string}
     */
    public function openSession(int $committeeId, int $eventId): array
    {
        $now = date('Y-m-d H:i:s');
        $this->connection->begin_transaction();
        try {
            $event = PreparedQuery::execute(
                $this->connection,
                'SELECT id_event, judul, status FROM event WHERE id_event = ? AND id_panitia = ? FOR UPDATE',
                [$eventId, $committeeId]
            )->fetch_assoc();
            if (!is_array($event)) {
                $this->connection->rollback();
                return ['status' => 'not_found'];
            }
            if (!in_array($event['status'], ['Publish', 'Berlangsung'], true)) {
                $this->connection->rollback();
                return ['status' => 'not_published'];
            }

            PreparedQuery::execute(
                $this->connection,
                'UPDATE sesi_checkin SET ditutup_pada = ? WHERE id_event = ? AND ditutup_pada IS NULL',
                [$now, $eventId]
            );

            $code = null;
            for ($attempt = 0; $attempt < 10; $attempt++) {
                $candidate = AccessCode::generate(AccessCode::CHECKIN_LENGTH);
                $taken = PreparedQuery::execute(
                    $this->connection,
                    'SELECT 1 FROM sesi_checkin WHERE kode = ? AND ditutup_pada IS NULL AND berlaku_sampai > ? LIMIT 1',
                    [$candidate, $now]
                )->fetch_assoc();
                if (!is_array($taken)) {
                    $code = $candidate;
                    break;
                }
            }
            if ($code === null) {
                throw new \RuntimeException('Could not find a free check-in code.');
            }

            $expiresAt = date('Y-m-d H:i:s', time() + self::SESSION_MINUTES * 60);
            PreparedQuery::execute(
                $this->connection,
                'INSERT INTO sesi_checkin (id_event, kode, dibuat_oleh, berlaku_sampai) VALUES (?, ?, ?, ?)',
                [$eventId, $code, $committeeId, $expiresAt]
            );
            $this->connection->commit();

            return [
                'status' => 'opened',
                'kode' => $code,
                'berlaku_sampai' => $expiresAt,
                'judul' => (string) $event['judul'],
            ];
        } catch (\Throwable $exception) {
            $this->connection->rollback();
            throw $exception;
        }
    }

    public function closeSession(int $committeeId, int $eventId): bool
    {
        $open = PreparedQuery::execute(
            $this->connection,
            'SELECT 1 FROM sesi_checkin s
             INNER JOIN event e ON e.id_event = s.id_event
             WHERE s.id_event = ? AND e.id_panitia = ? AND s.ditutup_pada IS NULL
             LIMIT 1',
            [$eventId, $committeeId]
        )->fetch_assoc();
        if (!is_array($open)) {
            return false;
        }

        PreparedQuery::execute(
            $this->connection,
            'UPDATE sesi_checkin s
             INNER JOIN event e ON e.id_event = s.id_event
             SET s.ditutup_pada = ?
             WHERE s.id_event = ? AND e.id_panitia = ? AND s.ditutup_pada IS NULL',
            [date('Y-m-d H:i:s'), $eventId, $committeeId]
        );

        return true;
    }

    /** @return list<array{id_event: int, judul: string, kode: string, berlaku_sampai: string}> */
    public function activeSessions(int $committeeId): array
    {
        $result = PreparedQuery::execute(
            $this->connection,
            'SELECT s.id_event, e.judul, s.kode, s.berlaku_sampai
             FROM sesi_checkin s
             INNER JOIN event e ON e.id_event = s.id_event
             WHERE e.id_panitia = ? AND s.ditutup_pada IS NULL AND s.berlaku_sampai > ?
             ORDER BY s.berlaku_sampai ASC',
            [$committeeId, date('Y-m-d H:i:s')]
        );

        $sessions = [];
        while (is_array($row = $result->fetch_assoc())) {
            $row['id_event'] = (int) $row['id_event'];
            $sessions[] = $row;
        }

        return $sessions;
    }

    /**
     * @return array{status: string, judul?: string}
     *   status: checked_in | already_present | not_registered | invalid_code
     */
    public function checkIn(int $studentId, string $code): array
    {
        if (!AccessCode::isWellFormed($code, AccessCode::CHECKIN_LENGTH)) {
            return ['status' => 'invalid_code'];
        }

        $now = date('Y-m-d H:i:s');
        $this->connection->begin_transaction();
        try {
            $session = PreparedQuery::execute(
                $this->connection,
                'SELECT s.id_event, e.judul
                 FROM sesi_checkin s
                 INNER JOIN event e ON e.id_event = s.id_event
                 WHERE s.kode = ? AND s.ditutup_pada IS NULL AND s.berlaku_sampai > ?
                 LIMIT 1',
                [$code, $now]
            )->fetch_assoc();
            if (!is_array($session)) {
                $this->connection->rollback();
                return ['status' => 'invalid_code'];
            }

            $registration = PreparedQuery::execute(
                $this->connection,
                'SELECT id_pendaftaran FROM pendaftaran
                 WHERE id_event = ? AND id_user = ? AND status = ?
                 FOR UPDATE',
                [(int) $session['id_event'], $studentId, STATUS_APPROVED]
            )->fetch_assoc();
            if (!is_array($registration)) {
                $this->connection->rollback();
                return ['status' => 'not_registered', 'judul' => (string) $session['judul']];
            }

            $registrationId = (int) $registration['id_pendaftaran'];
            $current = PreparedQuery::execute(
                $this->connection,
                'SELECT status_hadir FROM kehadiran WHERE id_pendaftaran = ? FOR UPDATE',
                [$registrationId]
            )->fetch_assoc();
            if (is_array($current) && $current['status_hadir'] === ATTENDANCE_PRESENT) {
                $this->connection->rollback();
                return ['status' => 'already_present', 'judul' => (string) $session['judul']];
            }

            PreparedQuery::execute(
                $this->connection,
                'INSERT INTO kehadiran (id_pendaftaran, status_hadir, waktu_checkin)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE status_hadir = VALUES(status_hadir), waktu_checkin = VALUES(waktu_checkin)',
                [$registrationId, ATTENDANCE_PRESENT, $now]
            );
            $this->connection->commit();

            return ['status' => 'checked_in', 'judul' => (string) $session['judul']];
        } catch (\Throwable $exception) {
            $this->connection->rollback();
            throw $exception;
        }
    }
}
