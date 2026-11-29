@extends('errors.layout')
@section('kode', '419')
@section('ikon', '⏱️')
@section('judul', 'Sesi sudah berakhir')
@section('pesan', 'Halaman terlalu lama dibiarkan terbuka sehingga sesi keamanannya habis. Data yang baru saja dikirim belum tersimpan.')
@section('solusi')
    <li>Kembali ke halaman sebelumnya, muat ulang (tekan F5), lalu kirim ulang.</li>
    <li>Jika diminta, masuk (login) kembali terlebih dahulu.</li>
@endsection
@section('aksi')
    <a class="tombol utama" href="{{ url('/simpel/login') }}">Masuk Kembali</a>
@endsection
