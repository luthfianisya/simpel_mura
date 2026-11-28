@php
    // Tanpa foto profil — pakai inisial nama di lingkaran avatar (sama seperti di
    // halaman Profil), bukan gambar generik "no profile".
    $inisialUser = strtoupper(mb_substr(auth()->user()->name, 0, 1));
@endphp
<nav class="layout-navbar container-fluid navbar navbar-expand-xl navbar-detached align-items-center bg-navbar-theme" id="layout-navbar">
  <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0 d-xl-none">
    <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)">
      <i class="ti ti-menu-2 ti-sm"></i>
    </a>
  </div>

  <div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">
    <ul class="navbar-nav flex-row align-items-center ms-auto">
      {{-- Saklar tema terang/gelap: matahari (siang) <-> bulan (malam). Tampilannya
           mengikuti kelas .dark-style di <html> (lihat window.SimpelTema di layouts/app
           dan gaya .saklar-tema di assets/css/mode-gelap.css). --}}
      <li class="nav-item d-flex align-items-center me-3">
        <button type="button" class="saklar-tema" id="saklar-tema" role="switch" aria-checked="false" aria-label="Mode gelap" title="Ganti mode terang / gelap">
          <span class="saklar-bintang" aria-hidden="true"></span>
          <span class="saklar-awan" aria-hidden="true"></span>
          <span class="saklar-bulatan" aria-hidden="true"><span class="saklar-kawah"></span></span>
        </button>
      </li>
      <li class="nav-item navbar-dropdown dropdown-user dropdown">
        <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown">
          <div class="avatar avatar-online">
            <span class="avatar-initial rounded-circle bg-label-primary">{{ $inisialUser }}</span>
          </div>
        </a>
        <ul class="dropdown-menu dropdown-menu-end">
          <li>
            <a class="dropdown-item" href="{{ route('profile.edit') }}">
              <div class="d-flex">
                <div class="flex-shrink-0 me-3">
                  <div class="avatar avatar-online">
                    <span class="avatar-initial rounded-circle bg-label-primary">{{ $inisialUser }}</span>
                  </div>
                </div>
                <div class="flex-grow-1">
                  <span class="fw-semibold d-block">{{ auth()->user()->name }}</span>
                  <small class="text-muted">{{ ucfirst(auth()->user()->role) }}</small>
                </div>
              </div>
            </a>
          </li>
          <li><div class="dropdown-divider"></div></li>
          <li>
            <a class="dropdown-item" href="{{ route('profile.edit') }}">
              <i class="ti ti-settings me-2 ti-sm"></i>
              <span class="align-middle">Pengaturan Akun</span>
            </a>
          </li>
          <li><div class="dropdown-divider"></div></li>
          <li>
            <form method="POST" action="{{ route('logout') }}">
              @csrf
              <a class="dropdown-item" href="javascript:void(0)" onclick="event.preventDefault(); this.closest('form').submit();">
                <i class="ti ti-logout me-2 ti-sm"></i>
                <span class="align-middle">Keluar</span>
              </a>
            </form>
          </li>
        </ul>
      </li>
    </ul>
  </div>
</nav>
<script>
  (function () {
    var saklar = document.getElementById('saklar-tema');
    if (!saklar) return;
    function gelap() { return document.documentElement.classList.contains('dark-style'); }
    function tandai() {
      saklar.setAttribute('aria-checked', gelap() ? 'true' : 'false');
      saklar.title = gelap() ? 'Ganti ke mode terang' : 'Ganti ke mode gelap';
    }
    saklar.addEventListener('click', function () {
      if (window.SimpelTema) window.SimpelTema.setel(gelap() ? 'terang' : 'gelap');
    });
    document.addEventListener('simpel-tema', tandai);
    tandai();
  })();
</script>
