<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\AntreanModel;
use App\Models\PengajuanModel;
use App\Models\SesiModel;
use Core\BaseController;
use Core\Env;

class AsprakController extends BaseController
{
    private SesiModel $sesiModel;
    private PengajuanModel $pengajuanModel;
    private AntreanModel $antreanModel;

    public function __construct()
    {
        $this->sesiModel = new SesiModel();
        $this->pengajuanModel = new PengajuanModel();
        $this->antreanModel = new AntreanModel();
    }

    public function loginForm(): void
    {
        if ($this->isAsprak()) {
            $this->redirect('/asprak');
        }

        $this->view('asprak/login', [
            'title' => 'Login Asprak',
        ]);
    }

    public function login(): void
    {
        $this->verifyCsrfOrRedirect('/asprak/login');

        $password = (string) $this->postInput('password', '');
        $hash = (string) (Env::get('ASPRAK_PASSWORD_HASH') ?? '');

        if ($hash !== '' && password_verify($password, $hash)) {
            session_regenerate_id(true);
            $_SESSION['asprak_auth'] = true;
            $this->flash('success', 'Login Asprak berhasil.');
            $this->redirect('/asprak');
        }

        $this->flash('error', 'Password Asprak tidak valid.');
        $this->redirect('/asprak/login');
    }

    public function logout(): void
    {
        $this->verifyCsrfOrRedirect('/asprak');
        unset($_SESSION['asprak_auth']);
        session_regenerate_id(true);
        $this->flash('success', 'Anda telah logout dari panel Asprak.');
        $this->redirect('/');
    }

    public function dashboard(): void
    {
        $this->requireAsprak();

        $sesi = $this->sesiModel->getActive();
        $kode = (string) ($sesi['kode'] ?? '');
        $pengajuanList = $kode !== '' ? $this->pengajuanModel->bySesi($kode) : [];
        $board = $this->antreanModel->getState();

        $this->view('asprak/dashboard', [
            'title' => 'Dashboard Asprak',
            'sesi' => $sesi,
            'pengajuanList' => $pengajuanList,
            'board' => $board,
        ]);
    }

    public function bukaSesi(): void
    {
        $this->guardAsprakPost();

        $judul = (string) $this->postInput('judul', '');
        $result = $this->sesiModel->buka($judul);

        if ($result['errors'] !== []) {
            $this->flash('error', (string) reset($result['errors']));
        } else {
            $kode = (string) $result['sesi']['kode'];
            $this->flash('success', "Form pengajuan dibuka dengan kode sesi {$kode}.");
        }

        $this->redirect('/asprak');
    }

    public function tutupSesi(): void
    {
        $this->guardAsprakPost();
        $this->sesiModel->tutup();
        $this->flash('success', 'Form pengajuan ditutup. Silakan review pengajuan yang masuk.');
        $this->redirect('/asprak');
    }

    public function reviewPengajuan(string $id): void
    {
        $this->guardAsprakPost();

        $result = $this->pengajuanModel->review($id, $_POST);
        if ($result['errors'] !== []) {
            $this->flash('error', (string) reset($result['errors']));
        } else {
            $namaTim = (string) ($result['record']['nama_tim'] ?? $id);
            $status = (string) ($result['record']['status'] ?? '');
            $this->flash('success', "Review untuk {$namaTim} disimpan ({$status}).");
        }

        $this->redirect('/asprak');
    }

    public function konfirmasiJadwal(): void
    {
        $this->guardAsprakPost();

        $sesi = $this->sesiModel->getActive();
        $kode = (string) ($sesi['kode'] ?? '');
        if ($kode === '') {
            $this->flash('error', 'Belum ada sesi responsi aktif.');
            $this->redirect('/asprak');
        }

        if (($sesi['is_open'] ?? false) === true) {
            $this->flash('error', 'Tutup form pengajuan terlebih dahulu sebelum mengonfirmasi jadwal fiks.');
            $this->redirect('/asprak');
        }

        $approved = $this->pengajuanModel->approvedForQueue($kode);
        if ($approved === []) {
            $this->flash('error', 'Belum ada pengajuan yang disetujui untuk dimasukkan ke Queue.');
            $this->redirect('/asprak');
        }

        $queuedTeams = [];
        foreach ($approved as $tim) {
            $updated = $this->pengajuanModel->ubahStatus((string) $tim['id'], PengajuanModel::STATUS_QUEUED);
            $queuedTeams[] = $updated ?? $tim;
        }

        $this->antreanModel->muatDariJadwalFiks($kode, $queuedTeams);
        $this->sesiModel->mulaiLive();

        $this->flash('success', count($queuedTeams) . ' tim berhasil dikonfirmasi ke Queue antrean responsi.');
        $this->redirect('/asprak');
    }

    public function panggilBerikutnya(): void
    {
        $this->guardAsprakPost();

        $res = $this->antreanModel->panggilBerikutnya();
        if (!$res['ok']) {
            $this->flash('error', (string) $res['error']);
            $this->redirect('/asprak');
        }

        $team = $res['team'];
        $this->pengajuanModel->ubahStatus((string) $team['id'], PengajuanModel::STATUS_IN_PROGRESS);
        $this->flash('success', "Memanggil tim {$team['nama_tim']} untuk responsi.");
        $this->redirect('/asprak');
    }

    public function tandaiSelesai(): void
    {
        $this->guardAsprakPost();

        $catatan = (string) $this->postInput('catatan_hasil', '');
        $res = $this->antreanModel->selesaikanSaatIni($catatan);
        if (!$res['ok']) {
            $this->flash('error', (string) $res['error']);
            $this->redirect('/asprak');
        }

        $team = $res['team'];
        $this->pengajuanModel->ubahStatus((string) $team['id'], PengajuanModel::STATUS_COMPLETED);
        $this->flash('success', "Tim {$team['nama_tim']} selesai dan masuk ke CompletedStack.");
        $this->redirect('/asprak');
    }

    public function tandaiBatal(): void
    {
        $this->guardAsprakPost();

        $alasan = (string) $this->postInput('alasan_batal', '');
        $res = $this->antreanModel->batalkanSaatIni($alasan);
        if (!$res['ok']) {
            $this->flash('error', (string) $res['error']);
            $this->redirect('/asprak');
        }

        $team = $res['team'];
        $this->pengajuanModel->ubahStatus((string) $team['id'], PengajuanModel::STATUS_CANCELLED, [
            'alasan_batal' => trim($alasan),
        ]);
        $this->flash('success', "Tim {$team['nama_tim']} dibatalkan dan masuk ke CancelledStack.");
        $this->redirect('/asprak');
    }

    public function resetSesi(): void
    {
        $this->guardAsprakPost();

        $this->antreanModel->reset();
        $this->sesiModel->reset();
        $this->flash('success', 'Sesi dan antrean berhasil direset ke kondisi awal.');
        $this->redirect('/asprak');
    }

    private function guardAsprakPost(): void
    {
        $this->requireAsprak();
        $this->verifyCsrfOrRedirect('/asprak');
    }
}
