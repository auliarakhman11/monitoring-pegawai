@extends('template.master') {{-- Sesuaikan dengan nama file layout utama Anda --}}

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Import Data Pegawai</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="#">Home</a></li>
                        <li class="breadcrumb-item active">Import Pegawai</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-8 offset-md-2">

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible">
                            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                            <h5><i class="icon fas fa-check"></i> Berhasil!</h5>
                            {{ session('success') }}
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible">
                            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                            <h5><i class="icon fas fa-ban"></i> Gagal!</h5>
                            {{ session('error') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-warning alert-dismissible">
                            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                            <h5><i class="icon fas fa-exclamation-triangle"></i> Perhatian!</h5>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-file-excel mr-1"></i> Upload File Excel</h3>
                        </div>
                        <form action="{{ route('importExcel') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="card-body">
                                <div class="callout callout-info">
                                    <h5>Panduan Import:</h5>
                                    <p>Pastikan file yang diunggah berformat <strong>.xlsx</strong> atau
                                        <strong>.xls</strong> dan struktur kolomnya sudah sesuai dengan format data awal.
                                        Sistem akan memproses sheet pertama dan mengabaikan baris pertama (Header).
                                    </p>
                                </div>

                                <div class="form-group">
                                    <label for="file_excel">Pilih File Data Pegawai</label>
                                    <div class="input-group">
                                        <div class="custom-file">
                                            <input type="file" class="custom-file-input" id="file_excel"
                                                name="file_excel" accept=".xlsx, .xls, .csv" required>
                                            <label class="custom-file-label" for="file_excel">Pilih file...</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-upload mr-1"></i> Proses Import
                                </button>
                                <a href="{{ url()->previous() }}" class="btn btn-default float-right">Batal</a>
                            </div>
                        </form>
                    </div>

                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-file-excel mr-1"></i> Upload File Jabtaan Lama</h3>
                        </div>
                        <form action="{{ route('importRiwayatLama') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="card-body">
                                <div class="callout callout-info">
                                    <h5>Panduan Import:</h5>
                                    <p>Pastikan file yang diunggah berformat <strong>.xlsx</strong> atau
                                        <strong>.xls</strong> dan struktur kolomnya sudah sesuai dengan format data awal.
                                        Sistem akan memproses sheet pertama dan mengabaikan baris pertama (Header).
                                    </p>
                                </div>

                                <div class="form-group">
                                    <label for="file_riwayat">Pilih File Data Jabatan</label>
                                    <div class="input-group">
                                        <div class="custom-file">
                                            <input type="file" class="custom-file-input" id="file_riwayat"
                                                name="file_riwayat" accept=".xlsx, .xls, .csv" required>
                                            <label class="custom-file-label" for="file_riwayat">Pilih file...</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-upload mr-1"></i> Proses Import
                                </button>
                                <a href="{{ url()->previous() }}" class="btn btn-default float-right">Batal</a>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            // AdminLTE 3 biasanya menggunakan bsCustomFileInput, tapi ini adalah fallback jQuery murni
            $('.custom-file-input').on('change', function() {
                var fileName = $(this).val().split('\\').pop();
                $(this).next('.custom-file-label').addClass("selected").html(fileName);
            });
        });
    </script>
@endsection
