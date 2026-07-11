@extends('template.master')

@section('css')
    <!-- DataTables Dasar -->
    {{-- <link rel="stylesheet" href="{{ asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}"> --}}
    <!-- Ekstensi DataTables untuk Drag & Drop dan Sticky Columns -->
    {{-- <link rel="stylesheet" href="https://cdn.datatables.net/rowreorder/1.2.8/css/rowReorder.bootstrap4.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/fixedcolumns/4.0.1/css/fixedColumns.bootstrap4.min.css"> --}}

    <!-- SweetAlert2 -->
    {{-- <link rel="stylesheet" href="{{ asset('plugins/sweetalert2-theme-bootstrap-4/bootstrap-4.min.css') }}"> --}}

    <style>
        /* Agar tabel terlihat rapi saat scroll horizontal */
        th,
        td {
            white-space: nowrap;
        }

        /* Memberi warna khusus pada row reorder */
        .dt-rowReorder-moving {
            outline: 2px dashed #007bff;
            opacity: 0.8;
        }
    </style>
@endsection

@section('content')
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <h1 class="m-0">Workspace Konsep Mutasi</h1>
                <p class="text-muted">Draf: <strong>{{ $konsep->judul_konsep }}</strong></p>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#modalTambahPegawai"><i
                                class="fas fa-user-plus"></i> Tambah Pegawai ke
                            Draf</button>
                        <div class="card-tools">
                            <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalDashboard"
                                id="btn-buka-dashboard"><i class="fas fa-chart-pie"></i> Buka Dashboard
                                Monitoring</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Tabel Workspace -->
                        <table id="tabel-workspace" class="table table-bordered table-striped nowrap" style="width: 100%;">
                            <thead class="bg-light">
                                <tr>
                                    <th width="5%">Urutan</th>
                                    <th width="20%">Pegawai (Drag to Reorder)</th>

                                    <!-- KOLOM BARU (Informasi Asal) -->
                                    <th width="5%">L/P</th>
                                    <th width="10%">Gol.</th>
                                    <th width="15%">Jabatan Asal</th>
                                    <th width="10%">TMT Satker</th>
                                    <th width="10%">Masa Kerja</th>

                                    <!-- KOLOM TUJUAN (Bisa Diedit) -->
                                    <th width="20%">Satker Tujuan (Ubah Inline)</th>
                                    <th width="20%">Unit Kerja / Seksi</th>
                                    <th width="15%">Keterangan</th>
                                    <th width="10%">Warna</th>
                                    <th width="5%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <!-- ================= MODAL TAMBAH PEGAWAI ================= -->
    <div class="modal fade" id="modalTambahPegawai" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success">
                    <h5 class="modal-title"><i class="fas fa-user-plus"></i> Tambah Pegawai ke Draf</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Pilih Pegawai</label>
                        <!-- Pastikan select2 diinisialisasi untuk dropdown ini -->
                        <select id="select_pegawai_baru" class="form-control select2" style="width: 100%;">
                            <option value="">- Cari Nama atau NIP -</option>
                            @foreach ($pegawaiList as $p)
                                <option value="{{ $p->id }}">{{ $p->nama }} ({{ $p->nip }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                    <button type="button" id="btn-simpan-pegawai" class="btn btn-success">Tambahkan</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ================= MODAL DASHBOARD MONITORING ================= -->
    <div class="modal fade" id="modalDashboard" tabindex="-1">
        <div class="modal-dialog modal-xl"> <!-- Ukuran ekstra lebar (xl) agar tabel tidak sesak -->
            <div class="modal-content">
                <div class="modal-header bg-primary">
                    <h5 class="modal-title text-white"><i class="fas fa-chart-pie"></i> Proyeksi Penataan Pegawai</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body" id="tempat-render-dashboard">
                    <!-- Data akan disuntikkan oleh AJAX ke sini -->
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="mt-2 text-muted">Menghitung kalkulasi mutasi...</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup Dashboard</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ================= MODAL EDIT TUJUAN MUTASI ================= -->
    <div class="modal fade" id="modalEditTujuan" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title text-dark"><i class="fas fa-edit"></i> Edit Tujuan Mutasi</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <form id="formEditTujuan">
                        <input type="hidden" id="edit_detail_id">

                        <div class="form-group">
                            <label>Satuan Kerja Tujuan</label>
                            <select id="edit_satker" class="form-control select2" style="width: 100%;">
                                <option value="">- Pilih Satker -</option>
                                @foreach ($satkerList as $s)
                                    <option value="{{ $s->id }}">{{ $s->nama_satker }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Unit Kerja / Seksi</label>
                            <select id="edit_unit" class="form-control select2" style="width: 100%;">
                                <option value="">- Pilih Seksi/Unit -</option>
                                @foreach ($unitList as $u)
                                    <option value="{{ $u->id }}">{{ $u->nama_unit }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Keterangan</label>
                            <input type="text" id="edit_keterangan" class="form-control"
                                placeholder="Alasan mutasi...">
                        </div>

                        <div class="form-group">
                            <label>Warna Baris</label>
                            <select id="edit_warna" class="form-control">
                                <option value="">Default (Putih)</option>
                                <option value="table-danger">Merah (Urgent)</option>
                                <option value="table-warning">Kuning (Tunda)</option>
                                <option value="table-success">Hijau (Promosi)</option>
                                <option value="table-info">Biru (Rotasi)</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="button" id="btn-simpan-edit" class="btn btn-primary"><i class="fas fa-save"></i>
                        Simpan Perubahan</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <!-- Ekstensi JS DataTables -->
    {{-- <script src="{{ asset('plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="https://cdn.datatables.net/rowreorder/1.2.8/js/dataTables.rowReorder.min.js"></script>
    <script src="https://cdn.datatables.net/fixedcolumns/4.0.1/js/dataTables.fixedColumns.min.js"></script>
    <script src="{{ asset('plugins/sweetalert2/sweetalert2.min.js') }}"></script> --}}

    <script src="https://cdn.jsdelivr.net/npm/chart.js@2.9.4/dist/Chart.min.js"></script>

    <script>
        $(document).ready(function() {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            var Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000
            });

            // Inisialisasi Select2 untuk Modal (dengan dropdownParent agar focus trap teratasi)
            $('#select_pegawai_baru').select2({
                theme: 'bootstrap4',
                dropdownParent: $('#modalTambahPegawai')
            });

            var table = $('#tabel-workspace').DataTable({
                processing: true,
                serverSide: true,
                scrollX: true,
                scrollY: "55vh",
                scrollCollapse: true,
                // fixedColumns: {
                //     leftColumns: 2
                // },
                rowReorder: {
                    dataSrc: 'urutan',
                    update: false
                },
                ajax: "{{ route('konsep.workspace', $konsep->id) }}",
                columns: [{
                        data: 'urutan',
                        name: 'urutan',
                        className: 'reorder text-center',
                        render: function(data, type, row) {
                            // Menambahkan ikon panah secara visual via JavaScript
                            if (type === 'display') {
                                return '<i class="fas fa-arrows-alt text-muted mr-2" style="cursor: grab;"></i> ' +
                                    data;
                            }
                            return data; // Sistem RowReorder tetap membaca angka aslinya
                        }
                    },
                    // PASTIKAN parameter 'name' SESUAI DENGAN FILTER COLUMN
                    {
                        data: 'pegawai_info',
                        name: 'pegawai_info'
                    },
                    {
                        data: 'jenis_kelamin',
                        name: 'jenis_kelamin',
                        className: 'text-center',
                        orderable: false
                    },
                    {
                        data: 'golongan',
                        name: 'golongan',
                        className: 'text-center',
                        orderable: false
                    },
                    {
                        data: 'jabatan_asal',
                        name: 'jabatan_asal',
                        orderable: false
                    },

                    // Kolom hasil perhitungan umur/waktu sebaiknya tetap dimatikan pencariannya
                    {
                        data: 'tmt_satker',
                        name: 'tmt_satker',
                        className: 'text-center',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'masa_kerja',
                        name: 'masa_kerja',
                        className: 'text-center font-weight-bold',
                        orderable: false,
                        searchable: false
                    },

                    // AKTIFKAN searchable DAN orderable PADA KOLOM TUJUAN
                    {
                        data: 'satker_tujuan',
                        name: 'satker_tujuan',
                        orderable: true,
                        searchable: true
                    },
                    {
                        data: 'unit_kerja_tujuan',
                        name: 'unit_kerja_tujuan',
                        orderable: true,
                        searchable: true
                    },
                    {
                        data: 'keterangan',
                        name: 'keterangan',
                        orderable: true,
                        searchable: true
                    },

                    // Gunakan 'warna_teks' yang baru kita buat
                    {
                        data: 'warna_teks',
                        name: 'warna',
                        orderable: true,
                        searchable: true,
                        className: 'text-center'
                    },

                    {
                        data: 'aksi',
                        name: 'aksi',
                        orderable: false,
                        searchable: false,
                        className: 'text-center'
                    }
                ],
                // FUNGSI INI MEWARNAI BARIS (TR) BERDASARKAN DATA KOLOM WARNA
                createdRow: function(row, data, dataIndex) {
                    if (data.warna) {
                        $(row).addClass(data.warna);
                        // Tambahkan baris ini sebagai pengaman ekstra untuk kolom sticky
                        $(row).children('td').addClass(data.warna);
                    }
                }
            });

            // Inisialisasi Select2 di Modal Edit
            $('#edit_satker, #edit_unit').select2({
                theme: 'bootstrap4',
                dropdownParent: $('#modalEditTujuan')
            });

            // MUNCULKAN MODAL SAAT TOMBOL EDIT DIKLIK
            $('#tabel-workspace').on('click', '.btn-edit', function() {
                // Tarik data dari atribut tombol
                let id = $(this).data('id');
                let satker = $(this).data('satker');
                let unit = $(this).data('unit');
                let ket = $(this).data('ket');
                let warna = $(this).data('warna');

                // Isi form di dalam modal
                $('#edit_detail_id').val(id);
                $('#edit_satker').val(satker).trigger('change');
                $('#edit_unit').val(unit).trigger('change');
                $('#edit_keterangan').val(ket);
                $('#edit_warna').val(warna);

                // Tampilkan modal
                $('#modalEditTujuan').modal('show');
            });

            // SIMPAN DATA DARI MODAL KE DATABASE
            $('#btn-simpan-edit').click(function() {
                let id = $('#edit_detail_id').val();

                // Animasi loading pada tombol
                $(this).html('<i class="fas fa-spinner fa-spin"></i> Menyimpan...').prop('disabled', true);

                $.post("{{ route('konsep.update_modal') }}", {
                    id: id,
                    satuan_kerja_id: $('#edit_satker').val(),
                    unit_kerja_id: $('#edit_unit').val(),
                    keterangan: $('#edit_keterangan').val(),
                    warna: $('#edit_warna').val()
                }).done(function(res) {
                    $('#modalEditTujuan').modal('hide');
                    Toast.fire({
                        icon: 'success',
                        title: res.message
                    });

                    // Reload tabel agar teks dan warna barunya tampil
                    table.ajax.reload(null, false);
                }).fail(function() {
                    Toast.fire({
                        icon: 'error',
                        title: 'Terjadi kesalahan sistem!'
                    });
                }).always(function() {
                    // Kembalikan tombol ke keadaan semula
                    $('#btn-simpan-edit').html('<i class="fas fa-save"></i> Simpan Perubahan').prop(
                        'disabled', false);
                });
            });

            // ================= EVENT DRAG & DROP =================
            table.on('row-reorder', function(e, diff, edit) {
                // Hentikan jika baris hanya diklik tapi tidak digeser
                if (diff.length === 0) return;

                var reorderData = [];
                for (var i = 0; i < diff.length; i++) {
                    // Coba baca data baris dari tabel utama
                    var rowData = table.row(diff[i].node).data();

                    // FALLBACK KHUSUS FIXEDCOLUMNS:
                    // Jika undefined (karena yang di-drag adalah kolom yang dibekukan),
                    // kita akali dengan mencari atribut 'data-dt-row' bawaan kloningan.
                    if (!rowData) {
                        var rowIndex = $(diff[i].node).attr('data-dt-row');
                        rowData = table.row(rowIndex).data();
                    }

                    if (rowData) {
                        reorderData.push({
                            id: rowData.id,
                            urutan_baru: diff[i].newData
                        });
                    }
                }

                if (reorderData.length > 0) {
                    // Beri efek redup sementara saat memproses agar glitch visual tersamarkan
                    $('#tabel-workspace').css('opacity', '0.5');

                    // Kirim posisi urutan baru ke backend (Controller)
                    $.post("{{ route('konsep.reorder') }}", {
                            data: reorderData
                        })
                        .done(function() {
                            Toast.fire({
                                icon: 'success',
                                title: 'Urutan diperbarui!'
                            });

                            // KUNCI PERBAIKAN: Tarik data terbaru dari DB, lalu paksa tabel menghitung 
                            // ulang lebar kolomnya agar baris yang ganda (glitch) otomatis terhapus.
                            table.ajax.reload(function() {
                                table.columns.adjust().draw(false);
                                $('#tabel-workspace').css('opacity', '1'); // Terangkan kembali
                            }, false);
                        })
                        .fail(function(error) {
                            Toast.fire({
                                icon: 'error',
                                title: 'Gagal mengubah urutan!'
                            });
                            table.ajax.reload(null, false);
                            $('#tabel-workspace').css('opacity', '1');

                            console.log(error);

                        });
                } else {
                    // Jika gagal membaca data sama sekali, cukup bersihkan tampilannya
                    table.columns.adjust().draw(false);
                }
            });

            // ================= EVENT TAMBAH PEGAWAI =================
            $('#btn-simpan-pegawai').click(function() {
                let pegawai_id = $('#select_pegawai_baru').val();
                if (!pegawai_id) return alert('Pilih pegawai terlebih dahulu!');

                $.post("{{ route('konsep.add') }}", {
                    konsep_mutasi_id: "{{ $konsep->id }}",
                    pegawai_id: pegawai_id
                }).done(function(res) {
                    $('#modalTambahPegawai').modal('hide');
                    $('#select_pegawai_baru').val('').trigger('change');
                    Toast.fire({
                        icon: 'success',
                        title: 'Pegawai ditambahkan!'
                    });
                    table.ajax.reload(null, false); // Reload tabel tanpa mereset halaman
                }).fail(function(err) {
                    Swal.fire('Gagal!', err.responseJSON.message, 'error');
                });
            });

            // ================= EVENT HAPUS PEGAWAI =================
            $('#tabel-workspace').on('click', '.btn-hapus', function() {
                let id = $(this).data('id');
                Swal.fire({
                    title: 'Keluarkan pegawai?',
                    text: "Pegawai akan dihapus dari draf simulasi ini.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Ya, keluarkan!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "/konsep-mutasi/hapus/" + id,
                            type: 'DELETE',
                            success: function(res) {
                                Toast.fire({
                                    icon: 'success',
                                    title: res.message
                                });
                                table.ajax.reload(null, false);
                            },
                            error: function() {
                                Swal.fire('Error!', 'Terjadi kesalahan sistem.',
                                    'error');
                            }
                        });
                    }
                });
            });

            // Trigger saat tombol "Buka Dashboard Monitoring" diklik
            $('#btn-buka-dashboard').click(function() {
                // Tampilkan modal dan reset isinya dengan animasi loading
                $('#modalDashboard').modal('show');
                $('#tempat-render-dashboard').html(
                    '<div class="text-center py-4"><div class="spinner-border text-primary"></div><p class="mt-2 text-muted">Menghitung kalkulasi mutasi...</p></div>'
                );

                // Tembak AJAX ke fungsi Controller
                $.ajax({
                    url: "{{ route('konsep.dashboard', $konsep->id) }}",
                    type: "GET",
                    success: function(html) {
                        // Ganti isi animasi loading dengan tabel HTML yang sudah di-render
                        $('#tempat-render-dashboard').html(html);
                    },
                    error: function() {
                        $('#tempat-render-dashboard').html(
                            '<div class="alert alert-danger">Gagal memuat data dashboard.</div>'
                        );
                    }
                });
            });

            // Memaksa tabel menyesuaikan lebar kolom saat ukuran jendela browser berubah
            // atau saat sidebar menu di-toggle
            $(window).on('resize', function() {
                table.columns.adjust();
            });

            // Jika Anda menggunakan AdminLTE, tambahkan ini untuk merespons tombol sidebar
            $('[data-widget="pushmenu"]').on('collapsed.pushMenu shown.pushMenu', function() {
                setTimeout(function() {
                    table.columns.adjust();
                }, 300); // Jeda 300ms menunggu animasi sidebar selesai
            });

        });
    </script>
@endsection
