<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('riwayat_jabatan', function (Blueprint $table) {
            $table->id();
            // Gunakan cascade agar jika pegawai dihapus, riwayatnya otomatis ikut terhapus
            $table->foreignId('pegawai_id')->constrained('pegawai')->onDelete('cascade');
            $table->foreignId('jabatan_id')->constrained('jabatan')->onDelete('cascade');
            $table->foreignId('satuan_kerja_id')->constrained('satuan_kerja')->onDelete('cascade');

            // HAPUS ATAU KOMENTAR BARIS INI:
            // $table->string('unit_kerja')->nullable();

            // GANTI MENJADI INI:
            $table->foreignId('unit_kerja_id')->nullable()->onDelete('set null');
            $table->date('tmt_jabatan');
            $table->date('tmt_satker');
            $table->boolean('is_active')->default(true); // Penanda jabatan saat ini
            $table->string('no_sk')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('riwayat_jabatan');
    }
};
