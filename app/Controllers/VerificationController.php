<?php

declare(strict_types=1);

namespace CampusHub\Controllers;

use CampusHub\Core\Controller;
use CampusHub\Core\Request;
use CampusHub\Core\Response;
use CampusHub\Core\View;
use CampusHub\Models\AccessCode;
use CampusHub\Models\CertificateModel;
use mysqli_sql_exception;
use RuntimeException;

/**
 * Public certificate verification (issue #10). No login required: an
 * employer or a campus office checks the code printed on the PDF.
 */
final class VerificationController extends Controller
{
    public function show(Request $request): Response
    {
        $input = $request->input('kode', '');
        $typed = is_string($input) ? trim($input) : '';
        $code = AccessCode::parseVerification($typed);

        $state = 'form';
        $certificate = null;
        if ($typed !== '' && $code === null) {
            $state = 'malformed';
        } elseif ($code !== null) {
            try {
                $certificate = (new CertificateModel())->verify($code);
            } catch (mysqli_sql_exception | RuntimeException $exception) {
                error_log('CampusHub certificate verification failed (' . get_class($exception) . ').');
                return $this->noStore(Response::text('Verifikasi sedang tidak tersedia. Coba lagi nanti.', 503));
            }
            $state = $certificate === null ? 'not_found' : 'found';
        }

        return $this->noStore(Response::html(View::render('verify/show', [
            'state' => $state,
            'code' => $code ?? $typed,
            'certificate' => $certificate,
        ]), $state === 'not_found' ? 404 : 200));
    }

    private function noStore(Response $response): Response
    {
        return new Response($response->body(), $response->status(), $response->headers() + [
            'Cache-Control' => 'no-store',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
