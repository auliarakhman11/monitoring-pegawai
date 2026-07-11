<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\KonsepMutasiController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\UserController;


use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Route::get('/', function () {
//     return view('welcome');
// });

Route::middleware('auth')->group(function () {

    Route::get('/logout', [AuthController::class, 'logout'])->name('logout');


    //block
    Route::get('forbidden-access', [AuthController::class, 'block'])->name('block');
    //endblock

    //import
    Route::get('/', [ImportController::class, 'index'])->name('import');
    Route::post('importExcel', [ImportController::class, 'importExcel'])->name('importExcel');
    Route::post('importRiwayatLama', [ImportController::class, 'importRiwayatLama'])->name('importRiwayatLama');
    //endimport

    //pegawai
    Route::get('pegawai', [PegawaiController::class, 'index'])->name('pegawai');
    Route::get('getDataPegawai', [PegawaiController::class, 'getDataPegawai'])->name('getDataPegawai');
    Route::get('/pegawai/{id}/detail', [PegawaiController::class, 'show'])->name('pegawai.detail');
    Route::post('/pegawai/mutasi', [PegawaiController::class, 'storeMutasi'])->name('pegawai.mutasi');
    Route::post('/pegawai/koreksi', [PegawaiController::class, 'updateKoreksi'])->name('pegawai.koreksi');
    //endpegawai

    // Rute Halaman Utama & Pembuatan Draf Konsep
    Route::get('/konsep-mutasi', [KonsepMutasiController::class, 'index'])->name('konsep.index');
    Route::post('/konsep-mutasi', [KonsepMutasiController::class, 'store'])->name('konsep.store'); // Simpan Judul Draf

    // Rute Workspace (Ruang Kerja Utama)
    Route::get('/konsep-mutasi/{id}/workspace', [KonsepMutasiController::class, 'workspace'])->name('konsep.workspace');

    // Rute API / AJAX (Asynchronous)
    Route::post('/konsep-mutasi/add', [KonsepMutasiController::class, 'addPegawai'])->name('konsep.add');
    Route::post('/konsep-mutasi/update-inline', [KonsepMutasiController::class, 'updateInline'])->name('konsep.update_inline'); // Untuk ganti satker/seksi/warna
    Route::post('/konsep-mutasi/reorder', [KonsepMutasiController::class, 'reorder'])->name('konsep.reorder'); // Untuk Drag & Drop
    Route::delete('/konsep-mutasi/hapus/{id}', [KonsepMutasiController::class, 'destroyDetail'])->name('konsep.hapus');

    Route::get('/konsep-mutasi/{id}/dashboard', [KonsepMutasiController::class, 'dashboard'])->name('konsep.dashboard');

    Route::post('/konsep-mutasi/update-modal', [KonsepMutasiController::class, 'updateModal'])->name('konsep.update_modal');

    Route::get('ganti-password', [UserController::class, 'gantiPassword'])->name('gantiPassword');

    Route::post('edit-password', [UserController::class, 'editPassword'])->name('editPassword');
});


Route::middleware('guest')->group(function () {



    Route::get('login', [AuthController::class, 'login_page'])->name('loginPage');
    Route::post('login', [AuthController::class, 'login'])->name('login');
});
