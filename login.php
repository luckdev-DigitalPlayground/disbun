<?php
require __DIR__ . '/includes/config.php';

$pageTitle = 'Disbunda Sulut - Login Admin';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';

  $loggedIn = false;

  // Jika MySQL digunakan dan class tersedia, cek user dari tabel users
  if (defined('USE_MYSQL') && USE_MYSQL && class_exists('DatabaseMySQL')) {
    $user = DatabaseMySQL::getUserByUsername($username);
    if ($user) {
      $hash = $user['password'] ?? '';
      if ($hash !== '' && password_verify($password, $hash)) {
        // cek apakah ada flag is_active (beberapa instalasi mungkin belum punya kolom ini)
        if (isset($user['is_active']) && !$user['is_active']) {
          $error = 'Akun tidak aktif.';
        } else {
          $_SESSION['user_id'] = $user['id'] ?? null;
          $_SESSION['username'] = $user['username'] ?? $username;
          $_SESSION['nama_lengkap'] = $user['nama_lengkap'] ?? null;
          $_SESSION['role'] = $user['role'] ?? null;
          $_SESSION['daerah'] = $user['daerah'] ?? null;
          $loggedIn = true;
          // redirect berdasarkan role
          if (($user['role'] ?? '') === 'petugas') {
            redirect('admin/sig-peta.php');
          } else {
            redirect('admin/dashboard.php');
          }
        }
      } else {
        $error = 'Username atau password salah.';
      }
    }
  }

  // Fallback legacy admin user
  if (!$loggedIn) {
    if ($username === ADMIN_USER && password_verify($password, ADMIN_PASS)) {
    // set session keys compatible with requireLogin()
    $_SESSION['user_id'] = 1;
      $_SESSION['username'] = $username;
      $_SESSION['nama_lengkap'] = 'Administrator';
      $_SESSION['role'] = defined('ROLE_SUPER_ADMIN') ? ROLE_SUPER_ADMIN : 'super_admin';
      redirect('admin/dashboard.php');
    } else {
      if ($error === '') $error = 'Username atau password salah.';
    }
  }
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="description" content="Login admin Disbunda Sulut - Portal Resmi Dinas Perkebunan Provinsi Sulawesi Utara" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <style>
      *, *::before, *::after {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
      }

      :root {
        --green-50:  #f0faf2;
        --green-100: #dcf2e3;
        --green-200: #b9e4c6;
        --green-400: #4caf70;
        --green-500: #2f8f46;
        --green-600: #236b35;
        --green-700: #1a5029;
        --green-800: #12381d;
        --green-900: #0a2212;
        --gold:      #e8c55a;
        --gold-dark: #c9a63a;
        --white:     #ffffff;
        --gray-100:  #f5f7f5;
        --gray-200:  #e8ede9;
        --gray-500:  #6b7b6d;
        --gray-700:  #374437;
        --shadow-sm: 0 2px 8px rgba(10, 34, 18, 0.08);
        --shadow-md: 0 8px 32px rgba(10, 34, 18, 0.14);
        --shadow-lg: 0 20px 60px rgba(10, 34, 18, 0.22);
        --radius-sm: 10px;
        --radius-md: 16px;
        --radius-lg: 24px;
        --radius-xl: 32px;
      }

      html, body {
        height: 100%;
        font-family: 'Inter', 'Plus Jakarta Sans', system-ui, sans-serif;
      }

      body {
        display: flex;
        min-height: 100vh;
        background: var(--green-900);
        overflow: hidden;
      }

      /* ─── LEFT PANEL ─────────────────────────────────────────────── */
      .left-panel {
        flex: 1.1;
        position: relative;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        padding: 48px;
        overflow: hidden;
      }

      .left-panel-bg {
        position: absolute;
        inset: 0;
        background: url('assets/plantation_hero_bg.png') center/cover no-repeat;
        z-index: 0;
      }

      .left-panel-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(
          160deg,
          rgba(10, 34, 18, 0.25) 0%,
          rgba(18, 56, 29, 0.55) 40%,
          rgba(10, 34, 18, 0.88) 100%
        );
        z-index: 1;
      }

      /* Animated floating orbs */
      .orb {
        position: absolute;
        border-radius: 50%;
        filter: blur(60px);
        opacity: 0.28;
        z-index: 1;
        animation: floatOrb 12s ease-in-out infinite alternate;
      }
      .orb-1 {
        width: 340px; height: 340px;
        top: -80px; left: -80px;
        background: radial-gradient(circle, #4caf70, #1a5029);
        animation-duration: 14s;
      }
      .orb-2 {
        width: 220px; height: 220px;
        top: 40%; right: -60px;
        background: radial-gradient(circle, #e8c55a, #2f8f46);
        animation-duration: 10s;
        animation-delay: -4s;
      }
      .orb-3 {
        width: 180px; height: 180px;
        bottom: 80px; left: 30%;
        background: radial-gradient(circle, #2f8f46, #0a2212);
        animation-duration: 16s;
        animation-delay: -7s;
      }
      @keyframes floatOrb {
        0%   { transform: translate(0, 0) scale(1); }
        100% { transform: translate(30px, 20px) scale(1.12); }
      }

      /* Particle dots */
      .particles {
        position: absolute;
        inset: 0;
        z-index: 1;
        overflow: hidden;
      }
      .particle {
        position: absolute;
        width: 3px; height: 3px;
        border-radius: 50%;
        background: rgba(255,255,255,0.5);
        animation: particleFloat linear infinite;
      }

      @keyframes particleFloat {
        0%   { transform: translateY(100vh) rotate(0deg); opacity: 0; }
        10%  { opacity: 1; }
        90%  { opacity: 1; }
        100% { transform: translateY(-100px) rotate(720deg); opacity: 0; }
      }

      .left-content {
        position: relative;
        z-index: 2;
      }

      .brand-badge {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        background: rgba(255,255,255,0.12);
        backdrop-filter: blur(12px);
        border: 1px solid rgba(255,255,255,0.2);
        border-radius: 50px;
        padding: 8px 16px 8px 8px;
        margin-bottom: 24px;
      }

      .brand-badge img {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        object-fit: contain;
        background: white;
        padding: 3px;
      }

      .brand-badge span {
        color: white;
        font-size: 0.8rem;
        font-weight: 600;
        letter-spacing: 0.03em;
        text-transform: uppercase;
      }

      .left-headline {
        font-size: clamp(2rem, 3.5vw, 3rem);
        font-weight: 800;
        color: white;
        line-height: 1.15;
        margin-bottom: 16px;
        letter-spacing: -0.02em;
      }

      .left-headline em {
        font-style: normal;
        color: var(--gold);
      }

      .left-desc {
        color: rgba(255,255,255,0.72);
        font-size: 0.95rem;
        line-height: 1.7;
        max-width: 380px;
        margin-bottom: 32px;
      }

      .stats-row {
        display: flex;
        gap: 20px;
        flex-wrap: wrap;
      }

      .stat-item {
        display: flex;
        flex-direction: column;
        gap: 2px;
      }

      .stat-value {
        font-size: 1.5rem;
        font-weight: 800;
        color: var(--gold);
        line-height: 1;
      }

      .stat-label {
        font-size: 0.72rem;
        color: rgba(255,255,255,0.6);
        text-transform: uppercase;
        letter-spacing: 0.06em;
        font-weight: 500;
      }

      .stat-divider {
        width: 1px;
        background: rgba(255,255,255,0.18);
        align-self: stretch;
      }

      /* ─── RIGHT PANEL ─────────────────────────────────────────────── */
      .right-panel {
        width: 480px;
        min-width: 380px;
        background: var(--white);
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: 48px 44px;
        position: relative;
        overflow: hidden;
        box-shadow: -20px 0 60px rgba(10,34,18,0.3);
      }

      .right-panel::before {
        content: '';
        position: absolute;
        top: -120px;
        right: -120px;
        width: 280px;
        height: 280px;
        border-radius: 50%;
        background: radial-gradient(circle, var(--green-50), transparent 70%);
        pointer-events: none;
      }

      .right-panel::after {
        content: '';
        position: absolute;
        bottom: -80px;
        left: -80px;
        width: 200px;
        height: 200px;
        border-radius: 50%;
        background: radial-gradient(circle, var(--green-50), transparent 70%);
        pointer-events: none;
      }

      .login-header {
        margin-bottom: 36px;
        position: relative;
        z-index: 1;
      }

      .login-icon-wrap {
        width: 56px;
        height: 56px;
        border-radius: var(--radius-md);
        background: linear-gradient(135deg, var(--green-500), var(--green-700));
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 20px;
        box-shadow: 0 8px 20px rgba(47, 143, 70, 0.3);
      }

      .login-icon-wrap i {
        font-size: 1.4rem;
        color: white;
      }

      .login-title {
        font-size: 1.75rem;
        font-weight: 800;
        color: var(--green-800);
        margin-bottom: 6px;
        letter-spacing: -0.025em;
        line-height: 1.2;
      }

      .login-subtitle {
        color: var(--gray-500);
        font-size: 0.9rem;
        line-height: 1.5;
      }

      /* ─── FORM ─────────────────────────────────────────────────────── */
      .login-form {
        display: flex;
        flex-direction: column;
        gap: 18px;
        position: relative;
        z-index: 1;
      }

      .form-group {
        display: flex;
        flex-direction: column;
        gap: 7px;
      }

      .form-group label {
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--green-700);
        letter-spacing: 0.04em;
        text-transform: uppercase;
      }

      .input-wrapper {
        position: relative;
      }

      .input-icon {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--gray-500);
        font-size: 0.95rem;
        transition: color 0.25s ease;
        pointer-events: none;
      }

      .form-group input {
        width: 100%;
        padding: 13px 14px 13px 42px;
        border: 1.5px solid var(--gray-200);
        border-radius: var(--radius-sm);
        font-family: inherit;
        font-size: 0.95rem;
        color: var(--green-800);
        background: var(--gray-100);
        transition: all 0.25s ease;
        outline: none;
      }

      .form-group input::placeholder {
        color: #b0bdb1;
      }

      .form-group input:hover {
        border-color: var(--green-200);
        background: white;
      }

      .form-group input:focus {
        border-color: var(--green-500);
        background: white;
        box-shadow: 0 0 0 4px rgba(47, 143, 70, 0.1);
      }

      .form-group input:focus + .input-icon,
      .input-wrapper:focus-within .input-icon {
        color: var(--green-500);
      }

      /* Password toggle */
      .toggle-password {
        position: absolute;
        right: 14px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        cursor: pointer;
        color: var(--gray-500);
        font-size: 0.95rem;
        padding: 4px;
        transition: color 0.2s;
        line-height: 1;
      }

      .toggle-password:hover {
        color: var(--green-500);
      }

      /* ─── ERROR ──────────────────────────────────────────────────── */
      .error-msg {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        color: #c0392b;
        background: #fff5f5;
        padding: 12px 14px;
        border-radius: var(--radius-sm);
        font-size: 0.875rem;
        border: 1.5px solid #fdc5c5;
        animation: shakeX 0.4s ease;
      }

      .error-msg i {
        flex-shrink: 0;
        font-size: 1rem;
        margin-top: 1px;
      }

      @keyframes shakeX {
        0%, 100% { transform: translateX(0); }
        20%       { transform: translateX(-6px); }
        40%       { transform: translateX(6px); }
        60%       { transform: translateX(-4px); }
        80%       { transform: translateX(4px); }
      }

      /* ─── BUTTON ──────────────────────────────────────────────────── */
      .btn-login {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        width: 100%;
        padding: 14px 24px;
        margin-top: 4px;
        background: linear-gradient(135deg, var(--green-500) 0%, var(--green-700) 100%);
        color: white;
        font-family: inherit;
        font-size: 0.95rem;
        font-weight: 700;
        letter-spacing: 0.02em;
        border: none;
        border-radius: var(--radius-sm);
        cursor: pointer;
        overflow: hidden;
        transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        box-shadow: 0 6px 20px rgba(47, 143, 70, 0.35);
      }

      .btn-login .btn-shine {
        position: absolute;
        inset: 0;
        background: linear-gradient(105deg,
          transparent 40%,
          rgba(255,255,255,0.18) 50%,
          transparent 60%
        );
        transform: translateX(-100%);
        transition: transform 0.55s ease;
      }

      .btn-login:hover .btn-shine {
        transform: translateX(100%);
      }

      .btn-login:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 32px rgba(47, 143, 70, 0.45);
        background: linear-gradient(135deg, var(--green-600) 0%, var(--green-500) 100%);
      }

      .btn-login:active {
        transform: translateY(0);
        box-shadow: 0 4px 12px rgba(47, 143, 70, 0.3);
      }

      .btn-login i {
        font-size: 1rem;
        transition: transform 0.3s ease;
      }

      .btn-login:hover i {
        transform: rotate(-15deg) scale(1.1);
      }

      .btn-login .btn-spinner {
        display: none;
        width: 18px;
        height: 18px;
        border: 2.5px solid rgba(255,255,255,0.4);
        border-top-color: white;
        border-radius: 50%;
        animation: spin 0.7s linear infinite;
      }

      @keyframes spin {
        to { transform: rotate(360deg); }
      }

      .btn-login.loading .btn-spinner { display: block; }
      .btn-login.loading .btn-icon    { display: none; }
      .btn-login.loading .btn-text    { opacity: 0.7; }

      /* ─── DIVIDER ─────────────────────────────────────────────────── */
      .divider {
        display: flex;
        align-items: center;
        gap: 12px;
        margin: 4px 0;
        color: var(--gray-500);
        font-size: 0.78rem;
        font-weight: 500;
        letter-spacing: 0.05em;
        text-transform: uppercase;
      }

      .divider::before, .divider::after {
        content: '';
        flex: 1;
        height: 1px;
        background: var(--gray-200);
      }

      /* ─── DEMO HINT ───────────────────────────────────────────────── */
      .demo-hint {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        background: linear-gradient(135deg, var(--green-50), #fffdf0);
        border: 1.5px solid var(--green-100);
        border-radius: var(--radius-sm);
        padding: 12px 14px;
        font-size: 0.82rem;
        color: var(--green-700);
        line-height: 1.5;
      }

      .demo-hint i {
        flex-shrink: 0;
        color: var(--green-500);
        font-size: 0.95rem;
        margin-top: 1px;
      }

      .demo-hint strong {
        color: var(--green-600);
        font-weight: 700;
      }

      /* ─── FOOTER ──────────────────────────────────────────────────── */
      .login-footer {
        margin-top: 24px;
        text-align: center;
        position: relative;
        z-index: 1;
      }

      .login-footer a {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: var(--green-500);
        font-size: 0.88rem;
        font-weight: 600;
        text-decoration: none;
        transition: color 0.2s;
      }

      .login-footer a:hover {
        color: var(--green-700);
      }

      .login-footer a i {
        font-size: 0.82rem;
        transition: transform 0.2s ease;
      }

      .login-footer a:hover i {
        transform: translateX(-3px);
      }

      .copyright {
        margin-top: 20px;
        font-size: 0.72rem;
        color: #c0c8c1;
        text-align: center;
        position: relative;
        z-index: 1;
      }

      /* ─── RESPONSIVE ──────────────────────────────────────────────── */
      @media (max-width: 768px) {
        body {
          flex-direction: column;
          overflow: auto;
        }

        .left-panel {
          flex: none;
          min-height: 240px;
          padding: 32px 24px 28px;
        }

        .left-headline { font-size: 1.6rem; }
        .stats-row { gap: 12px; }
        .stat-value { font-size: 1.2rem; }

        .right-panel {
          width: 100%;
          min-width: unset;
          padding: 32px 24px 40px;
          box-shadow: none;
          border-top-left-radius: 28px;
          border-top-right-radius: 28px;
          margin-top: -24px;
        }
      }

      /* ─── ENTRY ANIMATION ─────────────────────────────────────────── */
      .animate-in {
        opacity: 0;
        transform: translateY(20px);
        animation: fadeUp 0.55s ease forwards;
      }

      @keyframes fadeUp {
        to { opacity: 1; transform: translateY(0); }
      }

      .delay-1 { animation-delay: 0.08s; }
      .delay-2 { animation-delay: 0.16s; }
      .delay-3 { animation-delay: 0.24s; }
      .delay-4 { animation-delay: 0.32s; }
      .delay-5 { animation-delay: 0.4s; }
      .delay-6 { animation-delay: 0.48s; }
    </style>
  </head>
  <body>

    <!-- ══════════════ LEFT PANEL ══════════════ -->
    <div class="left-panel">
      <div class="left-panel-bg"></div>
      <div class="left-panel-overlay"></div>

      <!-- Orbs -->
      <div class="orb orb-1"></div>
      <div class="orb orb-2"></div>
      <div class="orb orb-3"></div>

      <!-- Particles -->
      <div class="particles" id="particles"></div>

      <div class="left-content">
        <div class="brand-badge">
          <img src="assets/logo.png" alt="Logo Disbun Sulut" />
          <span>Disbun Sulut</span>
        </div>

        <h1 class="left-headline">
          Portal Resmi<br>
          Dinas <em>Perkebunan</em><br>
          Sulawesi Utara
        </h1>

        <p class="left-desc">
          Sistem informasi terintegrasi untuk pengelolaan data perkebunan, 
          monitoring komoditas, dan pelayanan publik Provinsi Sulawesi Utara.
        </p>

        <div class="stats-row">
          <div class="stat-item">
            <span class="stat-value">15+</span>
            <span class="stat-label">Kabupaten / Kota</span>
          </div>
          <div class="stat-divider"></div>
          <div class="stat-item">
            <span class="stat-value">8</span>
            <span class="stat-label">Komoditas Utama</span>
          </div>
          <div class="stat-divider"></div>
          <div class="stat-item">
            <span class="stat-value">24/7</span>
            <span class="stat-label">Layanan Online</span>
          </div>
        </div>
      </div>
    </div>

    <!-- ══════════════ RIGHT PANEL ══════════════ -->
    <div class="right-panel">

      <div class="login-header animate-in delay-1">
        <div class="login-icon-wrap">
          <i class="fas fa-shield-halved"></i>
        </div>
        <h1 class="login-title">Masuk ke Dashboard</h1>
        <p class="login-subtitle">Gunakan kredensial admin Anda untuk melanjutkan</p>
      </div>

      <?php if ($error !== ''): ?>
        <div class="error-msg animate-in" role="alert">
          <i class="fas fa-circle-exclamation"></i>
          <span><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
      <?php endif; ?>

      <form method="post" action="login.php" class="login-form" novalidate id="loginForm">

        <div class="form-group animate-in delay-2">
          <label for="username">Username</label>
          <div class="input-wrapper">
            <input
              type="text"
              id="username"
              name="username"
              placeholder="Masukkan username..."
              required
              autofocus
              autocomplete="username"
            />
            <i class="fas fa-user input-icon"></i>
          </div>
        </div>

        <div class="form-group animate-in delay-3">
          <label for="password">Password</label>
          <div class="input-wrapper">
            <input
              type="password"
              id="password"
              name="password"
              placeholder="Masukkan password..."
              required
              autocomplete="current-password"
            />
            <i class="fas fa-lock input-icon"></i>
            <button type="button" class="toggle-password" id="togglePass" aria-label="Tampilkan password">
              <i class="fas fa-eye" id="toggleIcon"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn-login animate-in delay-4" id="loginBtn">
          <div class="btn-shine"></div>
          <div class="btn-spinner"></div>
          <i class="fas fa-arrow-right-to-bracket btn-icon"></i>
          <span class="btn-text">Login Sekarang</span>
        </button>

      </form>

      <div class="login-footer animate-in delay-6">
        <a href="index.php">
          <i class="fas fa-arrow-left"></i>
          Kembali ke Beranda
        </a>
      </div>

      <p class="copyright animate-in delay-6">
        &copy; <?php echo date('Y'); ?> Dinas Perkebunan Sulawesi Utara. Hak cipta dilindungi.
      </p>
    </div>

    <script>
      // ── Particle generator ──────────────────────────────────────────
      (function () {
        const container = document.getElementById('particles');
        const count = 28;
        for (let i = 0; i < count; i++) {
          const p = document.createElement('div');
          p.className = 'particle';
          const size = Math.random() * 3 + 1.5;
          p.style.cssText = `
            left: ${Math.random() * 100}%;
            width: ${size}px;
            height: ${size}px;
            animation-duration: ${Math.random() * 14 + 10}s;
            animation-delay: ${Math.random() * -18}s;
            opacity: ${Math.random() * 0.6 + 0.2};
          `;
          container.appendChild(p);
        }
      })();

      // ── Toggle password visibility ──────────────────────────────────
      const toggleBtn  = document.getElementById('togglePass');
      const passInput  = document.getElementById('password');
      const toggleIcon = document.getElementById('toggleIcon');

      toggleBtn.addEventListener('click', () => {
        const visible = passInput.type === 'text';
        passInput.type = visible ? 'password' : 'text';
        toggleIcon.className = visible ? 'fas fa-eye' : 'fas fa-eye-slash';
      });

      // ── Loading state on submit ─────────────────────────────────────
      document.getElementById('loginForm').addEventListener('submit', function () {
        const btn = document.getElementById('loginBtn');
        btn.classList.add('loading');
        btn.disabled = true;
      });
    </script>
  </body>
</html>
