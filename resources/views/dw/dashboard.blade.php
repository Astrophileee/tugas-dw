@extends('layouts.app')

@section('content')
<div class="p-6 bg-gray-50 min-h-screen">
    <h1 class="text-xl font-bold mb-2">Dashboard Data Warehouse Penjualan</h1>
    <p class="mb-6">Periode: {{ $year }}</p>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        {{-- 1) Laporan Omzet Bulanan (Line Chart) --}}
        <div class="bg-white shadow rounded p-4">
            <h3 class="font-semibold mb-2">Laporan Omzet Bulanan (Line Chart)</h3>
            <p class="text-sm text-gray-600 mb-3">
                Menampilkan total omzet penjualan per bulan dalam periode satu tahun.
            </p>
            <canvas id="dwMonthlyRevenueChart" height="120"></canvas>
        </div>

        {{-- 2) Laporan Total Jumlah Barang Terjual per Produk (Column Chart) --}}
        <div class="bg-white shadow rounded p-4">
            <h3 class="font-semibold mb-2">Laporan Total Jumlah Barang Terjual per Produk (Column Chart)</h3>
            <p class="text-sm text-gray-600 mb-3">
                Menyajikan total jumlah unit terjual untuk tiap produk dalam bentuk diagram batang
                pada periode {{ $year }}.
            </p>
            <canvas id="dwQtyPerProductChart" height="120"></canvas>
        </div>

        {{-- 3) Laporan Omzet Berdasarkan Produk (Pie Chart) --}}
        <div class="bg-white shadow rounded p-4 md:col-span-2">
            <h3 class="font-semibold mb-2">Laporan Omzet Berdasarkan Produk (Pie Chart)</h3>
            <p class="text-sm text-gray-600 mb-3">
                Diagram lingkaran yang menggambarkan persentase kontribusi omzet tiap produk terhadap
                total omzet keseluruhan.
            </p>

            <div class="h-80">
                <canvas id="dwRevenuePerProductChart" class="w-full h-full"></canvas>
            </div>
        </div>
    </div>

    <hr class="my-6">

    {{-- Prediksi omzet --}}
    @if($predictedNextMonthRevenue)
        <div class="mb-4 p-4 bg-blue-50 border border-blue-200 rounded">
            <p class="font-semibold">
                Prediksi Omzet Bulan {{ $predictedLabel }} :
                <span class="text-blue-700">
                    Rp {{ number_format($predictedNextMonthRevenue, 0, ',', '.') }}
                </span>
            </p>
            <p class="text-xs text-gray-500">
                Dihitung menggunakan metode moving average 3 bulan terakhir.
            </p>
        </div>
    @endif

    <hr class="my-6">

    {{-- Tabel rekomendasi stok --}}
    <h3 class="font-semibold mb-2">Rekomendasi Stok Barang</h3>
    <p class="text-sm text-gray-600 mb-3">
        Berdasarkan rata-rata penjualan harian 30 hari terakhir, dengan lead time 7 hari dan
        periode perencanaan 14 hari.
    </p>

    <table class="min-w-full text-sm border border-gray-200">
        <thead class="bg-gray-100">
            <tr>
                <th class="px-3 py-2 border">Produk</th>
                <th class="px-3 py-2 border">Rata-rata Terjual / Hari</th>
                <th class="px-3 py-2 border">Stok Sekarang</th>
                <th class="px-3 py-2 border">Stok Minimum</th>
                <th class="px-3 py-2 border">Stok Ideal</th>
                <th class="px-3 py-2 border">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($stockRecommendations as $row)
                <tr>
                    <td class="px-3 py-2 border">{{ $row['name'] }}</td>
                    <td class="px-3 py-2 border">{{ number_format($row['avg_daily_qty'], 2, ',', '.') }}</td>
                    <td class="px-3 py-2 border">{{ $row['current_stock'] }}</td>
                    <td class="px-3 py-2 border">{{ number_format($row['min_stock'], 0, ',', '.') }}</td>
                    <td class="px-3 py-2 border">{{ number_format($row['ideal_stock'], 0, ',', '.') }}</td>
                    <td class="px-3 py-2 border">
                        @if($row['status'] === 'Segera Restock')
                            <span class="text-red-600 font-semibold">{{ $row['status'] }}</span>
                        @elseif($row['status'] === 'Overstock')
                            <span class="text-yellow-600 font-semibold">{{ $row['status'] }}</span>
                        @else
                            <span class="text-green-600 font-semibold">{{ $row['status'] }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

{{-- kirim data ke window.*, supaya diolah app.js --}}
<script>
    window.dwMonthlyLabels = @json($monthlyRevenue->map(fn($r) => $r->month . '/' . $r->year));
    window.dwMonthlyData   = @json($monthlyRevenue->pluck('total_omzet'));

    window.dwQtyProductLabels = @json($qtyPerProduct->pluck('name'));
    window.dwQtyProductData   = @json($qtyPerProduct->pluck('total_qty'));

    window.dwRevenueProductLabels = @json($revenuePerProduct->pluck('name'));
    window.dwRevenueProductData   = @json($revenuePerProduct->pluck('total_omzet'));
</script>
@endsection
