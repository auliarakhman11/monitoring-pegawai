@extends('template.master') {{-- Sesuaikan dengan nama file layout utama Anda --}}

@section('content')
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Konsep Penataan Pegawai</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="#">Home</a></li>
                            <li class="breadcrumb-item active">Konsep Mutasi</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        <!-- /.content-header -->

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">

                <!-- Notifikasi -->
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                        <h5><i class="icon fas fa-check"></i> Berhasil!</h5>
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                        <h5><i class="icon fas fa-ban"></i> Error!</h5>
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Card Daftar Draf -->
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title">Daftar Rancangan Mutasi</h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-primary btn-sm" data-toggle="modal"
                                data-target="#modalBuatDraf">
                                <i class="fas fa-plus"></i> Buat Draf Baru
                            </button>
                        </div>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-striped">
                                <thead>
                                    <tr>
                                        <th width="5%" class="text-center">No</th>
                                        <th width="40%">Judul Konsep Mutasi</th>
                                        <th width="20%">Tanggal Dibuat</th>
                                        <th width="15%" class="text-center">Status</th>
                                        <th width="20%" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($konsep as $index => $k)
                                        <tr>
                                            <td class="text-center">{{ $index + 1 }}</td>
                                            <td>
                                                <strong>{{ $k->judul_konsep }}</strong>
                                                <br>
                                                <small class="text-muted">Total Pegawai di Draf:
                                                    {{ $k->detailKonsepMutasi()->count() ?? 0 }} Orang</small>
                                            </td>
                                            <td>{{ $k->created_at->format('d-m-Y H:i') }}</td>
                                            <td class="text-center">
                                                @if ($k->status == 'Draft')
                                                    <span class="badge badge-warning"><i class="fas fa-edit"></i>
                                                        Draft</span>
                                                @elseif($k->status == 'Ditetapkan')
                                                    <span class="badge badge-success"><i class="fas fa-check-double"></i>
                                                        Ditetapkan</span>
                                                @else
                                                    <span class="badge badge-danger"><i class="fas fa-times"></i>
                                                        Dibatalkan</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <a href="{{ route('konsep.workspace', $k->id) }}"
                                                    class="btn btn-info btn-sm">
                                                    <i class="fas fa-external-link-square-alt"></i> Buka Workspace
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center py-4">
                                                <div class="text-muted">
                                                    <i class="fas fa-folder-open fa-3x mb-3"></i>
                                                    <h5>Belum ada rancangan mutasi yang dibuat</h5>
                                                    <p>Silakan klik tombol "Buat Draf Baru" di pojok kanan atas untuk
                                                        memulai
                                                        simulasi penataan pegawai.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <!-- /.card -->

            </div>
        </section>
    </div>


    <!-- ================= MODAL BUAT DRAF BARU ================= -->
    <div class="modal fade" id="modalBuatDraf" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form action="{{ route('konsep.store') }}" method="POST">
                @csrf
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title"><i class="fas fa-file-signature"></i> Buat Rancangan Mutasi Baru</h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="judul_konsep">Judul / Nama Konsep Penataan</label>
                            <input type="text" name="judul_konsep" id="judul_konsep" class="form-control"
                                placeholder="Contoh: Penataan Mutasi Gelombang I 2026" required autofocus>
                            <small class="form-text text-muted">Beri nama yang jelas agar mudah diidentifikasi saat sidang
                                atau evaluasi.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan & Mulai
                            Simulasi</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            // Otomatis fokus ke input judul saat modal terbuka
            $('#modalBuatDraf').on('shown.bs.modal', function() {
                $('#judul_konsep').trigger('focus');
            });
        });
    </script>
@endsection
