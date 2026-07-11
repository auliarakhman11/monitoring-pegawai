<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiwayatJabatan extends Model
{
    use HasFactory;

    protected $table = 'riwayat_jabatan';
    protected $fillable = [
        'pegawai_id',
        'jabatan_id',
        'satuan_kerja_id',
        'unit_kerja_id',
        'tmt_jabatan',
        'tmt_satker',
        'is_active',
        'no_sk'
    ];

    // Mengubah tipe string tanggal dari database otomatis menjadi objek Carbon agar durasi bisa dihitung langsung
    protected $casts = [
        'tmt_jabatan' => 'date',
        'tmt_satker' => 'date',
        'is_active' => 'boolean',
    ];

    // Setiap baris riwayat merujuk pada satu pegawai
    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    // Setiap baris riwayat merujuk pada satu jabatan
    public function jabatan()
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id');
    }

    // Setiap baris riwayat merujuk pada satu Satuan Kerja
    public function satuanKerja()
    {
        return $this->belongsTo(SatuanKerja::class, 'satuan_kerja_id');
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }
}
