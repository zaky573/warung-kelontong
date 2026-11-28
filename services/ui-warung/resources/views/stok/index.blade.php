@extends('layouts.app')
@section('judul', 'Stok Gudang')

@section('isi')
    <h1>Stok Gudang</h1>
    <p class="sub">Dari layanan stok gudang. Barang di bawah batas minimum masuk usulan kulakan (ekspor PO).</p>

    <div class="kartu" style="padding:0; overflow-x:auto">
        <table class="angka">
            <thead><tr><th>SKU</th><th>Nama</th><th class="kanan">Jumlah</th><th class="kanan">Minimum</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($stok as $s)
                <tr>
                    <td><b>{{ $s['sku'] }}</b></td><td>{{ $s['nama'] }}</td>
                    <td class="kanan">{{ $s['jumlah'] }}</td><td class="kanan">{{ $s['stok_minimum'] }}</td>
                    <td>@if ($s['kritis'] ?? false)<span class="chip utang">perlu kulakan</span>@else<span class="chip tunai">aman</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="5" class="kosong-isi">Belum ada data stok gudang.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
