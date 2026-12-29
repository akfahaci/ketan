<?php

namespace Config;

/** Versi KETAN yang terpasang. Naikkan nomornya untuk menerbitkan rilis baru (lihat .github/workflows/rilis.yml). */
final class Versi
{
    public const VERSI = '1.1.1';

    /** Repositori GitHub tempat rilis resmi diambil. Harus publik. */
    public const REPO = 'akfahaci/ketan';
}
