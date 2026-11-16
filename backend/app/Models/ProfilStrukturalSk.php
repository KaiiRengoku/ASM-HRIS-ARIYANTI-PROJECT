<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProfilStrukturalSk extends Model
{
    protected $table = 'profils_struktural_sk';
    protected $guarded = [];

    protected $casts = [
        'tanggal_sk' => 'date',
        'tmt' => 'date',
        'jabatan' => 'array',
    ];

    public function profilStruktural()
    {
        return $this->belongsTo(ProfilStruktural::class, 'profils_struktural_id');
    }

    public function document()
    {
        return $this->belongsTo(EmployeeDocument::class, 'document_id');
    }
}
