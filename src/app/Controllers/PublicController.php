<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\AntreanModel;
use App\Models\PengajuanModel;
use App\Models\SesiModel;
use Core\BaseController;

class PublicController extends BaseController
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

    public function index(): void
    {
        $sesi = $this->sesiModel->getActive();
        $board = $this->antreanModel->getState();

        $this->view('public/board', [
            'title' => 'Papan Pantau Antrean Responsi',
            'sesi' => $sesi,
            'board' => $board,
        ]);
    }

    public function form(): void
    {
        $sesi = $this->sesiModel->getActive();
        $kodeQuery = trim((string) $this->queryInput('kode', ''));
        $terkirim = trim((string) $this->queryInput('terkirim', ''));

        $dibuka = (bool) ($sesi['is_open'] ?? false);
        $alasanTutup = 'Form pengajuan jadwal responsi saat ini sedang ditutup oleh Asprak.';

        if ($dibuka && $kodeQuery !== '' && !hash_equals((string) $sesi['kode'], $kodeQuery)) {
            $dibuka = false;
            $alasanTutup = 'Kode sesi pengajuan tidak sesuai atau sudah kedaluwarsa.';
        }

        $this->view('public/ajukan', [
            'title' => 'Ajukan Jadwal Responsi',
            'sesi' => $sesi,
            'dibuka' => $dibuka,
            'alasanTutup' => $alasanTutup,
            'terkirim' => $terkirim,
            'errors' => [],
            'old' => [],
        ]);
    }

    public function submit(): void
    {
        $this->verifyCsrfOrRedirect('/ajukan');

        $sesi = $this->sesiModel->getActive();
        if (!($sesi['is_open'] ?? false)) {
            $this->flash('error', 'Pengajuan gagal karena sesi sudah ditutup oleh Asprak.');
            $this->redirect('/ajukan');
        }

        $kodeSesi = (string) $sesi['kode'];
        $kodeForm = trim((string) $this->postInput('kode_sesi', ''));
        if ($kodeForm !== '' && !hash_equals($kodeSesi, $kodeForm)) {
            $this->flash('error', 'Kode sesi pengajuan tidak valid.');
            $this->redirect('/ajukan');
        }

        $input = [
            'nama_tim' => (string) $this->postInput('nama_tim', ''),
            'kelompok' => (string) $this->postInput('kelompok', ''),
            'judul_proyek' => (string) $this->postInput('judul_proyek', ''),
            'tanggal_usulan' => (string) $this->postInput('tanggal_usulan', ''),
            'sesi_usulan' => (string) $this->postInput('sesi_usulan', ''),
            'catatan_tim' => (string) $this->postInput('catatan_tim', ''),
            'anggota' => $this->extractAnggota(),
        ];

        $result = $this->pengajuanModel->ajukan($input, $kodeSesi);
        if ($result['errors'] !== []) {
            http_response_code(422);
            $this->view('public/ajukan', [
                'title' => 'Ajukan Jadwal Responsi',
                'sesi' => $sesi,
                'dibuka' => true,
                'alasanTutup' => '',
                'terkirim' => '',
                'errors' => $result['errors'],
                'old' => $input,
            ]);
            return;
        }

        $id = (string) ($result['record']['id'] ?? '');
        $this->flash('success', "Pengajuan jadwal berhasil dikirim dengan ID {$id}.");
        $this->redirect('/ajukan?kode=' . urlencode($kodeSesi) . '&terkirim=' . urlencode($id));
    }

    /**
     * @return array<int, array{nama: string, nim: string}>
     */
    private function extractAnggota(): array
    {
        $names = $_POST['anggota_nama'] ?? [];
        $nims = $_POST['anggota_nim'] ?? [];

        if (!is_array($names) || !is_array($nims)) {
            return [];
        }

        $anggota = [];
        $total = max(count($names), count($nims));
        for ($i = 0; $i < $total; $i++) {
            $anggota[] = [
                'nama' => (string) ($names[$i] ?? ''),
                'nim' => (string) ($nims[$i] ?? ''),
            ];
        }

        return $anggota;
    }
}
