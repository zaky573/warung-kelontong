@extends('layouts.app')
@section('judul', 'POS Kasir')

@push('gaya')
<style>
    .pos { display: grid; grid-template-columns: minmax(0, 1fr) 380px; gap: 20px; align-items: start; }
    .daftar-produk { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 12px; }
    .produk { text-align: left; background: #fff; border: 1px solid var(--garis); border-radius: var(--radius); padding: 14px; cursor: pointer; font: inherit; color: inherit; }
    .produk:hover { border-color: var(--hijau); box-shadow: 0 2px 0 var(--hijau-muda); }
    .produk:disabled { opacity: .5; cursor: not-allowed; }
    .produk .nama { font-weight: 600; margin-bottom: 6px; min-height: 42px; }
    .produk .harga { font-weight: 700; color: var(--hijau-tua); }
    .produk .meta { display: flex; justify-content: space-between; font-size: 12px; color: var(--redup); margin-top: 6px; }
    .produk .meta .tipis { color: var(--merah); font-weight: 600; }
    .keranjang { position: sticky; top: 16px; }
    .keranjang h2 { font-size: 17px; margin: 0 0 12px; }
    .baris-keranjang { display: grid; grid-template-columns: 1fr auto; gap: 4px 10px; padding: 10px 0; border-bottom: 1px solid #efeae1; }
    .baris-keranjang .nm { font-weight: 600; }
    .baris-keranjang .rinci { font-size: 13px; color: var(--redup); }
    .jumlah { display: flex; align-items: center; gap: 6px; }
    .jumlah button { width: 28px; height: 28px; border-radius: 6px; border: 1px solid var(--garis); background: #fff; cursor: pointer; font-weight: 700; }
    .jumlah span { min-width: 22px; text-align: center; font-weight: 600; }
    .total { display: flex; justify-content: space-between; align-items: baseline; padding: 14px 0; font-size: 15px; }
    .total b { font-size: 26px; color: var(--hijau-tua); }
    .metode { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 12px; }
    .metode label { margin: 0; border: 1px solid var(--garis); border-radius: 8px; padding: 9px; text-align: center; cursor: pointer; color: var(--tinta); font-size: 14px; }
    .metode input { display: none; }
    .metode input:checked + span { font-weight: 700; color: var(--hijau-tua); }
    .metode label:has(input:checked) { border-color: var(--hijau); background: var(--hijau-muda); }
    .cari { margin-bottom: 14px; }
    .struk { border-style: dashed; margin-bottom: 18px; }
    .struk table td { padding: 4px 0; border: 0; }
    @media (max-width: 960px) { .pos { grid-template-columns: 1fr; } .keranjang { position: static; } }
</style>
@endpush

@section('isi')
    <h1>POS Kasir</h1>
    <p class="sub">Pilih barang, periksa total, lalu simpan. Stok yang tampil adalah stok rak di kasir.</p>

    @include('partials.masalah', ['masalah' => session('masalah')])

    @if ($errors->any())
        <div class="pesan galat" role="alert">
            <strong>Transaksi belum bisa disimpan</strong>
            <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    @if ($struk = session('struk'))
        <div class="kartu struk" role="status">
            <div class="pesan sukses" style="margin-bottom:10px">
                <strong>Transaksi {{ $struk['kode'] }} tersimpan.</strong>
                Buku transaksi diperbarui otomatis dalam beberapa detik (dikirim lewat antrean pesan).
            </div>
            <table class="angka">
                @foreach ($struk['items'] as $i)
                    <tr><td>{{ $i['sku'] }} × {{ $i['jumlah'] }}</td><td class="kanan">@rupiah($i['subtotal'])</td></tr>
                @endforeach
                <tr><td><b>Total ({{ $struk['metode_bayar'] }}{{ $struk['pelanggan'] ? ' · '.$struk['pelanggan'] : '' }})</b></td><td class="kanan"><b>@rupiah($struk['total'])</b></td></tr>
            </table>
            <div class="teknis">Dicatat oleh {{ $struk['dicatat_oleh'] ?? '—' }}</div>
        </div>
    @endif

    <div class="pos">
        <section>
            <div class="cari"><input type="search" id="cari" placeholder="Cari nama barang atau SKU…" aria-label="Cari barang"></div>
            @if (empty($produk))
                <div class="kartu kosong-isi">Belum ada barang di katalog. Minta pemilik menambahkannya di menu Kelola Barang.</div>
            @else
                <div class="daftar-produk" id="daftar-produk">
                    @foreach ($produk as $p)
                        <button type="button" class="produk" data-sku="{{ $p['sku'] }}" data-nama="{{ $p['nama'] }}"
                                data-harga="{{ $p['harga'] }}" data-stok="{{ $p['stok'] }}" @disabled($p['stok'] < 1)>
                            <div class="nama">{{ $p['nama'] }}</div>
                            <div class="harga angka">@rupiah($p['harga'])</div>
                            <div class="meta"><span>{{ $p['sku'] }}</span><span @class(['tipis' => $p['stok'] <= 5])>stok {{ $p['stok'] }}</span></div>
                        </button>
                    @endforeach
                </div>
            @endif
        </section>

        <aside class="kartu keranjang">
            <h2>Keranjang</h2>
            <form method="POST" action="{{ route('pos.simpan') }}" id="form-transaksi">
                @csrf
                <div id="isi-keranjang"><p class="kosong-isi" style="padding:18px 0">Belum ada barang.</p></div>
                <div id="input-item"></div>

                <div class="total"><span>Total</span><b class="angka" id="total">Rp0</b></div>

                <div class="metode" role="radiogroup" aria-label="Metode bayar">
                    <label><input type="radio" name="metode_bayar" value="tunai" @checked(old('metode_bayar', 'tunai') === 'tunai')><span>Tunai</span></label>
                    <label><input type="radio" name="metode_bayar" value="utang" @checked(old('metode_bayar') === 'utang')><span>Utang (kasbon)</span></label>
                </div>
                <div id="kolom-pelanggan" style="margin-bottom:14px">
                    <label for="pelanggan">Nama pelanggan</label>
                    <input id="pelanggan" name="pelanggan" value="{{ old('pelanggan') }}" placeholder="Wajib untuk kasbon" maxlength="100">
                </div>
                <button class="tombol utama" style="width:100%" type="submit" id="tombol-simpan" disabled>Simpan Transaksi</button>
            </form>
        </aside>
    </div>
@endsection

@push('skrip')
<script>
(() => {
    const rupiah = n => 'Rp' + Number(n).toLocaleString('id-ID');
    const katalog = {};
    document.querySelectorAll('.produk').forEach(el => {
        katalog[el.dataset.sku] = { sku: el.dataset.sku, nama: el.dataset.nama, harga: +el.dataset.harga, stok: +el.dataset.stok };
    });

    // Keranjang dipulihkan dari isian lama bila penyimpanan sebelumnya gagal (mis. stok kurang).
    const keranjang = new Map();
    (@json(old('items', [])) || []).forEach(i => { if (katalog[i.sku]) keranjang.set(i.sku, +i.jumlah); });

    const isi = document.getElementById('isi-keranjang');
    const input = document.getElementById('input-item');
    const totalEl = document.getElementById('total');
    const simpan = document.getElementById('tombol-simpan');

    function gambar() {
        isi.innerHTML = ''; input.innerHTML = '';
        let total = 0, i = 0;
        if (keranjang.size === 0) {
            isi.innerHTML = '<p class="kosong-isi" style="padding:18px 0">Belum ada barang.</p>';
        }
        keranjang.forEach((jumlah, sku) => {
            const p = katalog[sku];
            const subtotal = p.harga * jumlah;
            total += subtotal;
            const baris = document.createElement('div');
            baris.className = 'baris-keranjang';
            const lebih = jumlah > p.stok
                ? `<div class="rinci" style="color:var(--merah)">Melebihi stok rak (${p.stok}) — kemungkinan ditolak layanan kasir</div>` : '';
            baris.innerHTML = `<div><div class="nm"></div><div class="rinci angka">${rupiah(p.harga)} × ${jumlah} = ${rupiah(subtotal)}</div>${lebih}</div>
                <div class="jumlah"><button type="button" aria-label="Kurangi">−</button><span class="angka">${jumlah}</span><button type="button" aria-label="Tambah">+</button></div>`;
            baris.querySelector('.nm').textContent = p.nama;
            const [kurang, tambah] = baris.querySelectorAll('button');
            kurang.onclick = () => { jumlah > 1 ? keranjang.set(sku, jumlah - 1) : keranjang.delete(sku); gambar(); };
            // Jumlah boleh melebihi stok rak yang tampil: stok bisa berubah sejak halaman dibuka,
            // jadi keputusan akhir ada di API (409 stok-rak-kasir-kurang), bukan di browser.
            tambah.onclick = () => { keranjang.set(sku, jumlah + 1); gambar(); };
            isi.appendChild(baris);
            input.insertAdjacentHTML('beforeend',
                `<input type="hidden" name="items[${i}][sku]" value="${sku.replace(/"/g, '&quot;')}"><input type="hidden" name="items[${i}][jumlah]" value="${jumlah}">`);
            i++;
        });
        totalEl.textContent = rupiah(total);
        simpan.disabled = keranjang.size === 0;
    }

    document.querySelectorAll('.produk').forEach(el => el.addEventListener('click', () => {
        const p = katalog[el.dataset.sku];
        keranjang.set(p.sku, (keranjang.get(p.sku) || 0) + 1);
        gambar();
    }));

    document.getElementById('cari')?.addEventListener('input', e => {
        const q = e.target.value.toLowerCase();
        document.querySelectorAll('.produk').forEach(el => {
            el.style.display = (el.dataset.nama + ' ' + el.dataset.sku).toLowerCase().includes(q) ? '' : 'none';
        });
    });

    const kolomPelanggan = document.getElementById('kolom-pelanggan');
    const aturPelanggan = () => {
        const utang = document.querySelector('input[name=metode_bayar]:checked')?.value === 'utang';
        document.getElementById('pelanggan').required = utang;
        kolomPelanggan.querySelector('label').textContent = utang ? 'Nama pelanggan (wajib untuk kasbon)' : 'Nama pelanggan (opsional)';
    };
    document.querySelectorAll('input[name=metode_bayar]').forEach(r => r.addEventListener('change', aturPelanggan));
    aturPelanggan();

    document.getElementById('form-transaksi').addEventListener('submit', () => { simpan.disabled = true; simpan.textContent = 'Menyimpan…'; });
    gambar();
})();
</script>
@endpush
