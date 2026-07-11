<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory; // Menggunakan library bawaan PhpSpreadsheet
use PhpOffice\PhpSpreadsheet\Shared\Date; // Untuk helper konversi tanggal Excel
use Carbon\Carbon;

// Import semua Model
use App\Models\Golongan;
use App\Models\Pendidikan;
use App\Models\Jurusan;
use App\Models\SatuanKerja;
use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\RiwayatJabatan;
use App\Models\User;

class ImportController extends Controller
{
    public function index()
    {
        return view('import.index', [
            'title' => 'Import Pegawai',
        ]);
    }

    public function importExcel(Request $request)
    {
        // Validasi file yang diunggah
        $request->validate([
            'file_excel' => 'required|mimes:xlsx,xls,csv'
        ]);

        try {
            // Memulai transaksi database agar aman dari parsial insert
            DB::beginTransaction();

            // Memuat file Excel menggunakan IOFactory PhpSpreadsheet
            $filepath = $request->file('file_excel')->getPathname();
            $spreadsheet = IOFactory::load($filepath);

            // Mengambil data dari Sheet pertama (index 0) dan mengubahnya menjadi array
            $worksheet = $spreadsheet->getSheet(0);
            $dataExcel = $worksheet->toArray();

            foreach ($dataExcel as $index => $row) {
                // Lewati baris pertama (Header Excel)
                if ($index == 0) continue;

                // Mapping index kolom dari file Excel
                // Gunakan trim() untuk mencegah spasi tersembunyi
                $nip = isset($row[1]) ? trim($row[1]) : null;
                if (!$nip) continue; // Abaikan jika NIP kosong

                $nama          = trim($row[2] ?? '');
                $tempatLahir   = trim($row[3] ?? '-');
                $alamat        = trim($row[4] ?? '-');
                $tanggalLahir  = $this->formatTanggal($row[5]);
                $jk            = trim($row[6] ?? 'L');
                $namaGolongan  = trim($row[7] ?? '');
                $pangkat       = trim($row[8] ?? '-');
                $eselon        = trim($row[9] ?? '');
                $jenisPegawai  = trim($row[10] ?? 'PNS');
                $namaJabatan   = trim($row[11] ?? '');
                $jenisJabatan  = trim($row[12] ?? 'JFU');
                $tmtSatker     = $this->formatTanggal($row[13]);
                $tmtJabatan    = $this->formatTanggal($row[14]);
                $agama         = trim($row[15] ?? '-');
                $tingkatPddk   = trim($row[16] ?? '');
                $namaJurusan   = trim($row[17] ?? '');
                // $unitKerja     = trim($row[18] ?? '');
                $namaSatker    = trim($row[19] ?? '');
                $noHp          = trim($row[20] ?? '');

                // 1. Cek & Simpan Master Golongan
                $golongan = null;
                if ($namaGolongan) {
                    $golongan = Golongan::firstOrCreate(
                        ['nama_golongan' => $namaGolongan],
                        ['pangkat' => $pangkat]
                    );
                }

                // 2. Cek & Simpan Master Pendidikan
                $pendidikan = null;
                if ($tingkatPddk) {
                    $pendidikan = Pendidikan::firstOrCreate(['tingkat' => $tingkatPddk]);
                }

                // 3. Cek & Simpan Master Jurusan
                $jurusan = null;
                if ($namaJurusan) {
                    $jurusan = Jurusan::firstOrCreate(['nama_jurusan' => $namaJurusan]);
                }

                // 4. Cek & Simpan Master Satuan Kerja
                $satker = null;
                if ($namaSatker) {
                    $satker = SatuanKerja::firstOrCreate(
                        ['nama_satker' => $namaSatker],
                        ['zona' => 'A'] // Set default zona A
                    );
                }

                // 5. Cek & Simpan Master Jabatan
                $jabatan = null;
                if ($namaJabatan) {
                    $jabatan = Jabatan::firstOrCreate(
                        ['nama_jabatan' => $namaJabatan],
                        [
                            'jenis_jabatan' => $jenisJabatan,
                            'eselon' => $eselon ?: null // Ubah string kosong jadi null
                        ]
                    );
                }

                // 6. Simpan Biodata Pegawai
                $pegawai = Pegawai::updateOrCreate(
                    ['nip' => $nip], // Cek duplikasi berdasarkan NIP
                    [
                        'nama'          => $nama,
                        'tempat_lahir'  => $tempatLahir,
                        'tanggal_lahir' => $tanggalLahir,
                        'jenis_kelamin' => $jk,
                        'agama'         => $agama,
                        'alamat'        => $alamat,
                        'no_hp'         => $noHp,
                        'jenis_pegawai' => $jenisPegawai,
                        'golongan_id'   => $golongan ? $golongan->id : null,
                        'pendidikan_id' => $pendidikan ? $pendidikan->id : null,
                        'jurusan_id'    => $jurusan ? $jurusan->id : null,
                    ]
                );

                // TANGKAP TEKS DARI EXCEL
                $namaUnitKerja = trim($row[18] ?? ''); // Sesuaikan index kolomnya

                // 1. CEK & SIMPAN KE MASTER UNIT KERJA
                $unitKerja = null;
                if (!empty($namaUnitKerja)) {
                    $unitKerja = \App\Models\UnitKerja::firstOrCreate(
                        ['nama_unit' => $namaUnitKerja]
                    );
                }

                // 7. Simpan Riwayat Jabatan Aktif
                if ($jabatan && $satker) {
                    RiwayatJabatan::updateOrCreate(
                        [
                            'pegawai_id'      => $pegawai->id,
                            'jabatan_id'      => $jabatan->id,
                            'satuan_kerja_id' => $satker->id,
                            'tmt_jabatan'     => $tmtJabatan,
                            'tmt_satker'      => $tmtSatker,
                        ],
                        [
                            'unit_kerja_id' => $unitKerja ? $unitKerja->id : null,
                            'is_active'  => true,
                        ]
                    );
                }

                // 8. Buat Akun User (Opsional: NIP sebagai username, 'bpn12345' sebagai password)
                // User::firstOrCreate(
                //     ['username' => $nip],
                //     [
                //         'pegawai_id' => $pegawai->id,
                //         'password'   => Hash::make('bpn12345'),
                //         'role'       => 'Pegawai'
                //     ]
                // );
            }

            // Jika semua baris berhasil, permanenkan data ke MySQL
            DB::commit();
            return back()->with('success', 'Import data pegawai menggunakan PhpSpreadsheet berhasil diselesaikan!');
        } catch (\Exception $e) {
            // Jika ada error, batalkan semua proses insert sebelumnya
            DB::rollBack();
            return back()->with('error', 'Gagal import data. Error: ' . $e->getMessage());
        }
    }


    public function importRiwayatLama(Request $request)
    {
        // Validasi file yang diunggah
        $request->validate([
            'file_riwayat' => 'required|mimes:xlsx,xls,csv'
        ]);

        try {
            DB::beginTransaction();

            // Memuat file Excel menggunakan PhpSpreadsheet
            $filepath = $request->file('file_riwayat')->getPathname();
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filepath);
            $worksheet = $spreadsheet->getSheet(0);
            $dataExcel = $worksheet->toArray();

            // Siapkan counter untuk laporan hasil
            $berhasil = 0;
            $dilewati = 0;

            foreach ($dataExcel as $index => $row) {
                // Lewati baris pertama (Header: NO, NIP, Nama, Riwayat Jabatan)
                if ($index == 0) continue;

                $nip = trim($row[1] ?? '');
                $teksRiwayat = trim($row[3] ?? '');

                // Abaikan jika NIP atau teks riwayat kosong
                if (!$nip || empty($teksRiwayat)) continue;

                // Pastikan NIP tersebut sudah ada di tabel pegawai utama
                $pegawai = \App\Models\Pegawai::where('nip', $nip)->first();

                if ($pegawai) {
                    // 1. Pecah teks riwayat berdasarkan enter (\n, \r, atau \r\n)
                    $listRiwayat = preg_split('/\r\n|\r|\n/', $teksRiwayat);

                    foreach ($listRiwayat as $barisMutasi) {
                        // 2. Pecah setiap baris berdasarkan " - "
                        $komponen = explode(" - ", $barisMutasi);

                        // Validasi format: minimal harus ada Jabatan, Satker, dan TMT
                        if (count($komponen) >= 3) {
                            $namaJabatan = trim($komponen[0]);
                            $namaSatker  = trim($komponen[1]);
                            $tmtMentah   = trim($komponen[2]);

                            // 3. Parsing Tanggal secara aman
                            try {
                                if (is_numeric($tmtMentah)) {
                                    // Jika formatnya angka seri kalender Excel
                                    $tmtFormat = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($tmtMentah)->format('Y-m-d');
                                } else {
                                    // Jika formatnya teks (01/03/2019 atau 01-03-2019)
                                    $tmtFormat = \Carbon\Carbon::parse($tmtMentah)->format('Y-m-d');
                                }
                            } catch (\Exception $e) {
                                // Jika tanggal benar-benar hancur/tidak terbaca, catat sebagai dilewati
                                $dilewati++;
                                continue;
                            }

                            // 4. Siapkan Data Master (Otomatis buat jika belum ada)
                            $jabatan = \App\Models\Jabatan::firstOrCreate(
                                ['nama_jabatan' => $namaJabatan],
                                ['jenis_jabatan' => 'JFU'] // Default jenis
                            );

                            $satker = \App\Models\SatuanKerja::firstOrCreate(
                                ['nama_satker' => $namaSatker],
                                ['zona' => 'A'] // Default zona
                            );

                            // 5. Cek Duplikasi Riwayat
                            $riwayatSudahAda = \App\Models\RiwayatJabatan::where('pegawai_id', $pegawai->id)
                                ->where('jabatan_id', $jabatan->id)
                                ->where('satuan_kerja_id', $satker->id)
                                ->where('tmt_jabatan', $tmtFormat)
                                ->exists();

                            // 6. Eksekusi Insert
                            if (!$riwayatSudahAda) {
                                \App\Models\RiwayatJabatan::create([
                                    'pegawai_id'      => $pegawai->id,
                                    'jabatan_id'      => $jabatan->id,
                                    'satuan_kerja_id' => $satker->id,
                                    'tmt_jabatan'     => $tmtFormat,
                                    'tmt_satker'      => $tmtFormat, // Format gabung menggunakan TMT yang sama
                                    'is_active'       => false,      // Mutlak diset false untuk histori lampau
                                ]);
                                $berhasil++;
                            } else {
                                $dilewati++;
                            }
                        }
                    }
                }
            }

            // Simpan semua data yang berhasil diproses ke database
            DB::commit();
            return back()->with('success', "Proses pembacaan selesai! $berhasil riwayat lampau ditambahkan, $dilewati baris dilewati (karena duplikat atau format tanggal rusak).");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses file riwayat: ' . $e->getMessage());
        }
    }


    /**
     * Helper Function: Mengonversi format tanggal
     */
    private function formatTanggal($nilaiTanggal)
    {
        if (empty($nilaiTanggal)) return null;

        try {
            // Jika Excel membaca tanggal sebagai angka seri (contoh: 45000)
            // Kita gunakan helper Date bawaan dari PhpSpreadsheet
            if (is_numeric($nilaiTanggal)) {
                return Date::excelToDateTimeObject($nilaiTanggal)->format('Y-m-d');
            }

            // Jika Excel membaca sebagai teks (contoh: "10-03-1974" atau "2025-01-22")
            return Carbon::parse($nilaiTanggal)->format('Y-m-d');
        } catch (\Exception $e) {
            return null; // Kembalikan null jika gagal di-parsing
        }
    }
}
