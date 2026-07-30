    <footer class="site-footer">
      <div class="container">
        <div class="footer-grid">

          <!-- Brand Column -->
          <div class="footer-brand reveal">
            <div class="footer-brand-logo">
              <img src="get-logo.php" alt="Logo Disbunda Sulut" />
              <strong>DINAS PERKEBUNAN<br>PROVINSI SULAWESI UTARA</strong>
            </div>
            <p>
              Berkomitmen memperkuat sektor perkebunan melalui pembinaan profesional,
              inovasi berkelanjutan, dan kolaborasi lintas pemangku kepentingan
              untuk kesejahteraan petani.
            </p>
            <div class="footer-social" aria-label="Media sosial Disbunda">
              <?php
                $socialMedia = SOCIAL_MEDIA;
                foreach ($socialMedia as $platform => $data):
              ?>
                <a
                  href="<?php echo htmlspecialchars($data['url'], ENT_QUOTES, 'UTF-8'); ?>"
                  aria-label="<?php echo htmlspecialchars($data['name'], ENT_QUOTES, 'UTF-8'); ?>"
                  title="Ikuti kami di <?php echo htmlspecialchars($data['name'], ENT_QUOTES, 'UTF-8'); ?>"
                  target="_blank"
                  rel="noopener noreferrer"
                >
                  <i class="<?php echo htmlspecialchars($data['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                </a>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- Navigasi Cepat -->
          <div class="footer-col reveal reveal-delay-1">
            <h4>Navigasi</h4>
            <ul>
              <li><a href="index.php"><i class="fas fa-home" style="margin-right:6px;opacity:.6;"></i>Beranda</a></li>
              <li><a href="profil.php"><i class="fas fa-building" style="margin-right:6px;opacity:.6;"></i>Profil Instansi</a></li>
              <li><a href="berita.php"><i class="fas fa-newspaper" style="margin-right:6px;opacity:.6;"></i>Berita & Informasi</a></li>
              <li><a href="statistik.php"><i class="fas fa-chart-bar" style="margin-right:6px;opacity:.6;"></i>Statistik Perkebunan</a></li>
              <li><a href="peta-publik.php"><i class="fas fa-map-marked-alt" style="margin-right:6px;opacity:.6;"></i>Peta Perkebunan</a></li>
              <li><a href="galeri.php"><i class="fas fa-images" style="margin-right:6px;opacity:.6;"></i>Galeri Kegiatan</a></li>
              <li><a href="agenda.php"><i class="fas fa-calendar-alt" style="margin-right:6px;opacity:.6;"></i>Agenda Kegiatan</a></li>
              <li><a href="pengaduan.php"><i class="fas fa-bullhorn" style="margin-right:6px;opacity:.6;"></i>Layanan Pengaduan</a></li>
              <li><a href="faq.php"><i class="fas fa-question-circle" style="margin-right:6px;opacity:.6;"></i>FAQ</a></li>
              <li><a href="kontak.php"><i class="fas fa-phone-alt" style="margin-right:6px;opacity:.6;"></i>Kontak</a></li>
            </ul>
          </div>

          <!-- Instansi Terkait -->
          <div class="footer-col reveal reveal-delay-2">
            <h4>Instansi Terkait</h4>
            <ul>
              <li><a href="https://sulutprov.go.id/" target="_blank" rel="noopener">Pemerintah Provinsi Sulut</a></li>
              <li><a href="https://pertanian.go.id/" target="_blank" rel="noopener">Kementerian Pertanian RI</a></li>
              <li><a href="https://ditjenbun.pertanian.go.id/" target="_blank" rel="noopener">Ditjen Perkebunan</a></li>
              <li><a href="https://ppid.pertanian.go.id/" target="_blank" rel="noopener">PPID Kementan</a></li>
              <li><a href="https://www.bps.go.id/" target="_blank" rel="noopener">Badan Pusat Statistik</a></li>
            </ul>
            <h4 style="margin-top: 24px;">Layanan Publik</h4>
            <ul>
              <li><a href="unduhan.php">Unduhan Dokumen</a></li>
              <li><a href="faq.php">Pertanyaan Umum</a></li>
              <li><a href="pengaduan.php">Sampaikan Pengaduan</a></li>
            </ul>
          </div>

          <!-- Kontak -->
          <div class="footer-col reveal reveal-delay-3">
            <h4>Kontak Kami</h4>
            <div class="footer-contact-item">
              <i class="fas fa-map-marker-alt"></i>
              <span>Kalasey Dua, Kecamatan Mandolang,<br>Kabupaten Minahasa,<br>Sulawesi Utara</span>
            </div>
            <div class="footer-contact-item">
              <i class="fas fa-phone-alt"></i>
              <span><strong>(0431) 123456</strong></span>
            </div>
            <div class="footer-contact-item">
              <i class="fas fa-envelope"></i>
              <span><strong>disbunda@sulutprov.go.id</strong></span>
            </div>
            <div class="footer-contact-item">
              <i class="fas fa-clock"></i>
              <span>Senin – Jumat<br><strong>08.00 – 17.00 WITA</strong></span>
            </div>
          </div>

        </div><!-- /.footer-grid -->
      </div><!-- /.container -->

      <div class="footer-bottom">
        <div class="container" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;width:100%;">
          <p class="copyright">
            &copy; <?php echo date('Y'); ?> Dinas Perkebunan Daerah Provinsi Sulawesi Utara. Hak cipta dilindungi.
          </p>
          <div class="footer-bottom-links">
            <a href="faq.php">FAQ</a>
            <a href="kontak.php">Kontak</a>
            <a href="pengaduan.php">Pengaduan</a>
            <a href="login.php">Login</a>
          </div>
        </div>
      </div>
    </footer>

    <script src="script.js"></script>
  </body>
</html>
