@extends('layouts.app')
@section('judul', 'Kelola Barang')

@section('isi')
    <h1>Kelola Barang</h1>
    <p class="sub">Katalog di layanan kasir. Stok di sini adalah stok rak kasir.</p>

    @include('partials.masalah', ['masalah' => session('masalah')])

    <div style="display:grid; grid-template-columns: minmax(0,1fr) 320px; gap:20px; align-items:start">
        <div class="kartu" style="padding:0; overflow-x:auto">
            <table class="angka">
                <thead><tr><th>SKU</th><th>Nama</th><th class="kanan">Harga</th><th class="kanan">Stok rak</th></tr></thead>
                <tbody>
                @forelse ($produk as $p)
                    <tr><td><b>{{ $p['sku'] }}</b></td><td>{{ $p['nama'] }}</td><td class="kanan">@rupiah($p['harga'])</td><td class="kanan">{{ $p['stok'] }}</td></tr>
                @empty
                    <tr><td colspan="4" class="kosong-isi">Katalog masih kosong.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <form class="kartu" method="POST" action="{{ route('produk.simpan') }}">
            @csrf
            <h2 style="font-size:17px; margin:0 0 12px">Tambah barang</h2>
            <div style="margin-bottom:10px"><label for="sku">SKU</label><input id="sku" name="sku" value="{{ old('sku') }}" placeholder="BRG-010" maxlength="16" required></div>
            <div style="margin-bottom:10px"><label for="nama">Nama barang</label><input id="nama" name="nama" value="{{ old('nama') }}" maxlength="100" required></div>
            <div class="grid-2" style="margin-bottom:14px">
                <div><label for="harga">Harga (Rp)</label><input id="harga" name="harga" type="number" min="0" value="{{ old('harga') }}" required></div>
                <div><label for="stok">Stok awal</label><input id="stok" name="stok" type="number" min="0" value="{{ old('stok', 0) }}" required></div>
            </div>
            <button class="tombol utama" style="width:100%" type="submit">Simpan Barang</button>
        </form>
    </div>
@endsection
