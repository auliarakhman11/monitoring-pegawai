<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetailKonsepMutasi extends Model
{
    use HasFactory;

    protected $table = 'detail_konsep_mutasi';

    // Kolom yang diizinkan untuk diubah via form/AJAX
    protected $fillable = [
        'konsep_mutasi_id',
        'pegawai_id',
        'satuan_kerja_id',
        'unit_kerja_id',
        'jabatan_id',
        'keterangan',
        'warna',
        'urutan'
    ];

    /**
     * Relasi ke Induk Konsep Mutasi
     */
    public function konsepMutasi()
    {
        return $this->belongsTo(KonsepMutasi::class, 'konsep_mutasi_id');
    }

    /**
     * Relasi ke Master Pegawai
     */
    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    /**
     * Relasi ke Master Satuan Kerja (Tujuan Mutasi)
     */
    public function satuanKerjaTujuan()
    {
        return $this->belongsTo(SatuanKerja::class, 'satuan_kerja_id');
    }

    /**
     * Relasi ke Master Unit Kerja / Seksi (Tujuan Mutasi)
     */
    public function unitKerjaTujuan()
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    /**
     * Relasi ke Master Jabatan (Tujuan Mutasi)
     */
    public function jabatanTujuan()
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id');
    }
}
