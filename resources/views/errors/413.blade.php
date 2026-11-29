@extends('errors.layout')
@section('kode', '413')
@section('ikon', '📦')
@section('judul', 'Data terlalu besar')
@section('pesan', 'Data yang dikirim melebihi batas server (' . ini_get('post_max_size') . '). Biasanya karena foto dokumentasi yang diunggah sekaligus terlalu besar atau terlalu banyak.')
@section('solusi')
    <li>Kembali ke form, lalu kurangi jumlah foto yang diunggah sekaligus.</li>
    <li>Simpan draft lebih dulu, kemudian tambahkan sisa foto secara bertahap.</li>
@endsection
@section('aksi')
@endsection
