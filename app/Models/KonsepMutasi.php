<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KonsepMutasi extends Model
{
    use HasFactory;

    protected $table = 'konsep_mutasi';

    // Kolom yang diizinkan untuk diisi secara massal
    protected $fillable = [
        'judul_konsep',
        'status'
    ];

    /**
     * Relasi One-to-Many: 1 Konsep memiliki banyak Detail Pegawai
     */
    public function detailKonsepMutasi()
    {
        return $this->hasMany(DetailKonsepMutasi::class, 'konsep_mutasi_id');
    }
}
