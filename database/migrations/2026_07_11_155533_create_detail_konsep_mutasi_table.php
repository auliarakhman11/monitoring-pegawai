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
        Schema::create('detail_konsep_mutasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('konsep_mutasi_id')->constrained('konsep_mutasi')->onDelete('cascade');
            $table->foreignId('pegawai_id')->constrained('pegawai')->onDelete('cascade');
            $table->foreignId('satuan_kerja_id')->constrained('satuan_kerja'); // Satker Tujuan
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja'); // Unit Kerja Tujuan
            $table->foreignId('jabatan_id')->constrained('jabatan'); // Jabatan Tujuan
            $table->text('keterangan')->nullable();
            $table->string('warna')->nullable(); // Untuk warna baris: bg-danger, bg-warning, dll
            $table->integer('urutan')->default(0); // Untuk posisi Drag & Drop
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
        Schema::dropIfExists('detail_konsep_mutasi');
    }
};
