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
}
