@extends('errors.layout')
@section('kode', '403')
@section('ikon', '🔒')
@section('judul', 'Akses tidak diizinkan')
@section('pesan', $exception->getMessage() && $exception->getMessage() !== 'Forbidden' && $exception->getMessage() !== 'This action is unauthorized.' ? $exception->getMessage() : 'Akun Anda tidak memiliki izin untuk membuka halaman atau melakukan tindakan ini.')
@section('solusi')
    <li>Pastikan Anda masuk dengan akun yang benar.</li>
    <li>Data perjalanan dinas hanya bisa diubah oleh pemiliknya selama masih berstatus draft.</li>
    <li>Jika merasa seharusnya punya akses, hubungi admin.</li>
@endsection
