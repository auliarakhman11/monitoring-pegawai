@extends('template.master') {{-- Sesuaikan dengan layout AdminLTE Anda --}}

{{-- Pastikan Anda punya stack/yield untuk CSS di master layout jika ingin memanggil CSS spesifik --}}
{{-- @section('css')
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
@endsection --}}

@section('content')
    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Manajemen Data Pegawai</h1>
                    </div>
                </div>
            </div>
        </div>



        <section class="content">
            <div class="container-fluid">

                <div class="card card-default">
                    <div class="card-header bg-light">
                        <h3 class="card-title"><i class="fas fa-filter"></i> Filter Pencarian</h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse"><i
                                    class="fas fa-minus"></i></button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label>Satuan Kerja (Zona)</label>
                                <select id="filter_satker" class="form-control select2">
                                    <option value="">Semua Satuan Kerja</option>
                                    @foreach ($satker as $s)
                                        <option value="{{ $s->id }}">{{ $s->nama_satker }} (Zona {{ $s->zona }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Jabatan</label>
                                <select id="filter_jabatan" class="form-control select2">
                                    <option value="">Semua Jabatan</option>
                                    @foreach ($jabatan as $j)
                                        <option value="{{ $j->id }}">{{ $j->nama_jabatan }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Masa Kerja Satker (Minimal Tahun)</label>
                                <div class="input-group">
                                    <input type="number" id="filter_masa_kerja" class="form-control"
                                        placeholder="Contoh: 2">
                                    <div class="input-group-append">
                                        <span class="input-group-text">Tahun</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Golongan</label>
                                <select id="filter_golongan" class="form-control select2">
                                    <option value="">Semua Golongan</option>
                                    @foreach ($golongan as $g)
                                        <option value="{{ $g->id }}">{{ $g->nama_golongan }} - {{ $g->pangkat }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Pendidikan</label>
                                <select id="filter_pendidikan" class="form-control select2">
                                    <option value="">Semua Pendidikan</option>
                                    @foreach ($pendidikan as $p)
                                        <option value="{{ $p->id }}">{{ $p->tingkat }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Jenis Pegawai</label>
                                <select id="filter_jenis" class="form-control select2">
                                    <option value="">Semua Jenis</option>
                                    <option value="PNS">PNS</option>
                                    <option value="PPPK">PPPK</option>
                                    <option value="CPNS">CPNS</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12 text-right">
                                <button type="button" id="btn-reset" class="btn btn-default mr-2"><i
                                        class="fas fa-sync"></i> Reset</button>
                                <button type="button" id="btn-filter" class="btn btn-primary"><i class="fas fa-search"></i>
                                    Terapkan Filter</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title">Daftar Seluruh Pegawai</h3>
                        <div class="card-tools">
                            <a href="#" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Tambah Pegawai</a>
                        </div>
                    </div>

                    <div class="card-body">
                        <table id="tabel-pegawai" class="table table-sm table-bordered table-striped table-hover w-100">
                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="15%">NIP</th>
                                    <th width="15%">Nama Lengkap</th>
                                    <th width="15%">Gol / Pangkat</th>
                                    <th width="15%">Jabatan Terakhir</th>
                                    <th width="10%">Jenis ASN</th>
                                    <th width="15%">Satuan Kerja</th>
                                    <th width="10%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@section('scripts')
    {{-- <script src="{{ asset('adminlte/plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('adminlte/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('adminlte/plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('adminlte/plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script> --}}

    <script>
        $(document).ready(function() {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });
        });

        $(document).ready(function() {

            $('body').on('hidden.bs.modal', function() {
                if ($('.modal.show').length > 0) {
                    $('body').addClass('modal-open');
                }
            });

            var table = $('#tabel-pegawai').DataTable({
                processing: true,
                serverSide: true, // Mengaktifkan Server-Side Processing
                ajax: {
                    url: "{{ route('getDataPegawai') }}",
                    type: 'GET',
                    data: function(d) {
                        d.satuan_kerja_id = $('#filter_satker').val();
                        d.jabatan_id = $('#filter_jabatan').val();
                        d.golongan_id = $('#filter_golongan').val();
                        d.pendidikan_id = $('#filter_pendidikan').val();
                        d.jenis_pegawai = $('#filter_jenis').val();
                        d.masa_kerja = $('#filter_masa_kerja').val();
                    }
                }, // Rute ke method index di Controller
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false,
                        className: 'text-center'
                    },
                    {
                        data: 'nip',
                        name: 'nip'
                    },
                    {
                        data: 'nama',
                        name: 'nama'
                    },
                    // Memanggil nama kolom custom yang dibuat di Controller (addColumn)
                    {
                        data: 'golongan_pangkat',
                        name: 'golongan.nama_golongan'
                    },
                    {
                        data: 'jabatan_sekarang',
                        name: 'jabatanAktif.jabatan.nama_jabatan'
                    },
                    {
                        data: 'jenis_pegawai',
                        name: 'jenis_pegawai',
                        className: 'text-center'
                    },
                    {
                        data: 'satker_sekarang',
                        name: 'jabatanAktif.satuanKerja.nama_satker'
                    },
                    {
                        data: 'aksi',
                        name: 'aksi',
                        orderable: false,
                        searchable: false,
                        className: 'text-center'
                    }
                ],
                language: {
                    url: "{{ asset('json/datatablesindonesia.json') }}" // Opsional: Mengubah teks DataTables ke bahasa Indonesia
                }
            });

            // Aksi ketika tombol "Terapkan Filter" diklik
            $('#btn-filter').click(function() {
                table.ajax.reload(); // Meminta tabel mengambil data ulang dari server berdasarkan filter
            });

            // Aksi ketika tombol "Reset" diklik
            $('#btn-reset').click(function() {
                // Kembalikan semua nilai ke kosong, lalu reload tabel
                $('.select2').val('').trigger('change');
                $('#filter_masa_kerja').val('');
                table.ajax.reload();
            });

        });
    </script>
@endsection
