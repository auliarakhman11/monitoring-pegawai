@extends('template.master')

@section('content')
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <h1 class="m-0">Detail & Histori Jabatan</h1>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">

                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                <div class="card card-primary card-outline">
                    <div class="card-body">
                        <h5><b>{{ $pegawai->nama }}</b> (NIP: {{ $pegawai->nip }})</h5>
                        <p class="text-muted m-0">Pangkat/Golongan: {{ $pegawai->golongan->pangkat ?? '-' }}
                            ({{ $pegawai->golongan->nama_golongan ?? '-' }})</p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Histori Penempatan & Jabatan</h3>
                        <div class="card-tools">
                            <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalMutasi">
                                <i class="fas fa-plus"></i> Mutasi / Promosi Baru
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th>TMT Jabatan</th>
                                    <th>Jabatan</th>
                                    <th>Satuan Kerja</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($pegawai->riwayatJabatan as $riwayat)
                                    <tr>
                                        <td>{{ $riwayat->tmt_jabatan->format('d-m-Y') }}</td>
                                        <td>{{ $riwayat->jabatan->nama_jabatan ?? '-' }}</td>
                                        <td>{{ $riwayat->satuanKerja->nama_satker ?? '-' }} <br>
                                            <small>{{ $riwayat->unitKerja->nama_unit ?? '-' }}</small>
                                        </td>
                                        <td>
                                            @if ($riwayat->is_active)
                                                <span class="badge badge-success">Aktif</span>
                                            @else
                                                <span class="badge badge-secondary">Histori</span>
                                            @endif
                                        </td>
                                        <td>
                                            <button class="btn btn-warning btn-sm btn-koreksi" data-id="{{ $riwayat->id }}"
                                                data-jabatan="{{ $riwayat->jabatan_id }}"
                                                data-satker="{{ $riwayat->satuan_kerja_id }}"
                                                data-unit="{{ $riwayat->unitKerja->id ?? '' }}"
                                                data-tmtjabatan="{{ $riwayat->tmt_jabatan->format('Y-m-d') }}"
                                                data-tmtsatker="{{ $riwayat->tmt_satker->format('Y-m-d') }}"
                                                data-sk="{{ $riwayat->no_sk }}" data-toggle="modal"
                                                data-target="#modalKoreksi">
                                                <i class="fas fa-edit"></i> Koreksi
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </section>
    </div>



    <div class="modal fade" id="modalMutasi" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <form action="{{ route('pegawai.mutasi') }}" method="POST">
                @csrf
                <input type="hidden" name="pegawai_id" value="{{ $pegawai->id }}">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title">Input Mutasi / Promosi Baru</h5>
                        <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>Jabatan Baru</label>
                                <select name="jabatan_id" class="form-control select2bs4" required>
                                    <option value="">- Pilih Jabatan -</option>
                                    @foreach ($jabatan as $j)
                                        <option value="{{ $j->id }}">{{ $j->nama_jabatan }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Satuan Kerja (Penempatan)</label>
                                <select name="satuan_kerja_id" class="form-control select2bs4" required>
                                    <option value="">- Pilih Satker -</option>
                                    @foreach ($satker as $s)
                                        <option value="{{ $s->id }}">{{ $s->nama_satker }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6 form-group">
                                <label>Unit Kerja</label>
                                <select name="unit_kerja_id" class="form-control select2bs4" required>
                                    <option value="">- Pilih unit kerja -</option>
                                    @foreach ($unitKerja as $u)
                                        <option value="{{ $u->id }}">{{ $u->nama_unit }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6 form-group">
                                <label>Nomor SK (Opsional)</label>
                                <input type="text" name="no_sk" class="form-control">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>TMT Jabatan</label>
                                <input type="date" name="tmt_jabatan" class="form-control" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>TMT Satuan Kerja</label>
                                <input type="date" name="tmt_satker" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Mutasi</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="modalKoreksi" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <form action="{{ route('pegawai.koreksi') }}" method="POST">
                @csrf
                <input type="hidden" name="riwayat_id" id="edit_riwayat_id">
                <div class="modal-content">
                    <div class="modal-header bg-warning">
                        <h5 class="modal-title">Koreksi Data Riwayat</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> Gunakan form ini hanya untuk memperbaiki kesalahan input.
                        </div>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>Jabatan</label>
                                <select name="jabatan_id" id="edit_jabatan" class="form-control select2bs4" required>
                                    @foreach ($jabatan as $j)
                                        <option value="{{ $j->id }}">{{ $j->nama_jabatan }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Satuan Kerja</label>
                                <select name="satuan_kerja_id" id="edit_satker" class="form-control select2bs4" required>
                                    @foreach ($satker as $s)
                                        <option value="{{ $s->id }}">{{ $s->nama_satker }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Unit Kerja</label>
                                <select name="unit_kerja_id" id="edit_unit_kerja" class="form-control select2bs4"
                                    required>
                                    @foreach ($unitKerja as $u)
                                        <option value="{{ $u->id }}">{{ $u->nama_unit }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Nomor SK</label>
                                <input type="text" name="no_sk" id="edit_sk" class="form-control">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>TMT Jabatan</label>
                                <input type="date" name="tmt_jabatan" id="edit_tmtjabatan" class="form-control"
                                    required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>TMT Satuan Kerja</label>
                                <input type="date" name="tmt_satker" id="edit_tmtsatker" class="form-control"
                                    required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning">Update Koreksi</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {

            // 1. INISIALISASI SELECT2 UNTUK MODAL MUTASI
            // Menggunakan dropdownParent agar kotak pencarian bisa diketik
            $('#modalMutasi select[name="jabatan_id"]').select2({
                theme: 'bootstrap4',
                placeholder: '- Pilih Jabatan -',
                dropdownParent: $('#modalMutasi')
            });

            $('#modalMutasi select[name="satuan_kerja_id"]').select2({
                theme: 'bootstrap4',
                placeholder: '- Pilih Satker -',
                dropdownParent: $('#modalMutasi')
            });

            // 2. INISIALISASI SELECT2 UNTUK MODAL KOREKSI
            // Parent-nya diarahkan ke #modalKoreksi
            $('#edit_jabatan').select2({
                theme: 'bootstrap4',
                placeholder: '- Pilih Jabatan -',
                dropdownParent: $('#modalKoreksi')
            });

            $('#edit_satker').select2({
                theme: 'bootstrap4',
                placeholder: '- Pilih Satker -',
                dropdownParent: $('#modalKoreksi')
            });

            $('#edit_unit_kerja').select2({
                theme: 'bootstrap4',
                placeholder: '- Pilih Unit Kerja -',
                dropdownParent: $('#modalKoreksi')
            });

            // 3. LOGIKA UNTUK MENGISI DATA KE DALAM MODAL KOREKSI
            // Saat tombol "Koreksi" pada tabel diklik
            $('.btn-koreksi').click(function() {
                // Ambil data dari atribut data-* pada tombol yang diklik
                let id = $(this).data('id');
                let jabatan = $(this).data('jabatan');
                let satker = $(this).data('satker');
                let unit = $(this).data('unit');
                let tmtJabatan = $(this).data('tmtjabatan');
                let tmtSatker = $(this).data('tmtsatker');
                let sk = $(this).data('sk');

                // Masukkan data ke dalam input form biasa
                $('#edit_riwayat_id').val(id);
                $('#edit_unit').val(unit);
                $('#edit_tmtjabatan').val(tmtJabatan);
                $('#edit_tmtsatker').val(tmtSatker);
                $('#edit_sk').val(sk);

                // Masukkan data ke dalam Select2 dan trigger perubahan (wajib untuk Select2)
                $('#edit_jabatan').val(jabatan).trigger('change');
                $('#edit_satker').val(satker).trigger('change');
                $('#edit_unit_kerja').val(unit).trigger('change');

            });

            // 4. (Opsional) RESET FORM SAAT MODAL DITUTUP
            // Agar data tidak tertinggal saat modal ditutup lalu dibuka lagi
            $('#modalMutasi').on('hidden.bs.modal', function() {
                $(this).find('form')[0].reset();
                $('#modalMutasi select').val(null).trigger('change');
            });
        });
    </script>
@endsection
