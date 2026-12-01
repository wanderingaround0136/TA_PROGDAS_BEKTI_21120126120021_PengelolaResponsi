<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\AntreanModel;
use Core\BaseController;

class AntreanController extends BaseController
{
    private AntreanModel $antreanModel;

    public function __construct()
    {
        $this->antreanModel = new AntreanModel();
    }

    public function index(): void
    {
        $this->view('antrean/index', [
            'title' => 'Antrean Responsi Praktikum',
            'state' => $this->antreanModel->getState(),
            'rescheduleTarget' => null,
        ]);
    }

    public function tambah(): void
    {
        $this->verifyCsrfOrRedirect('/');

        $res = $this->antreanModel->tambah(
            (string) $this->postInput('nama', ''),
            (string) $this->postInput('tanggal', ''),
            (string) $this->postInput('waktu_mulai', ''),
            (string) $this->postInput('waktu_selesai', '')
        );
        if (!$res['ok']) {
            $this->flash('error', (string) $res['error']);
        } else {
            $nama = (string) ($res['item']['nama'] ?? '');
            $tgl = (string) ($res['item']['tanggal'] ?? '');
            $waktu = (string) ($res['item']['waktu'] ?? '');
            $this->flash('success', "{$nama} ({$tgl} · {$waktu}) ditambahkan ke Priority Queue.");
        }

        $this->redirect('/');
    }

    public function next(): void
    {
        $this->verifyCsrfOrRedirect('/');

        $res = $this->antreanModel->panggilBerikutnya();
        if (!$res['ok']) {
            $this->flash('error', (string) $res['error']);
        } else {
            $nama = (string) ($res['item']['nama'] ?? '');
            $this->flash('success', "Memanggil {$nama} untuk responsi.");
        }

        $this->redirect('/');
    }

    public function selesai(): void
    {
        $this->verifyCsrfOrRedirect('/');

        $res = $this->antreanModel->selesaikanSaatIni((string) $this->postInput('catatan_hasil', ''));
        if (!$res['ok']) {
            $this->flash('error', (string) $res['error']);
        } else {
            $nama = (string) ($res['item']['nama'] ?? '');
            $this->flash('success', "{$nama} selesai dan masuk ke CompletedStack.");
        }

        $this->redirect('/');
    }

    public function batal(): void
    {
        $this->verifyCsrfOrRedirect('/');

        $res = $this->antreanModel->batalkanSaatIni((string) $this->postInput('alasan_batal', ''));
        if (!$res['ok']) {
            $this->flash('error', (string) $res['error']);
        } else {
            $nama = (string) ($res['item']['nama'] ?? '');
            $this->flash('success', "{$nama} dibatalkan dan masuk ke CancelledStack.");
        }

        $this->redirect('/');
    }

    public function reset(): void
    {
        $this->verifyCsrfOrRedirect('/');
        $this->antreanModel->reset();
        $this->flash('success', 'Seluruh antrean dan iterasi kelompok berhasil direset.');
        $this->redirect('/');
    }

    public function rescheduele(): void
    {
        $nama = trim((string) $this->queryInput('name', $this->queryInput('nama', '')));
        $target = $this->antreanModel->findCancelled($nama);

        if ($target === null) {
            $this->flash('error', 'Kelompok tidak ditemukan pada daftar Cancelled.');
            $this->redirect('/');
        }

        $this->view('antrean/index', [
            'title' => 'Reschedule ' . (string) ($target['nama'] ?? ''),
            'state' => $this->antreanModel->getState(),
            'rescheduleTarget' => $target,
        ]);
    }

    public function rescheduelePost(): void
    {
        $this->verifyCsrfOrRedirect('/');

        $nama = trim((string) $this->postInput('nama', ''));
        $res = $this->antreanModel->reschedule(
            $nama,
            (string) $this->postInput('tanggal', ''),
            (string) $this->postInput('waktu_mulai', ''),
            (string) $this->postInput('waktu_selesai', '')
        );

        if (!$res['ok']) {
            $this->flash('error', (string) $res['error']);
            $this->redirect('/rescheduele?name=' . urlencode($nama));
        }

        $tgl = (string) ($res['item']['tanggal'] ?? '');
        $waktu = (string) ($res['item']['waktu'] ?? '');
        $this->flash('success', "{$nama} berhasil di-reschedule ke {$tgl} · {$waktu}.");
        $this->redirect('/');
    }
}
