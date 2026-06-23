<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pegawai extends Model
{
    use HasFactory;

    protected $table = 'pegawai';
    protected $fillable = [
        'nip',
        'nama',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'agama',
        'alamat',
        'no_hp',
        'jenis_pegawai',
        'golongan_id',
        'pendidikan_id',
        'jurusan_id'
    ];

    // Hubungan timbal balik ke tabel master
    public function golongan()
    {
        return $this->belongsTo(Golongan::class, 'golongan_id');
    }

    public function pendidikan()
    {
        return $this->belongsTo(Pendidikan::class, 'pendidikan_id');
    }

    public function jurusan()
    {
        return $this->belongsTo(Jurusan::class, 'jurusan_id');
    }

    // Seorang pegawai memiliki banyak catatan riwayat jabatan (mutasi)
    public function riwayatJabatan()
    {
        return $this->hasMany(RiwayatJabatan::class, 'pegawai_id');
    }

    // Relasi khusus untuk langsung mengambil Jabatan/Satker yang SEDANG AKTIF saat ini
    public function jabatanAktif()
    {
        return $this->hasOne(RiwayatJabatan::class, 'pegawai_id')->where('is_active', true);
    }

    // Seorang pegawai memiliki satu akun login user
    public function user()
    {
        return $this->hasOne(User::class, 'pegawai_id');
    }
}
