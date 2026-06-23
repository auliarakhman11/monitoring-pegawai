<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SatuanKerja extends Model
{
    use HasFactory;

    protected $table = 'satuan_kerja';
    protected $fillable = ['nama_satker', 'zona'];

    // Satu Satker memiliki banyak catatan di riwayat mutasi/jabatan pegawai
    public function riwayatJabatan()
    {
        return $this->hasMany(RiwayatJabatan::class, 'satuan_kerja_id');
    }
}
