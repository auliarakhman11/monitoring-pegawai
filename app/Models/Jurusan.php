<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Jurusan extends Model
{
    use HasFactory;

    protected $table = 'jurusan';
    protected $fillable = ['nama_jurusan'];

    // Satu jurusan bisa dimiliki oleh banyak pegawai
    public function pegawai()
    {
        return $this->hasMany(Pegawai::class, 'jurusan_id');
    }
}
