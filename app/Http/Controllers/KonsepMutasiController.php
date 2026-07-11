<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\KonsepMutasi;
use App\Models\DetailKonsepMutasi;
use App\Models\SatuanKerja;
use App\Models\UnitKerja;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class KonsepMutasiController extends Controller
{
    // Menampilkan daftar Draf Konsep Mutasi (Opsi A, Opsi B, dst)
    public function index()
    {
        $konsep = KonsepMutasi::orderBy('created_at', 'desc')->get();
        $title = 'Konsep Mutasi';
        return view('konsep_mutasi.index', compact('konsep', 'title'));
    }

    // Menyimpan Judul Draf Baru
    public function store(Request $request)
    {
        $request->validate(['judul_konsep' => 'required']);
        $konsep = KonsepMutasi::create([
            'judul_konsep' => $request->judul_konsep,
            'status' => 'Draft'
        ]);

        // Langsung arahkan ke halaman Workspace setelah draf dibuat
        return redirect()->route('konsep.workspace', $konsep->id);
    }

    // Halaman Ruang Kerja Utama (Workspace)
    public function workspace(Request $request, $id)
    {
        $konsep = KonsepMutasi::findOrFail($id);

        // Menyiapkan data master untuk dirender ke dalam Select (Dropdown) di tabel
        $satkerList = SatuanKerja::all();
        $unitList = UnitKerja::all();

        // Jika request dari AJAX DataTables
        if ($request->ajax()) {
            $data = DetailKonsepMutasi::with(['pegawai', 'satuanKerjaTujuan', 'unitKerjaTujuan'])
                ->where('konsep_mutasi_id', $id)
                ->orderBy('urutan', 'asc'); // Urutan ini sangat penting untuk Drag & Drop

            return DataTables::of($data)
                // GANTI MENJADI INI
                ->addColumn('urutan', function ($row) {
                    return $row->urutan;
                })
                ->addColumn('pegawai_info', function ($row) {
                    // Menampilkan asal jabatan saat ini di bawah nama
                    $asal = $row->pegawai->jabatanAktif->satuanKerja->nama_satker ?? 'Belum ada Satker';
                    return '<b>' . $row->pegawai->nama . '</b><br><small class="text-muted">' . $row->pegawai->nip . '<br>Asal: ' . $asal . '</small>';
                })

                // --- AWAL PENAMBAHAN KOLOM DETAIL PEGAWAI ---

                ->addColumn('jenis_kelamin', function ($row) {
                    // Sesuaikan dengan nama field jenis kelamin di tabel pegawai Anda (misal: L/P atau Pria/Wanita)
                    return $row->pegawai->jenis_kelamin ?? '-';
                })
                ->addColumn('golongan', function ($row) {
                    $gol = $row->pegawai->golongan;
                    // Menggabungkan Nama Golongan dan Pangkat (Contoh: "III/a - Penata Muda")
                    return $gol ? $gol->nama_golongan : '-';
                })
                ->addColumn('jabatan_asal', function ($row) {
                    // Mengambil nama jabatan dari relasi jabatanAktif
                    return $row->pegawai->jabatanAktif->jabatan->nama_jabatan ?? '-';
                })
                ->addColumn('tmt_satker', function ($row) {
                    $tmt = $row->pegawai->jabatanAktif->tmt_satker ?? null;
                    return $tmt ? \Carbon\Carbon::parse($tmt)->format('d-m-Y') : '-';
                })
                ->addColumn('masa_kerja', function ($row) {
                    $tmt = $row->pegawai->jabatanAktif->tmt_satker ?? null;
                    if ($tmt) {
                        $tanggalTmt = \Carbon\Carbon::parse($tmt);
                        $sekarang = \Carbon\Carbon::now();

                        // Menghitung selisih tahun dan bulan
                        $selisih = $tanggalTmt->diff($sekarang);

                        $teksMasaKerja = '';
                        if ($selisih->y > 0) $teksMasaKerja .= $selisih->y . ' Thn ';
                        if ($selisih->m > 0) $teksMasaKerja .= $selisih->m . ' Bln';

                        // Jika kurang dari 1 bulan
                        if (empty($teksMasaKerja)) $teksMasaKerja = $selisih->d . ' Hari';

                        return trim($teksMasaKerja);
                    }
                    return '-';
                })

                // --- AKHIR PENAMBAHAN KOLOM DETAIL PEGAWAI ---

                ->addColumn('satker_tujuan', function ($row) {
                    return $row->satuanKerjaTujuan->nama_satker ?? '-';
                })
                ->addColumn('unit_kerja_tujuan', function ($row) {
                    return $row->unitKerjaTujuan->nama_unit ?? '-';
                })
                ->addColumn('keterangan', function ($row) {
                    return $row->keterangan ?? '-';
                })
                ->addColumn('warna_teks', function ($row) {
                    $warnas = [
                        '' => 'Default (Putih)',
                        'table-danger' => 'Merah',
                        'table-warning' => 'Kuning',
                        'table-success' => 'Hijau',
                        'table-info' => 'Biru'
                    ];
                    return $warnas[$row->warna] ?? '-';
                })
                ->addColumn('aksi', function ($row) {
                    // Tombol Edit memuat data-data saat ini untuk dilempar ke Modal
                    return '
                        <button class="btn btn-warning btn-sm btn-edit" 
                            data-id="' . $row->id . '" 
                            data-satker="' . $row->satuan_kerja_id . '" 
                            data-unit="' . $row->unit_kerja_id . '" 
                            data-ket="' . $row->keterangan . '" 
                            data-warna="' . $row->warna . '" 
                            title="Edit Tujuan Mutasi"><i class="fas fa-edit"></i></button>
                            
                        <button class="btn btn-danger btn-sm btn-hapus" data-id="' . $row->id . '" title="Keluarkan"><i class="fas fa-times"></i></button>
                    ';
                })

                // --- TAMBAHKAN LOGIKA PENCARIAN UNTUK KOLOM TUJUAN ---
                ->filterColumn('satker_tujuan', function ($query, $keyword) {
                    $query->whereHas('satuanKerjaTujuan', function ($q) use ($keyword) {
                        $q->where('nama_satker', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('unit_kerja_tujuan', function ($query, $keyword) {
                    $query->whereHas('unitKerjaTujuan', function ($q) use ($keyword) {
                        $q->where('nama_unit', 'like', "%{$keyword}%");
                    });
                })

                ->filterColumn('keterangan', function ($query, $keyword) {
                    $query->where('keterangan', 'like', "%{$keyword}%");
                })

                ->filterColumn('warna_teks', function ($query, $keyword) {
                    $mapWarna = [
                        'merah'  => 'table-danger',
                        'kuning' => 'table-warning',
                        'hijau'  => 'table-success',
                        'biru'   => 'table-info',
                        'putih'  => ''
                    ];

                    // Cari kode CSS yang sesuai dengan keyword
                    foreach ($mapWarna as $teks => $kode) {
                        if (str_contains(strtolower($keyword), $teks)) {
                            $query->where('warna', $kode);
                        }
                    }
                })

                // Keterangan dan Warna tidak perlu filterColumn khusus karena ada di tabel utama

                // --- TAMBAHKAN FILTER COLUMN DI SINI ---
                // 1. Pencarian untuk Nama dan NIP
                ->filterColumn('pegawai_info', function ($query, $keyword) {
                    $query->whereHas('pegawai', function ($q) use ($keyword) {
                        $q->where('nama', 'like', "%{$keyword}%")
                            ->orWhere('nip', 'like', "%{$keyword}%");
                    });
                })
                // 2. Pencarian untuk Jenis Kelamin
                ->filterColumn('jenis_kelamin', function ($query, $keyword) {
                    $query->whereHas('pegawai', function ($q) use ($keyword) {
                        $q->where('jenis_kelamin', 'like', "%{$keyword}%");
                    });
                })
                // 3. Pencarian untuk Golongan dan Pangkat
                ->filterColumn('golongan', function ($query, $keyword) {
                    $query->whereHas('pegawai.golongan', function ($q) use ($keyword) {
                        $q->where('nama_golongan', 'like', "%{$keyword}%")
                            ->orWhere('pangkat', 'like', "%{$keyword}%");
                    });
                })
                // 4. Pencarian untuk Jabatan Asal
                ->filterColumn('jabatan_asal', function ($query, $keyword) {
                    $query->whereHas('pegawai.jabatanAktif.jabatan', function ($q) use ($keyword) {
                        $q->where('nama_jabatan', 'like', "%{$keyword}%");
                    });
                })
                // ---------------------------------------

                ->rawColumns(['pegawai_info', 'satker_tujuan', 'unit_kerja_tujuan', 'keterangan', 'warna_dropdown', 'aksi'])
                ->make(true);
        }

        $pegawaiList = \App\Models\Pegawai::all();

        $title = 'Workspace Mutasi';

        return view('konsep_mutasi.workspace', compact('konsep', 'satkerList', 'unitList', 'pegawaiList', 'title'));
    }

    // ====================================================================
    // FUNGSI AJAX / BACKEND UNTUK WORKSPACE KONSEP MUTASI
    // ====================================================================

    /**
     * 1. Menambahkan Pegawai ke dalam Draf Mutasi
     */
    public function addPegawai(Request $request)
    {
        $request->validate([
            'konsep_mutasi_id' => 'required',
            'pegawai_id' => 'required'
        ]);

        // Cek apakah pegawai sudah ada di draf ini agar tidak ganda
        $sudahAda = DetailKonsepMutasi::where('konsep_mutasi_id', $request->konsep_mutasi_id)
            ->where('pegawai_id', $request->pegawai_id)
            ->exists();

        if ($sudahAda) {
            return response()->json(['status' => 'error', 'message' => 'Pegawai ini sudah ada di dalam draf!'], 400);
        }

        // Cari data pegawai beserta jabatan aktifnya saat ini sebagai nilai default/awal
        $pegawai = \App\Models\Pegawai::with('jabatanAktif')->findOrFail($request->pegawai_id);

        // Dapatkan urutan terakhir di tabel draf ini, lalu tambah 1 (agar data baru selalu di paling bawah)
        $urutanTerakhir = DetailKonsepMutasi::where('konsep_mutasi_id', $request->konsep_mutasi_id)->max('urutan') ?? 0;

        DetailKonsepMutasi::create([
            'konsep_mutasi_id' => $request->konsep_mutasi_id,
            'pegawai_id'       => $request->pegawai_id,
            // Secara default, set satker dan jabatan sama dengan yang sekarang (sebelum diubah di workspace)
            'satuan_kerja_id'  => $pegawai->jabatanAktif->satuan_kerja_id ?? null,
            'unit_kerja_id'    => $pegawai->jabatanAktif->unit_kerja_id ?? null,
            'jabatan_id'       => $pegawai->jabatanAktif->jabatan_id ?? null,
            'urutan'           => $urutanTerakhir + 1,
        ]);

        return response()->json(['status' => 'success', 'message' => 'Pegawai berhasil ditambahkan ke draf.']);
    }

    /**
     * 2. Menyimpan Perubahan Inline (Ganti Satker, Seksi, Warna, Keterangan)
     */
    public function updateInline(Request $request)
    {
        // field = nama kolom yang diubah, value = nilai barunya
        $request->validate([
            'id' => 'required',
            'field' => 'required',
        ]);

        // Fitur keamanan (Whitelist): Pastikan hanya kolom ini yang bisa diubah via AJAX
        $allowedFields = ['satuan_kerja_id', 'unit_kerja_id', 'jabatan_id', 'keterangan', 'warna'];

        if (!in_array($request->field, $allowedFields)) {
            return response()->json(['status' => 'error', 'message' => 'Aksi tidak diizinkan!'], 403);
        }

        try {
            $detail = DetailKonsepMutasi::findOrFail($request->id);
            $detail->update([
                $request->field => $request->value
            ]);

            return response()->json(['status' => 'success', 'message' => 'Data berhasil diubah.']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * 3. Menyimpan Posisi Urutan Drag & Drop (Row Reorder)
     */
    public function reorder(Request $request)
    {
        $dataReorder = $request->data; // Ini array berisi [{id: 1, urutan_baru: 2}, ...]

        if (empty($dataReorder)) {
            return response()->json(['status' => 'warning', 'message' => 'Tidak ada perubahan urutan.']);
        }

        try {
            // Gunakan Transaction agar jika 1 gagal, gagal semua (data urutan tidak berantakan)
            DB::beginTransaction();

            foreach ($dataReorder as $item) {
                DetailKonsepMutasi::where('id', $item['id'])->update(['urutan' => $item['urutan_baru']]);
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Urutan berhasil diperbarui.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Gagal mengubah urutan: ' . $e->getMessage()], 500);
        }
    }

    /**
     * 4. Menghapus Pegawai dari Draf Mutasi
     */
    public function destroyDetail($id)
    {
        try {
            $detail = DetailKonsepMutasi::findOrFail($id);
            $detail->delete();

            return response()->json(['status' => 'success', 'message' => 'Pegawai dikeluarkan dari draf.']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Gagal menghapus data.'], 500);
        }
    }

    public function dashboard($id)
    {
        $konsep = KonsepMutasi::findOrFail($id);

        // 1. Ambil Data Pegawai Aktual Saat Ini (Eksisting)
        $pegawaiAktif = \App\Models\Pegawai::whereHas('jabatanAktif')
            ->with(['jabatanAktif.satuanKerja', 'jabatanAktif.unitKerja', 'jabatanAktif.jabatan'])
            ->get();

        // 2. Ambil Data Draf Konsep Mutasi yang sedang dibuka
        $drafMutasi = DetailKonsepMutasi::with(['satuanKerjaTujuan', 'unitKerjaTujuan', 'jabatanTujuan'])
            ->where('konsep_mutasi_id', $id)
            ->get();

        // 3. Inisialisasi Array Proyeksi Kosong
        $proyeksi = [];

        // FASE 1: Memasukkan Kondisi Eksisting ke dalam Array
        foreach ($pegawaiAktif as $p) {
            $satker = $p->jabatanAktif->satuanKerja->nama_satker ?? 'Tanpa Satuan Kerja';
            $seksi = $p->jabatanAktif->unitKerja->nama_unit ?? 'Tanpa Unit/Seksi';

            $jenisJabatan = $p->jabatanAktif->jabatan->jenis_jabatan ?? 'JFU';
            $namaJabatan = $p->jabatanAktif->jabatan->nama_jabatan ?? 'Umum';

            // Logika Grouping: JFU & Struktural disatukan, JFT dipisah
            if (in_array($jenisJabatan, ['JFU', 'Struktural'])) {
                $groupKey = 'JFU & Struktural';
            } else {
                $groupKey = 'JFT - ' . $namaJabatan;
            }

            if (!isset($proyeksi[$satker][$seksi][$groupKey])) {
                $proyeksi[$satker][$seksi][$groupKey] = [
                    'eksisting' => 0,
                    'keluar' => 0,
                    'masuk' => 0,
                    'total_proyeksi' => 0
                ];
            }
            $proyeksi[$satker][$seksi][$groupKey]['eksisting']++;
            $proyeksi[$satker][$seksi][$groupKey]['total_proyeksi']++;
        }

        // FASE 2: Menerapkan Efek Mutasi (Masuk / Keluar) dari Draf
        foreach ($drafMutasi as $d) {
            $p = $pegawaiAktif->where('id', $d->pegawai_id)->first();
            if (!$p) continue; // Lewati jika data pegawai tidak valid

            // A. PENGURANGAN PEGAWAI DI TEMPAT ASAL
            $satkerAsal = $p->jabatanAktif->satuanKerja->nama_satker ?? 'Tanpa Satuan Kerja';
            $seksiAsal = $p->jabatanAktif->unitKerja->nama_unit ?? 'Tanpa Unit/Seksi';
            $jenisAsal = $p->jabatanAktif->jabatan->jenis_jabatan ?? 'JFU';
            $jabatanAsal = $p->jabatanAktif->jabatan->nama_jabatan ?? 'Umum';

            $groupKeyAsal = in_array($jenisAsal, ['JFU', 'Struktural']) ? 'JFU & Struktural' : 'JFT - ' . $jabatanAsal;

            if (isset($proyeksi[$satkerAsal][$seksiAsal][$groupKeyAsal])) {
                $proyeksi[$satkerAsal][$seksiAsal][$groupKeyAsal]['keluar']++;
                $proyeksi[$satkerAsal][$seksiAsal][$groupKeyAsal]['total_proyeksi']--;
            }

            // B. PENAMBAHAN PEGAWAI DI TEMPAT TUJUAN
            $satkerTujuan = $d->satuanKerjaTujuan->nama_satker ?? 'Tujuan Belum Diisi';
            $seksiTujuan = $d->unitKerjaTujuan->nama_unit ?? 'Tujuan Belum Diisi';

            // Jika jabatan tujuan tidak diubah di draf, asumsikan jabatannya tetap seperti semula
            $jenisTujuan = $d->jabatanTujuan->jenis_jabatan ?? $jenisAsal;
            $jabatanTujuan = $d->jabatanTujuan->nama_jabatan ?? $jabatanAsal;

            $groupKeyTujuan = in_array($jenisTujuan, ['JFU', 'Struktural']) ? 'JFU & Struktural' : 'JFT - ' . $jabatanTujuan;

            if (!isset($proyeksi[$satkerTujuan][$seksiTujuan][$groupKeyTujuan])) {
                $proyeksi[$satkerTujuan][$seksiTujuan][$groupKeyTujuan] = [
                    'eksisting' => 0,
                    'keluar' => 0,
                    'masuk' => 0,
                    'total_proyeksi' => 0
                ];
            }
            $proyeksi[$satkerTujuan][$seksiTujuan][$groupKeyTujuan]['masuk']++;
            $proyeksi[$satkerTujuan][$seksiTujuan][$groupKeyTujuan]['total_proyeksi']++;
        }

        // --- AWAL PENAMBAHAN UNTUK GRAFIK CHART.JS ---

        // 1. Ambil kamus pemetaan (mapping) dari database: ['Nama Panjang' => 'Singkatan']
        $mappingSingkatan = \App\Models\SatuanKerja::pluck('singkatan', 'nama_satker')->toArray();

        $chartData = [
            'labels' => [],      // Menyimpan nama-nama Satker
            'eksisting' => [],   // Menyimpan total eksisting per Satker
            'proyeksi' => []     // Menyimpan total proyeksi akhir per Satker
        ];

        foreach ($proyeksi as $satker => $seksiList) {

            // KUNCI PERUBAHAN: 
            // Cek apakah nama satker ini punya singkatan di database. 
            // Jika ada, gunakan singkatan. Jika tidak/kosong, tetap gunakan nama panjangnya.
            $labelGrafik = $mappingSingkatan[$satker] ?? $satker;

            $chartData['labels'][] = $labelGrafik;

            $totEksisting = 0;
            $totProyeksi = 0;

            foreach ($seksiList as $seksi => $jabatanGroups) {
                foreach ($jabatanGroups as $jabatan => $data) {
                    $totEksisting += $data['eksisting'];
                    $totProyeksi += $data['total_proyeksi'];
                }
            }

            $chartData['eksisting'][] = $totEksisting;
            $chartData['proyeksi'][] = $totProyeksi;
        }
        // --- AKHIR PENAMBAHAN UNTUK GRAFIK ---

        return view('konsep_mutasi._dashboard_partial', compact('konsep', 'proyeksi', 'chartData'));
    }

    public function updateModal(Request $request)
    {
        $request->validate(['id' => 'required']);

        try {
            $detail = DetailKonsepMutasi::findOrFail($request->id);
            $detail->update([
                'satuan_kerja_id' => $request->satuan_kerja_id,
                'unit_kerja_id'   => $request->unit_kerja_id,
                'keterangan'      => $request->keterangan,
                'warna'           => $request->warna,
            ]);

            return response()->json(['status' => 'success', 'message' => 'Data tujuan mutasi berhasil diperbarui.']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
}
