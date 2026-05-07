<?php
// index.php — Halaman Login
session_start();
require_once 'config/db.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: pages/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username && $password) {
        $admin = dbFetchOne($conn,
            "SELECT * FROM tb_admin WHERE username = ? AND password = MD5(?)",
            [$username, $password], 'ss'
        );
        if ($admin) {
            $_SESSION['admin_id']   = $admin['id'];
            $_SESSION['admin_nama'] = $admin['nama'];
            $_SESSION['admin_user'] = $admin['username'];
            header('Location: pages/dashboard.php');
            exit;
        } else {
            $error = 'Username atau password salah.';
        }
    } else {
        $error = 'Isi username dan password terlebih dahulu.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — Azhar Tani Mandiri</title>
  <link rel="manifest" href="manifest.json">
  <!-- TIDAK pakai style.css agar tidak ditimpa -->
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    html, body {
      height: 100%;
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
      background: #fff;
      overflow-x: hidden;
    }

    /* ════════════════════════════
       WRAPPER UTAMA — SPLIT 2 KOLOM
    ════════════════════════════ */
    .lp-wrap {
      display: flex !important;
      min-height: 100vh;
      flex-direction: row !important;
      align-items: stretch !important;
      justify-content: flex-start !important;
      padding: 0 !important;
    }

    /* ════════════════════════════
       PANEL KIRI — BRANDING
    ════════════════════════════ */
    .lp-left {
      flex: 1;
      background: #0d3320;
      display: flex;
      flex-direction: column;
      justify-content: center;
      padding: 60px 48px;
      position: relative;
      overflow: hidden;
    }

    /* Background logo penuh dengan blur */
    .lp-bg-img {
      position: absolute;
      inset: 0;
      background-image: url('logo_sistemClustering.png');
      background-size: cover;
      background-position: center;
      filter: blur(6px) brightness(0.35) saturate(0.8);
      transform: scale(1.08);
      z-index: 0;
    }

    /* Overlay hijau gradient di atas bg */
    .lp-bg-overlay {
      position: absolute;
      inset: 0;
      background: linear-gradient(145deg,
        rgba(10,40,20,0.72) 0%,
        rgba(20,70,40,0.55) 40%,
        rgba(30,100,60,0.40) 100%
      );
      z-index: 0;
    }

    /* Dekorasi lingkaran besar */
    .lp-left .circle-big {
      position: absolute;
      width: 500px; height: 500px;
      border-radius: 50%;
      border: 80px solid rgba(255,255,255,0.04);
      top: -160px; right: -160px;
      pointer-events: none;
      z-index: 1;
    }
    .lp-left .circle-sm {
      position: absolute;
      width: 260px; height: 260px;
      border-radius: 50%;
      border: 40px solid rgba(255,255,255,0.05);
      bottom: -80px; left: -60px;
      pointer-events: none;
      z-index: 1;
    }

    /* App badge kecil */
    .lp-badge {
      display: flex;
      align-items: center;
      gap: 14px;
      margin-bottom: 48px;
      position: relative; z-index: 2;
    }
    .lp-badge-icon {
      width: 60px; height: 60px;
      background: rgba(255,255,255,0.14);
      border-radius: 16px;
      display: flex; align-items: center; justify-content: center;
      backdrop-filter: blur(4px);
    }
    .lp-badge-icon svg { width: 30px; height: 30px; fill: #fff; }
    .lp-badge-text {
      font-size: 20px; font-weight: 800;
      color: #fff; letter-spacing: .2px;
    }
    .lp-badge-sub {
      font-size: 13px; color: rgba(255,255,255,0.6);
      margin-top: 3px;
    }

    /* Judul & deskripsi */
    .lp-title {
      font-size: 42px; font-weight: 900;
      color: #fff; line-height: 1.2;
      position: relative; z-index: 2;
      margin-bottom: 14px;
      text-shadow: 0 2px 16px rgba(0,0,0,0.4);
    }
    .lp-desc {
      font-size: 16px;
      color: rgba(255,255,255,0.75);
      line-height: 1.7; max-width: 360px;
      position: relative; z-index: 2;
      margin-bottom: 32px;
    }

    /* Pills / badge bawah */
    .lp-pills {
      display: flex; gap: 10px;
      position: relative; z-index: 2;
      flex-wrap: wrap;
    }
    .lp-pill {
      padding: 8px 18px;
      background: rgba(255,255,255,0.1);
      border: 1px solid rgba(255,255,255,0.2);
      border-radius: 20px;
      font-size: 13px; font-weight: 700;
      color: rgba(255,255,255,0.9);
      letter-spacing: .5px;
      backdrop-filter: blur(4px);
    }

    /* ════════════════════════════
       PANEL KANAN — FORM LOGIN
    ════════════════════════════ */
    .lp-right {
      width: 700px;
      flex-shrink: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 48px 56px;
      background: #fff;
    }

    .lp-form { width: 100%; }

    .lp-form-head { margin-bottom: 36px; }
    .lp-form-head h2 {
      font-size: 34px; font-weight: 900;
      color: #0d1f14; letter-spacing: -.5px;
    }
    .lp-form-head p {
      font-size: 15px; color: #8a9a90;
      margin-top: 8px; line-height: 1.5;
    }

    /* Field grup */
    .fg { margin-bottom: 22px; }
    .fg label {
      display: block;
      font-size: 12px; font-weight: 700;
      color: #4a5568; margin-bottom: 9px;
      text-transform: uppercase; letter-spacing: .7px;
    }
    .fg-inner {
      position: relative;
    }
    .fg-icon {
      position: absolute; left: 16px; top: 50%;
      transform: translateY(-50%);
      color: #b0bec5;
      display: flex; align-items: center;
    }
    .fg-icon svg { width: 18px; height: 18px; }
    .fg input {
      width: 100%;
      padding: 15px 16px 15px 46px;
      border: 1.5px solid #e8edf0;
      border-radius: 12px;
      font-size: 15px; color: #0d1f14;
      outline: none;
      background: #f8faf9;
      transition: border-color .2s, box-shadow .2s, background .2s;
    }
    .fg input:focus {
      border-color: #2d6a4f;
      background: #fff;
      box-shadow: 0 0 0 3px rgba(45,106,79,0.12);
    }
    .fg input::placeholder { color: #b0bec5; }

    /* Toggle mata password */
    .pw-eye {
      position: absolute; right: 16px; top: 50%;
      transform: translateY(-50%);
      cursor: pointer; color: #b0bec5;
      background: none; border: none;
      display: flex; align-items: center;
      padding: 4px; transition: color .2s;
    }
    .pw-eye:hover { color: #2d6a4f; }
    .pw-eye svg { width: 19px; height: 19px; }

    /* Tombol login */
    .btn-masuk {
      width: 100%; padding: 17px;
      background: #2d6a4f; color: #fff;
      border: none; border-radius: 12px;
      font-size: 16px; font-weight: 700;
      cursor: pointer; margin-top: 8px;
      display: flex; align-items: center; justify-content: center;
      gap: 8px;
      transition: background .2s, transform .1s, box-shadow .2s;
      box-shadow: 0 4px 16px rgba(45,106,79,0.35);
    }
    .btn-masuk:hover {
      background: #1a4731;
      box-shadow: 0 6px 20px rgba(45,106,79,0.45);
    }
    .btn-masuk:active { transform: scale(0.99); }
    .btn-masuk svg { width: 16px; height: 16px; }

    /* Pesan error */
    .err-box {
      background: #fee2e2; color: #991b1b;
      border-radius: 10px; padding: 12px 14px;
      font-size: 12px; margin-bottom: 20px;
      border: 1px solid #fca5a5;
      display: flex; align-items: center; gap: 8px;
    }

    /* Footer */
    .lp-footer {
      text-align: center; margin-top: 28px;
      font-size: 13px; color: #b0bec5;
    }
    .lp-footer .dot-live {
      display: inline-flex; align-items: center;
      gap: 6px; margin-top: 8px;
    }
    .lp-footer .dot {
      width: 6px; height: 6px; border-radius: 50%;
      background: #22c55e;
      box-shadow: 0 0 7px rgba(34,197,94,.7);
      animation: pulse 2s infinite;
    }
    @keyframes pulse {
      0%,100% { opacity:1; } 50% { opacity:.4; }
    }

    /* ════════════════════════════
       RESPONSIVE — HP
    ════════════════════════════ */
    @media (max-width: 768px) {
      .lp-wrap { flex-direction: column !important; }

      .lp-left {
        padding: 40px 24px 36px;
        align-items: center;
        text-align: center;
        min-height: 50vh;
      }
      .lp-badge { justify-content: center; }
      .lp-title { font-size: 28px; }
      .lp-desc { max-width: 100%; font-size: 14px; }
      .lp-pills { justify-content: center; }

      .lp-right {
        width: 100% !important;
        min-width: 0 !important;
        padding: 36px 20px 48px;
        box-sizing: border-box;
      }

      .lp-form-head h2 { font-size: 26px; }
    }
  </style>
</head>
<body>
<div class="lp-wrap">

  <!-- ══ PANEL KIRI ══ -->
  <div class="lp-left">
    <div class="lp-bg-img"></div>
    <div class="lp-bg-overlay"></div>
    <div class="circle-big"></div>
    <div class="circle-sm"></div>

    <!-- Badge aplikasi -->
    <div class="lp-badge">
      <div class="lp-badge-icon">
        <svg viewBox="0 0 24 24">
          <path d="M17 8C8 10 5.9 16.17 3.82 19.82L5.71 21l1-2C8 15 10 11 17 8zm0 0l-1 8 2-1c1-4 2-7 1-8z"/>
        </svg>
      </div>
      <div>
        <div class="lp-badge-text">ClusterToko</div>
        <div class="lp-badge-sub">Azhar Tani Mandiri</div>
      </div>
    </div>

    <!-- Judul & deskripsi -->
    <div class="lp-title">Toko Azhar<br>Tani Mandiri</div>
    <div class="lp-desc">
      Sistem K-Means clustering untuk mengelompokkan produk penjualan berdasarkan performa toko.
    </div>

    <!-- Pills -->
    <div class="lp-pills">
      <span class="lp-pill">K-MEANS V.2</span>
      <span class="lp-pill">FAST RESPONSE</span>
    </div>
  </div>

  <!-- ══ PANEL KANAN ══ -->
  <div class="lp-right">
    <div class="lp-form">
      <div class="lp-form-head">
        <h2>Masuk ke Sistem</h2>
        <p>Silakan gunakan akun administrator Anda.</p>
      </div>

      <?php if ($error): ?>
      <div class="err-box">
        <svg viewBox="0 0 24 24" width="16" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
        <?= htmlspecialchars($error) ?>
      </div>
      <?php endif; ?>

      <form method="POST">
        <!-- Username -->
        <div class="fg">
          <label>USERNAME</label>
          <div class="fg-inner">
            <span class="fg-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
              </svg>
            </span>
            <input type="text" name="username" placeholder="admin@azhartani.com"
                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
          </div>
        </div>

        <!-- Password -->
        <div class="fg">
          <label>SECURE PASSWORD</label>
          <div class="fg-inner">
            <span class="fg-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/>
              </svg>
            </span>
            <input type="password" id="inputPw" name="password"
                   placeholder="Masukkan password" style="padding-right:44px" required>
            <button type="button" class="pw-eye" onclick="togglePw()" title="Lihat password">
              <svg id="eyeIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                   stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                <circle cx="12" cy="12" r="3"/>
              </svg>
            </button>
          </div>
        </div>

        <!-- Tombol -->
        <button type="submit" class="btn-masuk">
          Masuk Sekarang
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
            <path d="M5 12h14M12 5l7 7-7 7"/>
          </svg>
        </button>
      </form>

      <div class="lp-footer">
        Default: <strong style="color:#2d6a4f">admin</strong> / <strong style="color:#2d6a4f">admin123</strong>
      </div>
    </div>
  </div>

</div>
<script>
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/azhar-tani/service-worker.js');
  }
  function togglePw() {
    const inp = document.getElementById('inputPw');
    const ico = document.getElementById('eyeIcon');
    if (inp.type === 'password') {
      inp.type = 'text';
      ico.innerHTML = `<path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94"/>
        <path d="M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19"/>
        <line x1="1" y1="1" x2="23" y2="23"/>`;
    } else {
      inp.type = 'password';
      ico.innerHTML = `<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
        <circle cx="12" cy="12" r="3"/>`;
    }
  }
</script>
</body>
</html>