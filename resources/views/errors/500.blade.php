@extends('errors.layout')
@section('kode', '500')
@section('ikon', '⚠️')
@section('judul', 'Terjadi kesalahan pada server')
@section('pesan', 'Maaf, permintaan Anda tidak dapat diproses karena ada gangguan di sisi server. Ini bukan kesalahan Anda.')
@section('solusi')
    <li>Kembali lalu coba sekali lagi.</li>
    <li>Jika masih terjadi, hubungi admin dan sebutkan apa yang sedang Anda lakukan saat pesan ini muncul.</li>
@endsection
