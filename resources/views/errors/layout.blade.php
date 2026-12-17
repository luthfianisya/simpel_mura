{{--
    Kerangka halaman error (403, 404, 413, 419, 429, 500, 503) — berdiri sendiri, tanpa
    layout aplikasi, supaya tetap tampil walau session/login bermasalah. Tiap halaman
    mengisi: kode, ikon, judul, pesan (bahasa sederhana) dan solusi.
--}}
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul') | SIMPEL</title>
  <link rel="icon" type="image/png" href="{{ asset('assets/img/branding/logo-simpel.png') }}" />
    <style>
        :root { --latar: #f4f6fb; --kartu: #fff; --teks: #2f3349; --redup: #6b7280; --biru: #2563eb; --garis: #e5e7eb; }
        @media (prefers-color-scheme: dark) {
            :root { --latar: #1f2235; --kartu: #2b2f45; --teks: #e4e6f1; --redup: #a3a8c3; --garis: #3b4060; }
        }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
               padding: 1.5rem 1rem; background: var(--latar); color: var(--teks);
               font-family: "Public Sans", -apple-system, "Segoe UI", Roboto, Arial, sans-serif; }
        .kartu { width: 100%; max-width: 30rem; background: var(--kartu); border-radius: 1rem; padding: 2.25rem 2rem 2rem;
                 text-align: center; box-shadow: 0 18px 40px -20px rgba(27, 68, 156, .35); }
        .ikon { width: 3.5rem; height: 3.5rem; margin: 0 auto 1rem; border-radius: 50%; display: flex; align-items: center;
                justify-content: center; font-size: 1.6rem; background: rgba(37, 99, 235, .1); color: var(--biru); }
        .kode { font-size: .8rem; letter-spacing: .08em; color: var(--redup); text-transform: uppercase; margin-bottom: .35rem; }
        h1 { font-size: 1.35rem; margin: 0 0 .6rem; }
        p { margin: 0 0 1.25rem; line-height: 1.6; color: var(--redup); }
        .solusi { text-align: left; background: var(--latar); border-radius: .6rem; padding: .85rem 1rem; margin-bottom: 1.5rem;
                  font-size: .9rem; line-height: 1.55; }
        .solusi b { display: block; margin-bottom: .25rem; color: var(--teks); }
        .solusi ul { margin: 0; padding-left: 1.1rem; color: var(--redup); }
        .aksi { display: flex; gap: .6rem; justify-content: center; flex-wrap: wrap; }
        .tombol { display: inline-block; padding: .6rem 1.15rem; border-radius: .5rem; text-decoration: none; font-weight: 600;
                  font-size: .9rem; border: 1px solid var(--biru); color: var(--biru); background: transparent; cursor: pointer; }
        .tombol.utama { background: var(--biru); color: #fff; }
    </style>
</head>
<body>
    <main class="kartu">
        <div class="ikon" aria-hidden="true">@yield('ikon')</div>
        <div class="kode">Kode @yield('kode')</div>
        <h1>@yield('judul')</h1>
        <p>@yield('pesan')</p>
        @hasSection('solusi')
            <div class="solusi"><b>Yang bisa dilakukan:</b><ul>@yield('solusi')</ul></div>
        @endif
        <div class="aksi">
            <a class="tombol" href="javascript:history.back()">&larr; Kembali</a>
            @section('aksi')
                <a class="tombol utama" href="{{ url('/simpel/dashboard') }}">Ke Dashboard</a>
            @show
        </div>
    </main>
</body>
</html>
