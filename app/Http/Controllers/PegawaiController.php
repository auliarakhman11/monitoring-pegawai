<?php

namespace App\Http\Controllers;

use App\Models\Golongan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Pegawai;
use App\Models\Jabatan;
use App\Models\Pendidikan;
use App\Models\SatuanKerja;
use App\Models\RiwayatJabatan;
use App\Models\UnitKerja;
use Illuminate\Support\Carbon;
use Yajra\DataTables\Facades\DataTables;



class PegawaiController extends Controller
{
    public function index(Request $request)
    {


        // Jika bukan request AJAX, kembalikan tampilan halaman utama
        return view('pegawai.index', [
            'title' => 'Pegawai',
            'satker' => SatuanKerja::all(),
            'jabatan' => Jabatan::all(),
            'golongan' => Golongan::orderBy('nama_golongan', 'asc')->get(),
            'pendidikan' => Pendidikan::all(),
        ]);
    }

    public function getDataPegawai(Request $request)
    {
        // Jika request datang dari DataTables (AJAX)
        if ($request->ajax()) {
            // Gunakan Eager Loading (with) untuk mencegah N+1 Query Problem
            // Kita tarik relasi golongan, dan jabatanAktif beserta sub-relasinya
            $data = Pegawai::with([
                'golongan',
                'pendidikan',
                'jabatanAktif.jabatan',
                'jabatanAktif.satuanKerja'
            ])->select('pegawai.*');

            // --- MULAI LOGIKA FILTER ---

            // Filter Biodata Dasar
            if ($request->filled('golongan_id')) {
                $data->where('golongan_id', $request->golongan_id);
            }
            if ($request->filled('pendidikan_id')) {
                $data->where('pendidikan_id', $request->pendidikan_id);
            }
            if ($request->filled('jenis_pegawai')) {
                $data->where('jenis_pegawai', $request->jenis_pegawai);
            }

            // Filter Relasi (Satker & Jabatan pada Riwayat yang sedang aktif)
            if ($request->filled('satuan_kerja_id')) {
                $data->whereHas('jabatanAktif', function ($query) use ($request) {
                    $query->where('satuan_kerja_id', $request->satuan_kerja_id);
                });
            }
            if ($request->filled('jabatan_id')) {
                $data->whereHas('jabatanAktif', function ($query) use ($request) {
                    $query->where('jabatan_id', $request->jabatan_id);
                });
            }

            // Filter Masa Kerja Satker (Minimal X Tahun)
            if ($request->filled('masa_kerja')) {
                $tahunMinimal = $request->masa_kerja;
                // Dapatkan tanggal batas (contoh: jika 5 tahun, maka tanggal hari ini dikurangi 5 tahun)
                $batasTanggal = Carbon::now()->subYears($tahunMinimal)->format('Y-m-d');

                $data->whereHas('jabatanAktif', function ($query) use ($batasTanggal) {
                    // TMT Satker harus lebih lama atau sama dengan tanggal batas
                    $query->whereDate('tmt_satker', '<=', $batasTanggal);
                });
            }
            // --- SELESAI LOGIKA FILTER ---

            return DataTables::of($data)
                ->addIndexColumn() // Mengaktifkan DT_RowIndex untuk nomor urut otomatis
                ->addColumn('golongan_pangkat', function ($row) {
                    return $row->golongan ? $row->golongan->nama_golongan . ' - ' . $row->golongan->pangkat : '-';
                })
                ->addColumn('jabatan_sekarang', function ($row) {
                    return $row->jabatanAktif && $row->jabatanAktif->jabatan ? $row->jabatanAktif->jabatan->nama_jabatan : 'Belum Ada Jabatan';
                })
                ->addColumn('satker_sekarang', function ($row) {
                    return $row->jabatanAktif && $row->jabatanAktif->satuanKerja ? $row->jabatanAktif->satuanKerja->nama_satker : 'Belum Ada Satker';
                })
                ->addColumn('aksi', function ($row) {
                    // Tombol aksi (bisa Anda sesuaikan rutenya nanti)
                    $btn = '<a href="' . route('pegawai.detail', $row->id) . '" class="btn btn-info btn-sm" title="Lihat Detail"><i class="fas fa-eye"></i> Detail</a> ';
                    $btn .= '<a href="#" class="btn btn-warning btn-sm" title="Edit"><i class="fas fa-edit"></i></a>';
                    return $btn;
                })
                ->rawColumns(['aksi']) // Beritahu Yajra bahwa kolom 'aksi' berisi HTML mentah (jangan di-escape)
                ->make(true);
        }
    }

    public function show($id)
    {
        $pegawai = Pegawai::with(['golongan', 'pendidikan', 'riwayatJabatan' => function ($query) {
            $query->orderBy('tmt_jabatan', 'desc'); // Urutkan dari riwayat terbaru
        }, 'riwayatJabatan.jabatan', 'riwayatJabatan.satuanKerja'])->findOrFail($id);

        $jabatan = Jabatan::all();
        $satker = SatuanKerja::all();
        $unitKerja = UnitKerja::all();
        $title = 'Detail Pegawai';

        return view('pegawai.detail', compact('pegawai', 'jabatan', 'satker', 'unitKerja', 'title'));
    }

    public function storeMutasi(Request $request)
    {
        $request->validate([
            'pegawai_id' => 'required',
            'jabatan_id' => 'required',
            'satuan_kerja_id' => 'required',
            'tmt_jabatan' => 'required|date',
            'tmt_satker' => 'required|date',
        ]);

        try {
            DB::beginTransaction();

            // Matikan status aktif pada jabatan sebelumnya
            RiwayatJabatan::where('pegawai_id', $request->pegawai_id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            // Insert Riwayat Baru
            RiwayatJabatan::create([
                'pegawai_id' => $request->pegawai_id,
                'jabatan_id' => $request->jabatan_id,
                'satuan_kerja_id' => $request->satuan_kerja_id,
                'unit_kerja_id' => $request->unit_kerja_id,
                'tmt_jabatan' => $request->tmt_jabatan,
                'tmt_satker' => $request->tmt_satker,
                'no_sk' => $request->no_sk,
                'is_active' => true, // Set sebagai jabatan aktif yang baru
            ]);

            DB::commit();
            return back()->with('success', 'Mutasi / Promosi pegawai berhasil dicatat!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses mutasi: ' . $e->getMessage());
        }
    }

    public function updateKoreksi(Request $request)
    {
        $request->validate([
            'riwayat_id' => 'required',
            'jabatan_id' => 'required',
            'satuan_kerja_id' => 'required',
            'tmt_jabatan' => 'required|date',
        ]);

        try {
            $riwayat = RiwayatJabatan::findOrFail($request->riwayat_id);
            $riwayat->update([
                'jabatan_id' => $request->jabatan_id,
                'satuan_kerja_id' => $request->satuan_kerja_id,
                'unit_kerja_id' => $request->unit_kerja_id,
                'tmt_jabatan' => $request->tmt_jabatan,
                'tmt_satker' => $request->tmt_satker,
                'no_sk' => $request->no_sk,
            ]);

            return back()->with('success', 'Data riwayat berhasil dikoreksi!');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal mengoreksi data: ' . $e->getMessage());
        }
    }
}
