<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProfilStruktural extends Model
{
    protected $table = 'profils_struktural';
    protected $guarded = [];

    protected $casts = [
        'tmt_pangkat' => 'date',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function skRecords()
    {
        return $this->hasMany(ProfilStrukturalSk::class, 'profils_struktural_id');
    }
}
