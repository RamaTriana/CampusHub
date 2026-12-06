<?php

declare(strict_types=1);

namespace CampusHub\Controllers;

use CampusHub\Core\Controller;
use CampusHub\Core\Flash;
use CampusHub\Core\Request;
use CampusHub\Core\Response;
use CampusHub\Models\EventPoster;
use CampusHub\Models\ProposalModel;
use mysqli_sql_exception;
use RuntimeException;

/**
 * Event proposals.
 * Panitia: list, write, edit (Draft/Ditolak) and submit proposals.
 * Admin: review board, detail, approve/reject, SKKM rules.
 */
final class ProposalController extends Controller
{
    // ---- Panitia --------------------------------------------------------------

    public function index(Request $request): Response
    {
        $committeeId = $this->userId($request);
        try {
            $model = new ProposalModel();
            $proposals = $model->forCommittee((int) $committeeId);
            $points = $model->committeePoints((int) $committeeId);
        } catch (mysqli_sql_exception | RuntimeException $exception) {
            return $this->unavailable($exception);
        }

        return $this->view('committee/proposals', $this->committeeLayout($request) + [
            'proposals' => $proposals,
            'points' => $points,
            'flash' => Flash::pull(),
        ]);
    }

    public function form(Request $request): Response
    {
        $committeeId = (int) $this->userId($request);
        $eventId = $this->positiveId($request->input('id'));
        try {
            $model = new ProposalModel();
            $options = $model->formOptions();
            $proposal = $eventId !== null ? $model->editable($committeeId, $eventId) : null;
        } catch (mysqli_sql_exception | RuntimeException $exception) {
            return $this->unavailable($exception);
        }
        if ($eventId !== null && $proposal === null) {
            Flash::set('Warning', 'Proposal ini sudah diproses admin dan tidak bisa diubah lagi.');
            return Response::redirect('/committee/proposals');
        }

        return $this->view('committee/proposal-form', $this->committeeLayout($request) + $options + [
            'proposal' => $proposal,
            'old' => $_SESSION['_proposal_old'] ?? [],
            'flash' => Flash::pull(),
            'hasOrganization' => $this->organizationId($request) !== null,
        ]);
    }

    public function save(Request $request): Response
    {
        $committeeId = (int) $this->userId($request);
        $organizationId = $this->organizationId($request);
        $eventId = $this->positiveId($request->post('id_event'));
        $back = '/committee/proposals/form' . ($eventId !== null ? '?id=' . $eventId : '');

        if ($organizationId === null) {
            Flash::set('Danger', 'Akun panitia belum terhubung ke organisasi. Minta admin menghubungkannya dulu.');
            return Response::redirect($back);
        }

        try {
            $model = new ProposalModel();
            $options = $model->formOptions();
            if ($eventId !== null && $model->editable($committeeId, $eventId) === null) {
                Flash::set('Warning', 'Proposal ini sudah diproses admin dan tidak bisa diubah lagi.');
                return Response::redirect('/committee/proposals');
            }
        } catch (mysqli_sql_exception | RuntimeException $exception) {
            return $this->unavailable($exception);
        }

        [$data, $errors] = $this->validate($request, $options);
        $_SESSION['_proposal_old'] = $data;

        if ($errors === [] && $data['id_gedung'] !== null) {
            $conflict = $model->venueConflict((int) $data['id_gedung'], (string) $data['tanggal'], (int) $eventId);
            if ($conflict !== null) {
                $errors[] = 'Gedung sudah dipakai "' . $conflict['judul'] . '" (' . $conflict['nama_organisasi'] . ') pada tanggal itu. Pilih tanggal atau gedung lain.';
            }
        }

        $upload = (new EventPoster())->validate($request->file('poster'));
        if ($upload['error'] !== null) {
            $errors[] = $upload['error'];
        }

        if ($errors !== []) {
            Flash::set('Danger', implode("\n", $errors));
            return Response::redirect($back);
        }

        $poster = null;
        if ($upload['temporary_path'] !== null) {
            try {
                $poster = (new EventPoster())->store($upload['temporary_path'], $upload['extension']);
            } catch (RuntimeException) {
                Flash::set('Danger', 'Poster gagal disimpan. Coba lagi.');
                return Response::redirect($back);
            }
        }

        try {
            $model->submit($committeeId, $organizationId, $data, $poster, $eventId);
        } catch (mysqli_sql_exception | RuntimeException $exception) {
            return $this->unavailable($exception);
        }
        unset($_SESSION['_proposal_old']);
        Flash::set('Success', 'Proposal "' . $data['judul'] . '" terkirim. Admin akan meninjau gedung, tanggal, dan pendanaannya.');

        return Response::redirect('/committee/proposals');
    }

    // ---- Admin ----------------------------------------------------------------

    public function board(Request $request): Response
    {
        try {
            $model = new ProposalModel();
            $board = $model->adminBoard();
            $schedule = $model->venueSchedule(date('Y-m-d'), 14);
        } catch (mysqli_sql_exception | RuntimeException $exception) {
            return $this->unavailable($exception);
        }

        return $this->view('admin/proposals/board', $this->adminLayout($request) + [
            'board' => $board,
            'schedule' => $schedule,
            'flash' => Flash::pull(),
        ]);
    }

    public function detail(Request $request): Response
    {
        $eventId = $this->positiveId($request->input('id'));
        if ($eventId === null) {
            return Response::redirect('/admin/proposals');
        }
        try {
            $proposal = (new ProposalModel())->adminDetail($eventId);
        } catch (mysqli_sql_exception | RuntimeException $exception) {
            return $this->unavailable($exception);
        }
        if ($proposal === null) {
            return Response::text('Proposal tidak ditemukan.', 404);
        }

        return $this->view('admin/proposals/detail', $this->adminLayout($request) + [
            'proposal' => $proposal,
            'flash' => Flash::pull(),
        ]);
    }

    public function decide(Request $request): Response
    {
        $eventId = $this->positiveId($request->post('id_event'));
        $decision = (string) $request->post('keputusan', '');
        $note = trim((string) $request->post('catatan_admin', ''));
        $back = '/admin/proposals/detail?id=' . (int) $eventId;

        if ($eventId === null || !in_array($decision, ['setujui', 'tolak'], true)) {
            Flash::set('Danger', 'Keputusan tidak valid.');
            return Response::redirect('/admin/proposals');
        }
        if ($decision === 'tolak' && mb_strlen($note) < 10) {
            Flash::set('Danger', 'Tulis alasan penolakan (minimal 10 karakter) supaya panitia tahu apa yang harus diperbaiki.');
            return Response::redirect($back);
        }
        if (mb_strlen($note) > 500) {
            Flash::set('Danger', 'Catatan maksimal 500 karakter.');
            return Response::redirect($back);
        }
        $participantPoints = $this->points($request->post('skkm_peserta'));
        $committeePoints = $this->points($request->post('skkm_panitia'));
        if ($participantPoints === null || $committeePoints === null) {
            Flash::set('Danger', 'Poin SKKM harus angka 0 sampai 100.');
            return Response::redirect($back);
        }

        try {
            $result = (new ProposalModel())->decide($eventId, $decision === 'setujui', $note, $participantPoints, $committeePoints);
        } catch (mysqli_sql_exception | RuntimeException $exception) {
            return $this->unavailable($exception);
        }
        [$type, $message] = match ($result) {
            'approved' => ['Success', 'Proposal disetujui. Event langsung terbit untuk mahasiswa.'],
            'rejected' => ['Success', 'Proposal dikembalikan ke panitia beserta catatanmu.'],
            'venue_taken' => ['Danger', 'Gedung sudah dipakai event lain yang sudah terbit pada tanggal itu.'],
            default => ['Warning', 'Proposal ini sudah diproses sebelumnya.'],
        };
        Flash::set($type, $message);

        return Response::redirect($result === 'venue_taken' ? $back : '/admin/proposals');
    }

    public function rules(Request $request): Response
    {
        try {
            $data = (new ProposalModel())->rules();
        } catch (mysqli_sql_exception | RuntimeException $exception) {
            return $this->unavailable($exception);
        }

        return $this->view('admin/proposals/skkm', $this->adminLayout($request) + $data + ['flash' => Flash::pull()]);
    }

    public function saveRules(Request $request): Response
    {
        $input = $request->post('poin', []);
        if (!is_array($input)) {
            Flash::set('Danger', 'Data poin tidak valid.');
            return Response::redirect('/admin/skkm');
        }
        $matrix = [];
        foreach ($input as $categoryId => $levels) {
            if (filter_var($categoryId, FILTER_VALIDATE_INT) === false || !is_array($levels)) {
                continue;
            }
            foreach ($levels as $level => $pair) {
                if (!in_array($level, EVENT_LEVELS, true) || !is_array($pair)) {
                    continue;
                }
                $participant = $this->points($pair['peserta'] ?? '0');
                $committee = $this->points($pair['panitia'] ?? '0');
                if ($participant === null || $committee === null) {
                    Flash::set('Danger', 'Poin SKKM harus angka 0 sampai 100.');
                    return Response::redirect('/admin/skkm');
                }
                $matrix[(int) $categoryId][$level] = ['peserta' => $participant, 'panitia' => $committee];
            }
        }
        try {
            (new ProposalModel())->saveRules($matrix);
        } catch (mysqli_sql_exception | RuntimeException $exception) {
            return $this->unavailable($exception);
        }
        Flash::set('Success', 'Aturan poin SKKM disimpan. Proposal baru memakai angka ini sebagai saran.');

        return Response::redirect('/admin/skkm');
    }

    // ---- Helpers ----------------------------------------------------------------

    /** @return array{0: array<string, mixed>, 1: list<string>} */
    private function validate(Request $request, array $options): array
    {
        $text = static fn (string $key): string => trim((string) $request->post($key, ''));
        $data = [
            'judul' => $text('judul'),
            'deskripsi' => $text('deskripsi'),
            'proposal' => $text('proposal'),
            'tanggal' => $text('tanggal'),
            'jam' => $text('jam'),
            'jam_selesai' => $text('jam_selesai') !== '' ? $text('jam_selesai') : null,
            'lokasi' => $text('lokasi'),
            'kuota' => filter_var($request->post('kuota'), FILTER_VALIDATE_INT),
            'id_kategori' => filter_var($request->post('id_kategori'), FILTER_VALIDATE_INT),
            'id_gedung' => ($g = filter_var($request->post('id_gedung'), FILTER_VALIDATE_INT)) !== false && $g > 0 ? $g : null,
            'tingkat' => $text('tingkat'),
            'butuh_dana' => $request->post('butuh_dana') === '1' ? 1 : 0,
            'dana_diajukan' => 0,
        ];
        $errors = [];
        $length = static fn (string $v): int => mb_strlen($v, 'UTF-8');

        if ($length($data['judul']) < 5 || $length($data['judul']) > 150) {
            $errors[] = 'Judul event 5 sampai 150 karakter.';
        }
        if ($length($data['deskripsi']) < 20) {
            $errors[] = 'Deskripsi untuk peserta minimal 20 karakter.';
        }
        if ($length($data['proposal']) < 50) {
            $errors[] = 'Isi proposal (tujuan, sasaran, susunan acara) minimal 50 karakter.';
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $data['tanggal']);
        if ($date === false || $date->format('Y-m-d') !== $data['tanggal']) {
            $errors[] = 'Tanggal tidak valid.';
        } elseif ($data['tanggal'] < (new \DateTimeImmutable('+3 days'))->format('Y-m-d')) {
            $errors[] = 'Ajukan paling lambat 3 hari sebelum acara supaya admin sempat meninjau.';
        }
        foreach (['jam' => 'Jam mulai', 'jam_selesai' => 'Jam selesai'] as $key => $label) {
            if ($data[$key] !== null && preg_match('/\A([01]\d|2[0-3]):[0-5]\d\z/', (string) $data[$key]) !== 1) {
                $errors[] = $label . ' tidak valid.';
            }
        }
        if ($data['jam_selesai'] !== null && $data['jam_selesai'] <= $data['jam']) {
            $errors[] = 'Jam selesai harus setelah jam mulai.';
        }
        if (!is_int($data['kuota']) || $data['kuota'] < 1 || $data['kuota'] > 5000) {
            $errors[] = 'Kuota peserta 1 sampai 5000.';
        }
        if (!in_array((int) $data['id_kategori'], array_map('intval', array_column($options['categories'], 'id_kategori')), true)) {
            $errors[] = 'Pilih kategori event.';
        }
        if ($data['id_gedung'] !== null && !in_array($data['id_gedung'], array_map('intval', array_column($options['venues'], 'id_gedung')), true)) {
            $errors[] = 'Gedung tidak dikenal.';
        }
        if ($data['id_gedung'] === null && ($length($data['lokasi']) < 3 || $length($data['lokasi']) > 150)) {
            $errors[] = 'Pilih gedung kampus atau tulis lokasi lain (3 sampai 150 karakter).';
        }
        if (!in_array($data['tingkat'], EVENT_LEVELS, true)) {
            $errors[] = 'Pilih tingkat event.';
        }
        if ($data['butuh_dana'] === 1) {
            $amount = filter_var(preg_replace('/\D/', '', (string) $request->post('dana_diajukan', '')), FILTER_VALIDATE_INT);
            if (!is_int($amount) || $amount < 100000 || $amount > 500000000) {
                $errors[] = 'Dana yang diajukan Rp100.000 sampai Rp500.000.000.';
            } else {
                $data['dana_diajukan'] = $amount;
            }
        }
        $data['kuota'] = is_int($data['kuota']) ? $data['kuota'] : 0;
        $data['id_kategori'] = is_int($data['id_kategori']) ? $data['id_kategori'] : 0;

        return [$data, $errors];
    }

    private function points(mixed $value): ?float
    {
        $value = str_replace(',', '.', trim((string) $value));
        if ($value === '') {
            return 0.0;
        }
        if (!is_numeric($value) || (float) $value < 0 || (float) $value > 100) {
            return null;
        }

        return round((float) $value, 2);
    }

    private function userId(Request $request): ?int
    {
        $id = filter_var($request->session('user_id'), FILTER_VALIDATE_INT);

        return is_int($id) && $id > 0 ? $id : null;
    }

    private function organizationId(Request $request): ?int
    {
        $id = filter_var($request->session('organisasi'), FILTER_VALIDATE_INT);

        return is_int($id) && $id > 0 ? $id : null;
    }

    private function positiveId(mixed $value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);

        return is_int($id) && $id > 0 ? $id : null;
    }

    private function committeeLayout(Request $request): array
    {
        return [
            'userName' => (string) $request->session('nama', ''),
            'role' => ROLE_COMMITTEE,
            'photo' => (string) $request->session('foto', DEFAULT_PROFILE),
            'activeCommitteeSection' => 'proposals',
        ];
    }

    private function adminLayout(Request $request): array
    {
        return [
            'userName' => (string) $request->session('nama', ''),
            'role' => ROLE_ADMIN,
            'photo' => (string) $request->session('foto', DEFAULT_PROFILE),
        ];
    }

    private function unavailable(mysqli_sql_exception|RuntimeException $exception): Response
    {
        error_log('CampusHub proposals failed (' . get_class($exception) . ').');

        return Response::text('Data proposal sedang tidak tersedia. Jalankan "php scripts/migrate.php" bila database belum diperbarui.', 503);
    }
}
