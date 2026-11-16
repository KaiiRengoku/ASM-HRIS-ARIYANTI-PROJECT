<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProfilDosen extends Model
{
    protected $table = 'profils_dosen';
    protected $guarded = ['id'];

    protected $casts = [
        'tmt_jabatan_fungsional' => 'date',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function fakultas()
    {
        return $this->belongsTo(Fakultas::class);
    }

    public function programStudi()
    {
        return $this->belongsTo(ProgramStudi::class, 'program_studi_id');
    }

    public function skRecords()
    {
        return $this->hasMany(ProfilDosenSk::class, 'profils_dosen_id');
    }
}
