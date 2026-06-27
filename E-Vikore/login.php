<?php
require_once __DIR__ . '/auth.php';
redirect_if_logged_in();

$csrfToken = get_csrf_token();
$error = $_GET['error'] ?? '';
?>

<?php
require_once __DIR__ . '/auth.php';
redirect_if_logged_in();

$csrfToken = get_csrf_token();
$error = $_GET['error'] ?? '';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login — E-Vikore</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    /* ── CSS Variables ─────────────────────────────────────────── */
    :root {
      --primary:        #16A34A;
      --primary-dark:   #166534;
      --primary-hover:  #15803D;
      --primary-light:  #DCFCE7;
      --primary-xlight: #F0FDF4;
      --bg:             #F8FAFC;
      --border:         #E2E8F0;
      --text:           #0F172A;
      --text-muted:     #64748B;
      --text-light:     #94A3B8;
      --white:          #FFFFFF;
      --error-bg:       #FEF2F2;
      --error-border:   #FECACA;
      --error-text:     #DC2626;
      --shadow-sm:      0 1px 3px rgba(0,0,0,.08), 0 1px 2px rgba(0,0,0,.05);
      --shadow-md:      0 4px 24px rgba(0,0,0,.08), 0 1px 4px rgba(0,0,0,.04);
      --shadow-lg:      0 20px 60px rgba(22,101,52,.18), 0 4px 16px rgba(0,0,0,.06);
      --radius-sm:      8px;
      --radius-md:      12px;
      --radius-lg:      20px;
      --radius-xl:      24px;
      --transition:     .2s cubic-bezier(.4,0,.2,1);
    }

    /* ── Reset & Base ──────────────────────────────────────────── */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: 'Inter', system-ui, sans-serif;
      font-size: 14px;
      color: var(--text);
      background: linear-gradient(135deg, var(--primary-xlight) 0%, var(--primary-light) 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px 16px;
    }

    /* ── Outer Card / Split Shell ──────────────────────────────── */
    .login-shell {
      width: 100%;
      max-width: 1000px;
      min-height: 620px;
      display: flex;
      border-radius: var(--radius-xl);
      overflow: hidden;
      box-shadow: var(--shadow-lg);
    }

    /* ── LEFT — Form Panel ─────────────────────────────────────── */
    .form-panel {
      flex: 0 0 55%;
      background: var(--white);
      padding: 60px 56px;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    /* Branding */
    .brand {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 36px;
    }
    .brand-icon {
      width: 48px;
      height: 48px;
      background: none;
      border-radius: var(--radius-md);
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }
    .brand-icon svg { width: 28px; height: 28px; }
    .brand-text {}
    .brand-name {
      font-size: 20px;
      font-weight: 700;
      color: var(--primary-dark);
      line-height: 1.1;
      letter-spacing: -.3px;
    }
    .brand-tagline {
      font-size: 11px;
      color: var(--text-muted);
      font-weight: 500;
      letter-spacing: .3px;
      text-transform: uppercase;
      line-height: 1.4;
      margin-top: 2px;
    }

    /* Heading */
    .form-heading {
      font-size: 28px;
      font-weight: 700;
      color: var(--text);
      letter-spacing: -.5px;
      line-height: 1.2;
      margin-bottom: 6px;
    }
    .form-subheading {
      font-size: 14px;
      color: var(--text-muted);
      margin-bottom: 32px;
      line-height: 1.5;
    }

    /* Error Alert */
    .alert-error {
      background: var(--error-bg);
      border: 1px solid var(--error-border);
      border-radius: var(--radius-md);
      padding: 12px 16px;
      margin-bottom: 24px;
      display: flex;
      align-items: flex-start;
      gap: 10px;
      color: var(--error-text);
      font-size: 13.5px;
      font-weight: 500;
    }
    .alert-error svg { flex-shrink: 0; margin-top: 1px; }

    /* Form Fields */
    .field {
      margin-bottom: 20px;
    }
    .field label {
      display: block;
      font-size: 13px;
      font-weight: 600;
      color: var(--text);
      margin-bottom: 7px;
      letter-spacing: .1px;
    }
    .input-wrap {
      position: relative;
    }
    .input-wrap svg.field-icon {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--text-light);
      pointer-events: none;
      transition: color var(--transition);
      width: 18px;
      height: 18px;
    }
    .input-wrap input {
      width: 100%;
      height: 48px;
      padding: 0 44px 0 42px;
      border: 1.5px solid var(--border);
      border-radius: var(--radius-md);
      font-family: inherit;
      font-size: 14px;
      color: var(--text);
      background: var(--white);
      outline: none;
      transition: border-color var(--transition), box-shadow var(--transition);
      -webkit-appearance: none;
    }
    .input-wrap input::placeholder { color: var(--text-light); }
    .input-wrap input:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(22,163,74,.12);
    }
    .input-wrap input:focus + .field-icon,
    .input-wrap:focus-within svg.field-icon { color: var(--primary); }

    /* Password toggle */
    .toggle-pw {
      position: absolute;
      right: 14px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      cursor: pointer;
      color: var(--text-light);
      padding: 4px;
      border-radius: 6px;
      display: flex;
      align-items: center;
      transition: color var(--transition);
      line-height: 1;
    }
    .toggle-pw:hover { color: var(--primary); }
    .toggle-pw:focus-visible {
      outline: 2px solid var(--primary);
      outline-offset: 2px;
    }
    .toggle-pw svg { width: 18px; height: 18px; }
    .icon-eye-off { display: none; }

    /* Submit Button */
    .btn-login {
      width: 100%;
      height: 48px;
      background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
      border: none;
      border-radius: var(--radius-md);
      font-family: inherit;
      font-size: 15px;
      font-weight: 600;
      color: var(--white);
      cursor: pointer;
      margin-top: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      letter-spacing: .1px;
      transition: background var(--transition), transform var(--transition), box-shadow var(--transition);
      box-shadow: 0 2px 8px rgba(22,101,52,.25);
    }
    .btn-login:hover:not(:disabled) {
      background: linear-gradient(135deg, var(--primary-hover) 0%, #14532D 100%);
      box-shadow: 0 4px 14px rgba(22,101,52,.35);
      transform: translateY(-1px);
    }
    .btn-login:active:not(:disabled) { transform: translateY(0); }
    .btn-login:disabled {
      opacity: .75;
      cursor: not-allowed;
      transform: none;
    }

    /* Spinner */
    .spinner {
      width: 18px;
      height: 18px;
      border: 2.5px solid rgba(255,255,255,.35);
      border-top-color: var(--white);
      border-radius: 50%;
      animation: spin .7s linear infinite;
      display: none;
      flex-shrink: 0;
    }
    @keyframes spin { to { transform: rotate(360deg); } }

    /* Footer */
    .form-footer {
      margin-top: 32px;
      text-align: center;
      font-size: 12px;
      color: var(--text-light);
    }
    .form-footer span {
      display: inline-flex;
      align-items: center;
      gap: 5px;
    }
    .footer-dot {
      width: 4px; height: 4px;
      background: var(--primary);
      border-radius: 50%;
      display: inline-block;
    }

    /* ── RIGHT — Illustration Panel ────────────────────────────── */
    .illus-panel {
      flex: 0 0 45%;
      background: var(--primary-dark);
      position: relative;
      overflow: hidden;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: flex-end;
      padding: 40px;
    }

    .illus-panel .panel-bg-svg {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
    }

    .illus-caption {
      position: relative;
      z-index: 2;
      text-align: center;
      color: var(--white);
    }
    .illus-caption h3 {
      font-size: 22px;
      font-weight: 700;
      letter-spacing: -.4px;
      line-height: 1.25;
      margin-bottom: 8px;
    }
    .illus-caption p {
      font-size: 13px;
      color: rgba(255,255,255,.65);
      line-height: 1.55;
      max-width: 260px;
      margin: 0 auto;
    }

    /* ── Responsive ─────────────────────────────────────────────── */
    @media (max-width: 767px) {
      body { padding: 16px; align-items: flex-start; }
      .login-shell {
        flex-direction: column;
        max-width: 480px;
        min-height: auto;
        margin: 0 auto;
      }
      .illus-panel { display: none; }
      .form-panel {
        flex: none;
        padding: 40px 32px 48px;
      }
    }
    @media (max-width: 400px) {
      .form-panel { padding: 32px 20px 40px; }
    }
  </style>
</head>
<body>

  <div class="login-shell">

    <!-- ══ LEFT: Form Panel ══ -->
    <div class="form-panel">
       <!-- Branding -->
<div class="brand">
    <div class="brand-icon">
        <img src="logo.svg" alt="E-Vikore Logo" style="width:70px; height:70px; object-fit:contain;">
    </div>

    <div class="brand-text">
        <div class="brand-name">E-Vikore</div>
        <div class="brand-tagline">Sistem Pendukung Keputusan Energi Terbarukan</div>
    </div>
</div>

      <!-- Heading -->
      <h1 class="form-heading">Selamat datang</h1>
      <p class="form-subheading">Masuk untuk mengelola data dan analisis VIKOR.</p>

      <!-- Error message from PHP -->
      <?php if ($error === 'invalid'): ?>
        <div class="alert-error" role="alert">
          <svg viewBox="0 0 20 20" fill="currentColor" width="16" height="16">
            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
          </svg>
          Username atau password salah. Periksa kembali dan coba lagi.
        </div>
      <?php elseif ($error === 'csrf'): ?>
        <div class="alert-error" role="alert">
          <svg viewBox="0 0 20 20" fill="currentColor" width="16" height="16">
            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
          </svg>
          Terjadi kesalahan validasi. Silakan muat ulang halaman.
        </div>
      <?php endif; ?>

      <!-- Login Form — action/method/names unchanged -->
      <form id="loginForm" action="proses-login.php" method="post" autocomplete="off">

        <!-- Username -->
        <div class="field">
          <label for="username">Username</label>
          <div class="input-wrap">
            <svg class="field-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6">
              <path stroke-linecap="round" stroke-linejoin="round" d="M10 10a3.5 3.5 0 100-7 3.5 3.5 0 000 7zm-6 7a6 6 0 0112 0"/>
            </svg>
            <input
              type="text"
              name="username"
              id="username"
              placeholder="Masukkan username"
              required
              autofocus
              maxlength="255"
              pattern="[A-Za-z0-9_-]+"
              title="Hanya huruf, angka, dash, underscore"
              autocomplete="username"
            >
          </div>
        </div>

        <!-- Password -->
        <div class="field">
          <label for="password">Password</label>
          <div class="input-wrap">
            <svg class="field-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6">
              <rect x="4" y="8" width="12" height="10" rx="2" stroke-linecap="round" stroke-linejoin="round"/>
              <path stroke-linecap="round" stroke-linejoin="round" d="M7 8V6a3 3 0 016 0v2"/>
              <circle cx="10" cy="13" r="1.2" fill="currentColor" stroke="none"/>
            </svg>
            <input
              type="password"
              name="password"
              id="password"
              placeholder="Masukkan password"
              required
              maxlength="255"
              autocomplete="current-password"
            >
            <button type="button" class="toggle-pw" id="togglePw" aria-label="Tampilkan password">
              <!-- Eye open -->
              <svg class="icon-eye-on" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2 10s3-6 8-6 8 6 8 6-3 6-8 6-8-6-8-6z"/>
                <circle cx="10" cy="10" r="2.5" stroke-linecap="round"/>
              </svg>
              <!-- Eye off -->
              <svg class="icon-eye-off" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l14 14M7.07 7.07A5.97 5.97 0 004 10s3 5.5 8 5.5c1.08 0 2.1-.25 3-.68M13 13a5.97 5.97 0 001.93-3C14 7 11 4.5 8 4.5c-.36 0-.71.03-1.06.08"/>
              </svg>
            </button>
          </div>
        </div>

        <!-- CSRF token — unchanged -->
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

        <!-- Submit -->
        <button type="submit" class="btn-login" id="btnLogin">
          <div class="spinner" id="spinner"></div>
          <span id="btnText">Masuk</span>
        </button>

      </form>

      <div class="form-footer">
        <span>
          <span class="footer-dot"></span>
          E-Vikore &copy; <?php echo date('Y'); ?>
          <span class="footer-dot"></span>
        </span>
      </div>

    </div><!-- /form-panel -->

    <!-- ══ RIGHT: Illustration Panel ══ -->
    <div class="illus-panel" aria-hidden="true">

      <!-- Abstract SVG — green energy theme: leaves, organic flows, energy arcs -->
      <svg class="panel-bg-svg" viewBox="0 0 450 700" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid slice">
        <defs>
          <radialGradient id="rg1" cx="60%" cy="30%" r="65%">
            <stop offset="0%" stop-color="#22C55E" stop-opacity=".22"/>
            <stop offset="100%" stop-color="#14532D" stop-opacity="0"/>
          </radialGradient>
          <radialGradient id="rg2" cx="30%" cy="80%" r="55%">
            <stop offset="0%" stop-color="#4ADE80" stop-opacity=".16"/>
            <stop offset="100%" stop-color="#166534" stop-opacity="0"/>
          </radialGradient>
          <linearGradient id="lg1" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#4ADE80" stop-opacity=".55"/>
            <stop offset="100%" stop-color="#16A34A" stop-opacity=".15"/>
          </linearGradient>
          <linearGradient id="lg2" x1="0" y1="1" x2="1" y2="0">
            <stop offset="0%" stop-color="#86EFAC" stop-opacity=".4"/>
            <stop offset="100%" stop-color="#22C55E" stop-opacity=".1"/>
          </linearGradient>
          <linearGradient id="lg3" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#4ADE80" stop-opacity=".6"/>
            <stop offset="100%" stop-color="#4ADE80" stop-opacity="0"/>
          </linearGradient>
          <filter id="blur1">
            <feGaussianBlur stdDeviation="28"/>
          </filter>
          <filter id="blur2">
            <feGaussianBlur stdDeviation="18"/>
          </filter>
        </defs>

        <!-- Base dark fill -->
        <rect width="450" height="700" fill="#14532D"/>

        <!-- Ambient glow blobs -->
        <circle cx="310" cy="190" r="180" fill="url(#rg1)" filter="url(#blur1)"/>
        <circle cx="100" cy="560" r="160" fill="url(#rg2)" filter="url(#blur1)"/>

        <!-- Large organic leaf shape — top right -->
        <path d="M360 -30 C420 80 450 200 380 300 C310 400 200 380 140 300 C80 220 120 80 200 20 C270 -30 310 -120 360 -30Z"
              fill="url(#lg1)" opacity=".5"/>

        <!-- Second leaf — bottom left -->
        <path d="M-40 520 C20 430 120 420 180 480 C240 540 230 640 160 680 C90 720 -30 700 -60 640 C-90 580 -100 610 -40 520Z"
              fill="url(#lg2)" opacity=".55"/>

        <!-- Energy flow curves — animated -->
        <g opacity=".5">
          <path d="M-10 400 C80 350 160 420 240 360 C320 300 380 340 460 280"
                stroke="url(#lg3)" stroke-width="1.5" fill="none" stroke-dasharray="6 5">
            <animate attributeName="stroke-dashoffset" from="0" to="-44" dur="3s" repeatCount="indefinite"/>
          </path>
          <path d="M-10 440 C70 380 170 460 250 390 C330 320 390 370 460 320"
                stroke="url(#lg3)" stroke-width="1" fill="none" stroke-dasharray="4 6" opacity=".6">
            <animate attributeName="stroke-dashoffset" from="0" to="-40" dur="4s" repeatCount="indefinite"/>
          </path>
          <path d="M20 480 C100 420 200 500 280 430 C360 360 420 400 460 360"
                stroke="url(#lg3)" stroke-width=".8" fill="none" stroke-dasharray="3 7" opacity=".4">
            <animate attributeName="stroke-dashoffset" from="0" to="-40" dur="5s" repeatCount="indefinite"/>
          </path>
        </g>

        <!-- Leaf cluster — center -->
        <g transform="translate(225,350) rotate(-15)">
          <!-- Main leaf -->
          <path d="M0 0 C-30 -60 -15 -120 0 -150 C15 -120 30 -60 0 0Z"
                fill="#4ADE80" opacity=".35"/>
          <!-- Left sub-leaf -->
          <path d="M0 -60 C-40 -80 -60 -60 -50 -40 C-40 -20 -10 -40 0 -60Z"
                fill="#86EFAC" opacity=".3"/>
          <!-- Right sub-leaf -->
          <path d="M0 -60 C40 -80 60 -60 50 -40 C40 -20 10 -40 0 -60Z"
                fill="#86EFAC" opacity=".3"/>
          <!-- Vein -->
          <line x1="0" y1="0" x2="0" y2="-150" stroke="#BBF7D0" stroke-width=".8" opacity=".5"/>
          <line x1="0" y1="-60" x2="-50" y2="-40" stroke="#BBF7D0" stroke-width=".6" opacity=".4"/>
          <line x1="0" y1="-60" x2="50" y2="-40" stroke="#BBF7D0" stroke-width=".6" opacity=".4"/>
        </g>

        <!-- Secondary leaf cluster — upper left -->
        <g transform="translate(80,200) rotate(30)">
          <path d="M0 0 C-20 -45 -10 -90 0 -110 C10 -90 20 -45 0 0Z"
                fill="#22C55E" opacity=".3"/>
          <path d="M0 -45 C-28 -58 -42 -42 -36 -28 C-28 -14 -8 -28 0 -45Z"
                fill="#86EFAC" opacity=".22"/>
          <path d="M0 -45 C28 -58 42 -42 36 -28 C28 -14 8 -28 0 -45Z"
                fill="#86EFAC" opacity=".22"/>
          <line x1="0" y1="0" x2="0" y2="-110" stroke="#BBF7D0" stroke-width=".7" opacity=".4"/>
        </g>

        <!-- Small accent leaf — bottom right -->
        <g transform="translate(370,580) rotate(-40)">
          <path d="M0 0 C-16 -36 -8 -72 0 -88 C8 -72 16 -36 0 0Z"
                fill="#4ADE80" opacity=".28"/>
          <line x1="0" y1="0" x2="0" y2="-88" stroke="#BBF7D0" stroke-width=".6" opacity=".35"/>
        </g>

        <!-- Geometric energy hexagons — abstract solar panels / cells -->
        <g opacity=".18">
          <polygon points="290,130 310,117 330,130 330,156 310,169 290,156" stroke="#86EFAC" stroke-width="1" fill="none"/>
          <polygon points="330,130 350,117 370,130 370,156 350,169 330,156" stroke="#86EFAC" stroke-width="1" fill="none"/>
          <polygon points="310,156 330,143 350,156 350,182 330,195 310,182" stroke="#86EFAC" stroke-width="1" fill="none"/>
        </g>

        <!-- Orbiting dots — energy particles -->
        <circle r="3.5" fill="#86EFAC" opacity=".7">
          <animateMotion dur="8s" repeatCount="indefinite"
            path="M225,350 C255,300 295,290 305,330 C315,370 275,400 225,350Z"/>
        </circle>
        <circle r="2.5" fill="#4ADE80" opacity=".6">
          <animateMotion dur="11s" repeatCount="indefinite" begin="-3s"
            path="M225,350 C185,310 165,340 185,380 C205,420 245,400 225,350Z"/>
        </circle>
        <circle r="2" fill="#BBF7D0" opacity=".5">
          <animateMotion dur="6s" repeatCount="indefinite" begin="-1.5s"
            path="M80,200 C100,160 130,160 120,200 C110,240 70,240 80,200Z"/>
        </circle>

        <!-- Circular arc rings — solar / orbital theme -->
        <circle cx="225" cy="350" r="80" stroke="#4ADE80" stroke-width=".8" fill="none" opacity=".2" stroke-dasharray="10 8"/>
        <circle cx="225" cy="350" r="110" stroke="#22C55E" stroke-width=".6" fill="none" opacity=".12" stroke-dasharray="6 10"/>

        <!-- Subtle grid lines — data/precision feel -->
        <g stroke="#4ADE80" stroke-width=".4" opacity=".08">
          <line x1="0" y1="100" x2="450" y2="100"/>
          <line x1="0" y1="200" x2="450" y2="200"/>
          <line x1="0" y1="300" x2="450" y2="300"/>
          <line x1="0" y1="400" x2="450" y2="400"/>
          <line x1="0" y1="500" x2="450" y2="500"/>
          <line x1="0" y1="600" x2="450" y2="600"/>
          <line x1="100" y1="0" x2="100" y2="700"/>
          <line x1="200" y1="0" x2="200" y2="700"/>
          <line x1="300" y1="0" x2="300" y2="700"/>
          <line x1="400" y1="0" x2="400" y2="700"/>
        </g>

      </svg><!-- /panel-bg-svg -->

      <div class="illus-caption">
        <h3>Energi Bersih,<br>Keputusan Cerdas</h3>
        <p>Platform analisis VIKOR untuk mendukung pemilihan sumber energi terbarukan terbaik.</p>
      </div>

    </div><!-- /illus-panel -->

  </div><!-- /login-shell -->

  <script>
    // ── Password show/hide toggle ─────────────────────────────
    (function () {
      var btn    = document.getElementById('togglePw');
      var input  = document.getElementById('password');
      var eyeOn  = btn.querySelector('.icon-eye-on');
      var eyeOff = btn.querySelector('.icon-eye-off');

      btn.addEventListener('click', function () {
        var isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        eyeOn.style.display  = isHidden ? 'none'         : '';
        eyeOff.style.display = isHidden ? ''             : 'none';
        btn.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
      });
    }());

    // ── Loading state on submit (no preventDefault) ───────────
    (function () {
      var form    = document.getElementById('loginForm');
      var btn     = document.getElementById('btnLogin');
      var spinner = document.getElementById('spinner');
      var btnText = document.getElementById('btnText');

      form.addEventListener('submit', function () {
        btn.disabled          = true;
        spinner.style.display = 'block';
        btnText.textContent   = 'Memproses…';
      });
    }());
  </script>

</body>
</html>