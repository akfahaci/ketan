<?php

namespace App\Controllers;

use App\Libraries\Laporan as Rekap;
use CodeIgniter\Exceptions\PageNotFoundException;
use Dompdf\Dompdf;
use Dompdf\Options;

/** Menu Laporan: rekap di layar, PDF, dan CSV untuk Excel. */
class Laporan extends BaseController
{
    /** Tabel sepanjang ini terlalu berat untuk PDF di hosting kecil. */
    private const BATAS_PDF = 500;

    public function index()
    {
        return view('laporan/daftar', ['judul' => 'Laporan']);
    }

    public function lihat(string $jenis)
    {
        $l = Rekap::JENIS[$jenis] ?? throw PageNotFoundException::forPageNotFound();
        $s = $this->saring(['grup', 'dari', 'sampai', 'unduh']);

        $s['grup']   = isset($l['grup'][$s['grup']]) ? $s['grup'] : array_key_first($l['grup']);
        $s['dari']   = $this->tanggal($s['dari'], date('Y-01-01'));
        $s['sampai'] = $this->tanggal($s['sampai'], date('Y-m-d'));
        if ($s['dari'] > $s['sampai']) {
            [$s['dari'], $s['sampai']] = [$s['sampai'], $s['dari']];
        }
        $data = Rekap::susun($jenis, $s['grup'], $s['dari'], $s['sampai']) + [
            'judul' => $l['judul'], 'jenis' => $jenis, 'l' => $l, 's' => $s,
            'periode' => $l['periode'] ? tanggal($s['dari']) . ' sampai ' . tanggal($s['sampai']) : 'Keadaan ' . tanggal(date('Y-m-d')),
        ];
        $nama = "laporan-{$jenis}-per-{$s['grup']}";

        if ($s['unduh'] === 'csv') {
            $this->catat('Mengunduh', 'laporan', null, $l['judul'] . ' (Excel)');
            $isi = static fn (array $b) => array_map(static fn ($k, $v) => str_replace('.', ',', (string) round((float) $b[$k], $v[1] === 'rupiah' ? 0 : 4)), array_keys($l['kolom']), $l['kolom']);

            return $this->csv($nama, [$l['grup'][$s['grup']], ...array_column($l['kolom'], 0)], [
                ...array_map(static fn ($b) => [$b['label'], ...$isi($b)], $data['baris']),
                ['Jumlah', ...$isi($data['total'])],
            ]);
        }
        if ($s['unduh'] === 'pdf') {
            if (count($data['baris']) > self::BATAS_PDF) {
                return redirect()->to("laporan/{$jenis}?" . http_build_query(['unduh' => ''] + $s))->with('gagal', 'Laporan ini lebih dari ' . self::BATAS_PDF . ' baris. Unduh sebagai Excel, atau pilih pengelompokan lain.');
            }
            $this->catat('Mengunduh', 'laporan', null, $l['judul'] . ' (PDF)');

            return $this->response->download($nama . '-' . date('Y-m-d') . '.pdf', $this->pdf($data))->setContentType('application/pdf');
        }

        return view('laporan/lihat', $data);
    }

    private function tanggal(string $t, string $bawaan): string
    {
        return preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $t, $c) && checkdate((int) $c[2], (int) $c[3], (int) $c[1]) ? $t : $bawaan;
    }

    private function pdf(array $data): string
    {
        $tembolok = WRITEPATH . 'cache/pdf';
        is_dir($tembolok) || mkdir($tembolok, 0755, true);
        $o = new Options(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'defaultFont' => 'Helvetica', 'fontCache' => $tembolok, 'tempDir' => $tembolok]);
        @ini_set('memory_limit', '512M');
        $p = new Dompdf($o);
        $p->loadHtml(view('laporan/pdf', $data + ['instansi' => (string) env('ketan.instansi')]));
        $p->setPaper('A4', count($data['l']['kolom']) > 5 ? 'landscape' : 'portrait');
        $p->render();
        $f = $p->getFontMetrics()->getFont('Helvetica');
        $p->getCanvas()->page_text(30, $p->getCanvas()->get_height() - 30, 'KETAN, halaman {PAGE_NUM} dari {PAGE_COUNT}', $f, 8, [0.4, 0.4, 0.4]);

        return $p->output();
    }
}
