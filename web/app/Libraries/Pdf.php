<?php

namespace App\Libraries;

use Dompdf\Dompdf;
use Dompdf\Options;

class Pdf
{
    public static function buat(string $html, string $arah = 'portrait'): string
    {
        $tembolok = WRITEPATH . 'cache/pdf';
        is_dir($tembolok) || mkdir($tembolok, 0755, true);
        $o = new Options(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'defaultFont' => 'Helvetica', 'fontCache' => $tembolok, 'tempDir' => $tembolok]);
        @ini_set('memory_limit', '512M');
        $p = new Dompdf($o);
        $p->loadHtml($html);
        $p->setPaper('A4', $arah);
        $p->render();
        $f = $p->getFontMetrics()->getFont('Helvetica');
        $p->getCanvas()->page_text(30, $p->getCanvas()->get_height() - 30, 'KETAN, halaman {PAGE_NUM} dari {PAGE_COUNT}', $f, 8, [0.4, 0.4, 0.4]);

        return $p->output();
    }
}
