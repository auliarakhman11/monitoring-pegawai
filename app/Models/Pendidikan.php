<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pendidikan extends Model
{
    use HasFactory;

    protected $table = 'pendidikan';
    protected $fillable = ['tingkat'];

    // Satu tingkat pendidikan bisa dimiliki oleh banyak pegawai
    public function pegawai()
    {
        return $this->hasMany(Pegawai::class, 'pendidikan_id');
    }
}
