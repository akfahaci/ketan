<?php

namespace App\Filters;

use App\Models\PenggunaModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Mewajibkan masuk, dan membatasi peran bila argumen diberikan, misalnya masuk:admin,petugas. */
class MasukFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $sesi = session();
        $lama = $sesi->get('saya');
        // Dibaca ulang setiap kali supaya akun yang dinonaktifkan atau berganti peran langsung berlaku.
        $p = $lama ? model(PenggunaModel::class)->find($lama['id']) : null;

        if (! $p || ! $p['aktif'] || PenggunaModel::sidik($p) !== $lama['sidik']) {
            $sesi->remove('saya');
            if ($request->is('get')) {
                $sesi->set('tujuan', current_url());
            }

            return redirect()->to('masuk');
        }
        $sesi->set('saya', self::ringkas($p));

        if ($arguments && ! in_array($p['peran'], $arguments, true)) {
            return redirect()->to('/')->with('gagal', 'Akun Anda tidak memiliki akses ke halaman itu.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Halaman berisi data pribadi, jadi tidak boleh disimpan di cache.
        $response->setHeader('Cache-Control', 'no-store');
    }

    public static function ringkas(array $p): array
    {
        return ['id' => (int) $p['id'], 'nama' => $p['nama'], 'peran' => $p['peran'], 'petani_id' => (int) $p['petani_id'], 'sidik' => PenggunaModel::sidik($p)];
    }
}
