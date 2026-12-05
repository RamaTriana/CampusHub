<?php

declare(strict_types=1);

namespace CampusHub\Controllers;

use CampusHub\Core\Controller;
use CampusHub\Core\Request;
use CampusHub\Core\Response;
use CampusHub\Http\Middleware\GuestMiddleware;
use CampusHub\Models\EventModel;
use mysqli_sql_exception;
use RuntimeException;

final class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        $events = [];
        $eventsAvailable = true;

        try {
            $events = array_map(static function (array $event): array {
                $file = basename((string) ($event['poster'] ?? ''));
                $event['poster_url'] = $file !== ''
                    && preg_match('/\A[a-zA-Z0-9._-]+\.(?:jpg|jpeg|png)\z/i', $file) === 1
                    && is_file(dirname(__DIR__, 2) . '/assets/uploads/poster/' . $file)
                    ? '/assets/uploads/poster/' . rawurlencode($file)
                    : null;

                return $event;
            }, (new EventModel())->upcomingPublic(date('Y-m-d'), 8));
        } catch (mysqli_sql_exception | RuntimeException $exception) {
            // The landing page must still load while the database is down.
            error_log('CampusHub landing events unavailable (' . get_class($exception) . ').');
            $eventsAvailable = false;
        }

        $signedIn = !empty($request->session('is_login'));

        return $this->view('home/index', [
            'events' => $events,
            'eventsAvailable' => $eventsAvailable,
            'signedIn' => $signedIn,
            'dashboardUrl' => $signedIn ? GuestMiddleware::destinationForRole($request->session('role')) : '/login',
        ]);
    }
}
