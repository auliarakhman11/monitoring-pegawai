<div class="alert alert-info">
    <i class="icon fas fa-info-circle"></i> Angka <b>Proyeksi Sisa</b> berubah secara dinamis mengikuti draf mutasi yang
    sedang Anda kerjakan saat ini.
</div>

<!-- AREA GRAFIK BAR CHART -->
<div class="card card-success card-outline mb-4">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-chart-bar mr-1"></i> Perbandingan Postur Pegawai Antar Satker</h3>
    </div>
    <div class="card-body">
        <div class="chart">
            <!-- Canvas ini adalah tempat Chart.js menggambar grafiknya -->
            <canvas id="mutasiChart"
                style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
        </div>
    </div>
</div>

<div class="accordion" id="accordionDashboard">
    @foreach ($proyeksi as $satker => $seksiList)
        @php
            $idCard = md5($satker);
            // Inisialisasi variabel untuk menghitung Total Keseluruhan Satker
            $totSatkerEksisting = 0;
            $totSatkerKeluar = 0;
            $totSatkerMasuk = 0;
            $totSatkerProyeksi = 0;
        @endphp
        <div class="card card-primary card-outline mb-1">
            <div class="card-header p-0" id="heading-{{ $idCard }}">
                <h2 class="mb-0">
                    <button class="btn btn-link btn-block text-left text-dark font-weight-bold text-decoration-none"
                        type="button" data-toggle="collapse" data-target="#collapse-{{ $idCard }}">
                        <i class="fas fa-building mr-2"></i> {{ $satker }}
                    </button>
                </h2>
            </div>

            <div id="collapse-{{ $idCard }}" class="collapse" data-parent="#accordionDashboard">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered m-0 text-sm">
                            <thead class="bg-secondary text-white">
                                <tr>
                                    <th width="30%">Unit Kerja / Seksi</th>
                                    <th width="30%">Kategori Jabatan</th>
                                    <th class="text-center" width="10%">Eksisting</th>
                                    <th class="text-center" width="10%">Keluar</th>
                                    <th class="text-center" width="10%">Masuk</th>
                                    <th class="text-center" width="10%">Proyeksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($seksiList as $seksi => $jabatanGroups)
                                    @php
                                        $firstSeksi = true;
                                        // Rowspan ditambah 1 untuk memberikan tempat bagi baris "Total Seksi"
                                        $rowspan = count($jabatanGroups) + 1;

                                        // Inisialisasi variabel untuk menghitung Total Per Seksi
                                        $totSeksiEksisting = 0;
                                        $totSeksiKeluar = 0;
                                        $totSeksiMasuk = 0;
                                        $totSeksiProyeksi = 0;
                                    @endphp

                                    @foreach ($jabatanGroups as $jabatan => $data)
                                        @php
                                            // Kalkulasi penjumlahan untuk Total Seksi
                                            $totSeksiEksisting += $data['eksisting'];
                                            $totSeksiKeluar += $data['keluar'];
                                            $totSeksiMasuk += $data['masuk'];
                                            $totSeksiProyeksi += $data['total_proyeksi'];

                                            // Kalkulasi penjumlahan untuk Total Satker
                                            $totSatkerEksisting += $data['eksisting'];
                                            $totSatkerKeluar += $data['keluar'];
                                            $totSatkerMasuk += $data['masuk'];
                                            $totSatkerProyeksi += $data['total_proyeksi'];
                                        @endphp
                                        <tr>
                                            @if ($firstSeksi)
                                                <td rowspan="{{ $rowspan }}"
                                                    class="align-middle font-weight-bold bg-white">{{ $seksi }}
                                                </td>
                                                @php $firstSeksi = false; @endphp
                                            @endif
                                            <td>{{ $jabatan }}</td>
                                            <td class="text-center">{{ $data['eksisting'] }}</td>
                                            <td
                                                class="text-center {{ $data['keluar'] > 0 ? 'text-danger font-weight-bold' : '' }}">
                                                {{ $data['keluar'] > 0 ? '-' . $data['keluar'] : 0 }}
                                            </td>
                                            <td
                                                class="text-center {{ $data['masuk'] > 0 ? 'text-success font-weight-bold' : '' }}">
                                                {{ $data['masuk'] > 0 ? '+' . $data['masuk'] : 0 }}
                                            </td>
                                            <td class="text-center text-primary font-weight-bold"
                                                style="font-size: 1.1em;">
                                                {{ $data['total_proyeksi'] }}
                                            </td>
                                        </tr>
                                    @endforeach

                                    <!-- BARIS TOTAL PER SEKSI -->
                                    <tr class="bg-light font-italic">
                                        <!-- Kolom pertama kosong karena sudah diisi oleh rowspan Seksi di atasnya -->
                                        <td class="text-right text-muted font-weight-bold">Total Seksi</td>
                                        <td class="text-center font-weight-bold">{{ $totSeksiEksisting }}</td>
                                        <td class="text-center font-weight-bold text-danger">
                                            {{ $totSeksiKeluar > 0 ? '-' . $totSeksiKeluar : 0 }}</td>
                                        <td class="text-center font-weight-bold text-success">
                                            {{ $totSeksiMasuk > 0 ? '+' . $totSeksiMasuk : 0 }}</td>
                                        <td class="text-center font-weight-bold text-primary" style="font-size: 1.1em;">
                                            {{ $totSeksiProyeksi }}</td>
                                    </tr>
                                @endforeach

                                <!-- BARIS TOTAL KESELURUHAN SATUAN KERJA -->
                                <tr class="table-secondary text-dark font-weight-bold"
                                    style="border-top: 2px solid #6c757d;">
                                    <td colspan="2" class="text-right text-uppercase">TOTAL KESELURUHAN
                                        {{ $satker }}</td>
                                    <td class="text-center">{{ $totSatkerEksisting }}</td>
                                    <td class="text-center text-danger">
                                        {{ $totSatkerKeluar > 0 ? '-' . $totSatkerKeluar : 0 }}</td>
                                    <td class="text-center text-success">
                                        {{ $totSatkerMasuk > 0 ? '+' . $totSatkerMasuk : 0 }}</td>
                                    <td class="text-center text-primary" style="font-size: 1.25em;">
                                        {{ $totSatkerProyeksi }}</td>
                                </tr>

                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>




<!-- Script untuk merender grafik secara instan saat modal dibuka -->
<script>
    $(function() {
        // Ambil elemen canvas
        var barChartCanvas = $('#mutasiChart').get(0).getContext('2d')

        // Terima data JSON dari Controller
        var chartDataServer = @json($chartData);

        var barChartData = {
            labels: chartDataServer.labels,
            datasets: [{
                    label: 'Pegawai Eksisting',
                    backgroundColor: 'rgba(108, 117, 125, 0.8)', // Warna Abu-abu
                    borderColor: 'rgba(108, 117, 125, 1)',
                    pointRadius: false,
                    pointColor: '#3b8bba',
                    pointStrokeColor: 'rgba(60,141,188,1)',
                    pointHighlightFill: '#fff',
                    pointHighlightStroke: 'rgba(60,141,188,1)',
                    data: chartDataServer.eksisting
                },
                {
                    label: 'Proyeksi Setelah Mutasi',
                    backgroundColor: 'rgba(0, 123, 255, 0.9)', // Warna Biru Primary
                    borderColor: 'rgba(0, 123, 255, 1)',
                    pointRadius: false,
                    pointColor: 'rgba(210, 214, 222, 1)',
                    pointStrokeColor: '#c1c7d1',
                    pointHighlightFill: '#fff',
                    pointHighlightStroke: 'rgba(220,220,220,1)',
                    data: chartDataServer.proyeksi
                },
            ]
        }

        var barChartOptions = {
            responsive: true,
            maintainAspectRatio: false,
            datasetFill: false,
            scales: {
                yAxes: [{
                    ticks: {
                        beginAtZero: true,
                        stepSize: 1 // Memaksa skala Y berupa bilangan bulat (karena jumlah orang tidak mungkin desimal)
                    }
                }]
            }
        }

        // Eksekusi render grafik
        new Chart(barChartCanvas, {
            type: 'bar',
            data: barChartData,
            options: barChartOptions
        })
    })
</script>
