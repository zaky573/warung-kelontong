@extends('layouts.app')
@section('judul', 'Akun Saya')

@section('isi')
    <h1>Akun Saya</h1>
    <p class="sub">Identitas menurut layanan kasir (GET /api/v1/saya), dibaca dari access token Anda.</p>

    @if (empty($saya['peran']))
        <div class="pesan info">Akun Anda belum memiliki peran (kasir atau pemilik). Minta pemilik warung menetapkan peran di Keycloak.</div>
    @endif

    <div class="kartu" style="max-width:640px">
        <table>
            <tr><td>Username</td><td><b>{{ $saya['username'] ?? '—' }}</b></td></tr>
            <tr><td>Nama</td><td>{{ $saya['nama'] ?? '—' }}</td></tr>
            <tr><td>Peran</td><td>@forelse ($saya['peran'] ?? [] as $p)<span class="lencana">{{ $p }}</span> @empty — @endforelse</td></tr>
            <tr><td>Scope di token</td><td>@foreach ($saya['scope'] ?? [] as $s)<span class="chip">{{ $s }}</span> @endforeach</td></tr>
            <tr><td>Aplikasi (azp)</td><td>{{ $saya['klien'] ?? '—' }}</td></tr>
            <tr><td>Token berlaku sampai</td><td>{{ isset(session('pengguna')['kedaluwarsa']) ? \Illuminate\Support\Carbon::createFromTimestamp(session('pengguna')['kedaluwarsa'], 'Asia/Jakarta')->format('H.i.s').' WIB' : '—' }}</td></tr>
        </table>
    </div>
@endsection
