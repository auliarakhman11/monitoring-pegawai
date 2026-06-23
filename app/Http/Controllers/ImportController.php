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
                $unitKerja     = trim($row[18] ?? '');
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
                            'unit_kerja' => $unitKerja ?: null,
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
