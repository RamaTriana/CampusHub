<?php

declare(strict_types=1);

namespace CampusHub\Models;

use mysqli;

/**
 * Keeps the stored event status in step with the calendar:
 * a published event becomes "Berlangsung" on its day and "Selesai" after it.
 * Cheap (two indexed UPDATEs), so dashboards call it on every load.
 */
final class EventStatus
{
    public static function sync(mysqli $connection, ?string $today = null): void
    {
        $today ??= date('Y-m-d');
        PreparedQuery::execute(
            $connection,
            'UPDATE event SET status = \'Berlangsung\' WHERE status = \'Publish\' AND tanggal = ?',
            [$today]
        );
        PreparedQuery::execute(
            $connection,
            'UPDATE event SET status = \'Selesai\' WHERE status IN (\'Publish\', \'Berlangsung\') AND tanggal < ?',
            [$today]
        );
    }
}
