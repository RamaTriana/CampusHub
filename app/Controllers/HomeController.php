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
            $events = (new EventModel())->upcomingPublic(date('Y-m-d'), 6);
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
