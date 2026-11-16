<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProfilDosenSk extends Model
{
    protected $table = 'profils_dosen_sk';
    protected $guarded = [];

    const JENIS = ['JABATAN_FUNGSIONAL', 'ANGKA_KREDIT_PAK'];

    protected $casts = [
        'tanggal_sk' => 'date',
        'tmt' => 'date',
    ];

    public function profilDosen()
    {
        return $this->belongsTo(ProfilDosen::class, 'profils_dosen_id');
    }

    public function document()
    {
        return $this->belongsTo(EmployeeDocument::class, 'document_id');
    }
}
