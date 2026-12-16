
<style>
 .footer-credit {
    position: relative;
    display: inline-grid;
    cursor: default;
    text-align: right;
}

  .footer-credit span {
    grid-area: 1 / 1;
    transition: opacity 0.3s ease, transform 0.3s ease;
  }

  .footer-credit .footer-hover {
    opacity: 0;
    transform: translateY(5px);
    pointer-events: none;
    white-space: nowrap;
  }

  .footer-credit:hover .footer-default {
    opacity: 0;
    transform: translateY(-5px);
  }

  .footer-credit:hover .footer-hover {
    opacity: 1;
    transform: translateY(0);
  }

  @media (max-width: 768px) {
    .footer-credit .footer-hover {
      white-space: normal;
      text-align: right;
    }
  }
</style>

<footer class="content-footer footer bg-footer-theme">
  <div class="container-fluid">
    <div class="footer-container d-flex align-items-center justify-content-between py-2 flex-md-row flex-column">
      
      <div>&copy; {{ date('Y') }} SIMPEL - BPS Kabupaten Murung Raya</div>

      <div class="footer-credit">
        <span class="footer-default footer-link">
          Sistem Informasi Penyusunan Dokumen Pertanggungjawaban Perjalanan Dinas Elektronik
        </span>
        <span class="footer-hover footer-link">
          Made with ☕, countless edits, and a little chaos by MinPEL
        </span>
      </div>

    </div>
  </div>
</footer>
