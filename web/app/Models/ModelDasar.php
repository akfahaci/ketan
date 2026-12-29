<?php

namespace App\Models;

use CodeIgniter\Model;

abstract class ModelDasar extends Model
{
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $ID            = ['label' => 'ID', 'rules' => 'permit_empty|is_natural_no_zero'];

    /** Membuat aturan validasi dari pasangan kolom => [label, aturan]. */
    protected function aturan(array $daftar): void
    {
        $this->validationRules = ['id' => $this->ID];
        foreach ($daftar as $kolom => [$label, $rules]) {
            $this->validationRules[$kolom] = ['label' => $label, 'rules' => $rules];
        }
    }
}
