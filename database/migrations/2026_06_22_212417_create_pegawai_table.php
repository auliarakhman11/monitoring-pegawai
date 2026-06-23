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
        Schema::create('pegawai', function (Blueprint $table) {
            $table->id();
            $table->string('nip', 18)->unique();
            $table->string('nama');
            $table->string('tempat_lahir');
            $table->date('tanggal_lahir');
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('agama');
            $table->text('alamat');
            $table->string('no_hp')->nullable();
            $table->string('jenis_pegawai'); // Contoh: PNS, PPPK

            // Foreign Keys dengan set null agar jika master dihapus, data pegawai tidak hilang
            $table->foreignId('golongan_id')->nullable()->constrained('golongan')->onDelete('set null');
            $table->foreignId('pendidikan_id')->nullable()->constrained('pendidikan')->onDelete('set null');
            $table->foreignId('jurusan_id')->nullable()->constrained('jurusan')->onDelete('set null');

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
        Schema::dropIfExists('pegawai');
    }
};
