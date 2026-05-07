<?php
require_once '../includes/auth.php';
$active_page    = 'dashboard';
$page_title     = 'Dashboard';
$page_breadcrumb = 'Azhar Tani Mandiri / Dashboard';

// Ambil data statistik
$total_sesi   = dbFetchOne($conn, "SELECT COUNT(*) as total FROM tb_sesi WHERE status='selesai'")['total'] ?? 0;
$sesi_terakhir = dbFetchOne($conn, "SELECT * FROM tb_sesi WHERE status='selesai' ORDER BY created_at DESC LIMIT 1");
$total_produk  = $sesi_terakhir['jumlah_produk'] ?? 0;

// Distribusi cluster dari sesi terakhir
$dist = ['c1'=>0,'c2'=>0,'c3'=>0];
if ($sesi_terakhir) {
    $rows = dbFetchAll($conn,
        "SELECT cluster, COUNT(*) as jml FROM tb_hasil WHERE sesi_id=? GROUP BY cluster",
        [$sesi_terakhir['id']], 'i'
    );
    foreach ($rows as $r) $dist[$r['cluster']] = $r['jml'];
}

// SSE riwayat dari sesi terakhir
$sse_log = [];
if ($sesi_terakhir) {
    $sse_log = dbFetchAll($conn,
        "SELECT iterasi, sse_total FROM tb_iterasi WHERE sesi_id=? ORDER BY iterasi",
        [$sesi_terakhir['id']], 'i'
    );
}

// Aktivitas terbaru (5 sesi terakhir)
$aktivitas = dbFetchAll($conn,
    "SELECT * FROM tb_sesi ORDER BY created_at DESC LIMIT 5"
);

// Nama admin
$nama = $_SESSION['admin_nama'] ?? 'Admin';
$jam  = date('H');
$sapa = $jam < 12 ? 'pagi' : ($jam < 17 ? 'siang' : 'malam');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Dashboard — Azhar Tani Mandiri</title>
  <link rel="manifest" href="../manifest.json">
  <link rel="stylesheet" href="../assets/css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="app-shell">
  <?php include '../includes/sidebar.php'; ?>
  <div class="main-area">
    <?php include '../includes/topbar.php'; ?>
    <main class="content">

      <?php if (!empty($_SESSION["pw_msg"])): ?>
      <div class="alert alert-<?= $_SESSION["pw_type"]==="success"?"success":"error" ?> mb-16">
        <svg viewBox="0 0 24 24" fill="none" stroke-width="2"><?= $_SESSION["pw_type"]==="success" ? "<polyline points=\"20 6 9 17 4 12\"/>" : "<circle cx=\"12\" cy=\"12\" r=\"10\"/>"; ?></svg>
        <div class="alert-text"><?= htmlspecialchars($_SESSION["pw_msg"]) ?></div>
      </div>
      <?php unset($_SESSION["pw_msg"], $_SESSION["pw_type"]); endif; ?>

      <!-- Welcome bar -->
      <div class="welcome-bar">
        <div class="welcome-text">
          <div class="welcome-hi">Selamat <?= $sapa ?>, <?= htmlspecialchars($nama) ?></div>
          <div class="welcome-title">
            <?php if ($sesi_terakhir): ?>
              Data terakhir: <?= htmlspecialchars($sesi_terakhir['nama_periode']) ?>
            <?php else: ?>
              Belum ada data — mulai dengan upload file Excel
            <?php endif; ?>
          </div>
          <div class="welcome-sub">
            <?php if ($sesi_terakhir): ?>
              <?= $total_produk ?> produk dianalisis &mdash;
              <?= $sesi_terakhir['total_iterasi'] ?> iterasi &mdash;
              SSE <?= $sesi_terakhir['sse_akhir'] ?>
            <?php else: ?>
              Klik "Upload data" di menu kiri untuk mulai
            <?php endif; ?>
          </div>
        </div>
        <div class="welcome-action">
          <a href="upload.php" class="btn btn-primary">
            <svg viewBox="0 0 24 24"><polygon points="5 3 19 12 5 21 5 3"/></svg>
            <?= $sesi_terakhir ? 'Upload data baru' : 'Mulai sekarang' ?>
          </a>
        </div>
      </div>

      <!-- Stats cards 3D -->
      <div class="stats-grid mb-16">

        <!-- Card 1: Total produk — hijau forest -->
        <div class="stat-card" onclick="window.location.href='hasil.php'"
          style="background:#1a4731;border:none;border-radius:18px;box-shadow:0 6px 0 #0a2418,0 12px 28px rgba(10,36,24,0.55),inset 0 1px 0 rgba(255,255,255,0.18);position:relative;overflow:hidden;cursor:pointer;transition:transform 0.18s cubic-bezier(.34,1.56,.64,1),box-shadow 0.18s ease"
          onmouseenter="this.style.transform='translateY(-4px) scale(1.02)';this.style.boxShadow='0 10px 0 #0a2418,0 18px 36px rgba(10,36,24,0.6),inset 0 1px 0 rgba(255,255,255,0.22)'"
          onmouseleave="this.style.transform='';this.style.boxShadow='0 6px 0 #0a2418,0 12px 28px rgba(10,36,24,0.55),inset 0 1px 0 rgba(255,255,255,0.18)'">
          <div style="position:absolute;top:0;left:0;right:0;height:50%;background:linear-gradient(180deg,rgba(255,255,255,0.14) 0%,transparent 100%);border-radius:18px 18px 0 0;pointer-events:none"></div>
          <div style="position:absolute;top:8px;left:12px;right:12px;height:1px;background:linear-gradient(90deg,transparent,rgba(255,255,255,0.5),transparent);pointer-events:none"></div>
          <div style="position:relative;z-index:1">
          <div class="stat-top">
            <div class="stat-icon" style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.25);box-shadow:inset 0 1px 0 rgba(255,255,255,0.3),0 2px 6px rgba(0,0,0,0.2)">
              <svg viewBox="0 0 24 24" stroke="#fff" fill="none" stroke-width="1.8">
                <path d="M20 7H4a2 2 0 00-2 2v10a2 2 0 002 2h16a2 2 0 002-2V9a2 2 0 00-2-2z"/>
                <path d="M16 3H8l-2 4h12l-2-4z"/>
              </svg>
            </div>
            <span class="stat-trend" style="background:rgba(255,255,255,0.18);color:rgba(255,255,255,0.92);border:1px solid rgba(255,255,255,0.25)"><?= $total_sesi ?> sesi</span>
          </div>
          <div class="stat-num" style="color:#fff;text-shadow:0 2px 12px rgba(0,0,0,0.25)"><?= $total_produk ?: '—' ?></div>
          <div class="stat-label" style="color:rgba(255,255,255,0.92)">Total produk unik</div>
          <div class="stat-hint" style="color:rgba(255,255,255,0.6)">Setelah data cleaning</div>
          </div>
        </div>

        <!-- Card 2: Paling laris C1 — teal gelap -->
        <div class="stat-card" onclick="window.location.href='hasil.php?cluster=c1'"
          style="background:#0a5c52;border:none;border-radius:18px;box-shadow:0 6px 0 #053830,0 12px 28px rgba(5,56,48,0.55),inset 0 1px 0 rgba(255,255,255,0.18);position:relative;overflow:hidden;cursor:pointer;transition:transform 0.18s cubic-bezier(.34,1.56,.64,1),box-shadow 0.18s ease"
          onmouseenter="this.style.transform='translateY(-4px) scale(1.02)';this.style.boxShadow='0 10px 0 #053830,0 18px 36px rgba(5,56,48,0.6),inset 0 1px 0 rgba(255,255,255,0.22)'"
          onmouseleave="this.style.transform='';this.style.boxShadow='0 6px 0 #053830,0 12px 28px rgba(5,56,48,0.55),inset 0 1px 0 rgba(255,255,255,0.18)'">
          <div style="position:absolute;top:0;left:0;right:0;height:50%;background:linear-gradient(180deg,rgba(255,255,255,0.14) 0%,transparent 100%);border-radius:18px 18px 0 0;pointer-events:none"></div>
          <div style="position:absolute;top:8px;left:12px;right:12px;height:1px;background:linear-gradient(90deg,transparent,rgba(255,255,255,0.5),transparent);pointer-events:none"></div>
          <div style="position:relative;z-index:1">
          <div class="stat-top">
            <div class="stat-icon" style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.25);box-shadow:inset 0 1px 0 rgba(255,255,255,0.3),0 2px 6px rgba(0,0,0,0.2)">
              <svg viewBox="0 0 24 24" stroke="#fff" fill="none" stroke-width="1.8">
                <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/>
              </svg>
            </div>
            <span class="stat-trend" style="background:rgba(255,255,255,0.18);color:rgba(255,255,255,0.92);border:1px solid rgba(255,255,255,0.25)">C1</span>
          </div>
          <div class="stat-num" style="color:#fff;text-shadow:0 2px 12px rgba(0,0,0,0.25)"><?= $dist['c1'] ?: '—' ?></div>
          <div class="stat-label" style="color:rgba(255,255,255,0.92)">Produk paling laris</div>
          <div class="stat-hint" style="color:rgba(255,255,255,0.6)">Prioritas stok utama</div>
          </div>
        </div>

        <!-- Card 3: Cukup laris C2 — cyan -->
        <div class="stat-card" onclick="window.location.href='hasil.php?cluster=c2'"
          style="background:#0e7490;border:none;border-radius:18px;box-shadow:0 6px 0 #075268,0 12px 28px rgba(7,82,104,0.5),inset 0 1px 0 rgba(255,255,255,0.18);position:relative;overflow:hidden;cursor:pointer;transition:transform 0.18s cubic-bezier(.34,1.56,.64,1),box-shadow 0.18s ease"
          onmouseenter="this.style.transform='translateY(-4px) scale(1.02)';this.style.boxShadow='0 10px 0 #075268,0 18px 36px rgba(7,82,104,0.6),inset 0 1px 0 rgba(255,255,255,0.22)'"
          onmouseleave="this.style.transform='';this.style.boxShadow='0 6px 0 #075268,0 12px 28px rgba(7,82,104,0.5),inset 0 1px 0 rgba(255,255,255,0.18)'">
          <div style="position:absolute;top:0;left:0;right:0;height:50%;background:linear-gradient(180deg,rgba(255,255,255,0.14) 0%,transparent 100%);border-radius:18px 18px 0 0;pointer-events:none"></div>
          <div style="position:absolute;top:8px;left:12px;right:12px;height:1px;background:linear-gradient(90deg,transparent,rgba(255,255,255,0.5),transparent);pointer-events:none"></div>
          <div style="position:relative;z-index:1">
          <div class="stat-top">
            <div class="stat-icon" style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.25);box-shadow:inset 0 1px 0 rgba(255,255,255,0.3),0 2px 6px rgba(0,0,0,0.2)">
              <svg viewBox="0 0 24 24" stroke="#fff" fill="none" stroke-width="1.8">
                <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
              </svg>
            </div>
            <span class="stat-trend" style="background:rgba(255,255,255,0.18);color:rgba(255,255,255,0.92);border:1px solid rgba(255,255,255,0.25)">C2</span>
          </div>
          <div class="stat-num" style="color:#fff;text-shadow:0 2px 12px rgba(0,0,0,0.25)"><?= $dist['c2'] ?: '—' ?></div>
          <div class="stat-label" style="color:rgba(255,255,255,0.92)">Cukup laris</div>
          <div class="stat-hint" style="color:rgba(255,255,255,0.6)">Perlu perhatian</div>
          </div>
        </div>

        <!-- Card 4: Kurang laris C3 — emerald -->
        <div class="stat-card"
          style="background:#1d6b4e;border:none;border-radius:18px;box-shadow:0 6px 0 #0e3e2b,0 12px 28px rgba(14,62,43,0.55),inset 0 1px 0 rgba(255,255,255,0.18);position:relative;overflow:hidden;cursor:pointer;transition:transform 0.18s cubic-bezier(.34,1.56,.64,1),box-shadow 0.18s ease"
          onmouseenter="this.style.transform='translateY(-4px) scale(1.02)';this.style.boxShadow='0 10px 0 #0e3e2b,0 18px 36px rgba(14,62,43,0.6),inset 0 1px 0 rgba(255,255,255,0.22)'"
          onmouseleave="this.style.transform='';this.style.boxShadow='0 6px 0 #0e3e2b,0 12px 28px rgba(14,62,43,0.55),inset 0 1px 0 rgba(255,255,255,0.18)'"
          onclick="window.location.href='hasil.php?cluster=c3'">
          <div style="position:absolute;top:0;left:0;right:0;height:50%;background:linear-gradient(180deg,rgba(255,255,255,0.14) 0%,transparent 100%);border-radius:18px 18px 0 0;pointer-events:none"></div>
          <div style="position:absolute;top:8px;left:12px;right:12px;height:1px;background:linear-gradient(90deg,transparent,rgba(255,255,255,0.5),transparent);pointer-events:none"></div>
          <div style="position:relative;z-index:1">
          <div class="stat-top">
            <div class="stat-icon" style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.25);box-shadow:inset 0 1px 0 rgba(255,255,255,0.3),0 2px 6px rgba(0,0,0,0.2)">
              <svg viewBox="0 0 24 24" stroke="#fff" fill="none" stroke-width="1.8">
                <polyline points="23 18 13.5 8.5 8.5 13.5 1 6"/>
              </svg>
            </div>
            <span class="stat-trend" style="background:rgba(255,255,255,0.18);color:rgba(255,255,255,0.92);border:1px solid rgba(255,255,255,0.25)">C3</span>
          </div>
          <div class="stat-num" style="color:#fff;text-shadow:0 2px 12px rgba(0,0,0,0.25)"><?= $dist['c3'] ?: '—' ?></div>
          <div class="stat-label" style="color:rgba(255,255,255,0.92)">Kurang laris</div>
          <div class="stat-hint" style="color:rgba(255,255,255,0.6)">Evaluasi stok</div>
          </div>
        </div>

      </div>

      <!-- Info box klik card -->
      <div id="cardInfoBox"></div>

      <!-- Row 2: Distribusi + Aktivitas -->
      <div class="grid-2 mb-16" style="grid-template-columns:1.4fr 1fr">
        <div class="card">
          <div class="card-head">
            <div class="card-title">Distribusi cluster &amp; SSE</div>
            <a href="hasil.php" class="view-all">Lihat detail</a>
          </div>
          <div class="card-body">
            <?php
            $total_cl = array_sum($dist);
            $clusters = [
              ['key'=>'c1','label'=>'Paling laris','color'=>'#2d6a4f','count'=>$dist['c1']],
              ['key'=>'c2','label'=>'Cukup laris', 'color'=>'#f59e0b','count'=>$dist['c2']],
              ['key'=>'c3','label'=>'Kurang laris','color'=>'#cbd5e1','count'=>$dist['c3']],
            ];
            foreach ($clusters as $cl):
              $pct = $total_cl > 0 ? round($cl['count']/$total_cl*100) : 0;
            ?>
            <div style="display:flex;align-items:center;gap:10px;padding:9px 0;border-bottom:0.5px solid var(--border)">
              <div style="width:9px;height:9px;border-radius:3px;background:<?= $cl['color'] ?>;flex-shrink:0"></div>
              <div style="flex:1;font-size:12px;font-weight:500;color:var(--text1)">
                <?= strtoupper($cl['key']) ?> <span style="font-weight:400;color:var(--text2)">— <?= $cl['label'] ?></span>
              </div>
              <div style="width:70px;height:4px;background:var(--bg);border-radius:2px">
                <div style="width:<?= $pct ?>%;height:100%;background:<?= $cl['color'] ?>;border-radius:2px"></div>
              </div>
              <div style="font-size:12px;font-weight:500;color:var(--text2);min-width:55px;text-align:right">
                <?= $cl['count'] ?> produk
              </div>
            </div>
            <?php endforeach; ?>

            <?php if ($sse_log): ?>
            <div style="margin-top:14px;padding-top:12px;border-top:0.5px solid var(--border)">
              <div style="font-size:11px;font-weight:500;color:var(--text2);margin-bottom:8px">Penurunan SSE per iterasi</div>
              <canvas id="chartSSE" height="60"></canvas>
            </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="card">
          <div class="card-head">
            <div class="card-title">Aktivitas terbaru</div>
            <a href="riwayat.php" class="view-all">Semua</a>
          </div>
          <div class="card-body">
            <?php if ($aktivitas): ?>
            <?php foreach ($aktivitas as $akt): ?>
            <div style="display:flex;align-items:flex-start;gap:10px;padding:9px 0;border-bottom:0.5px solid var(--border)">
              <div style="width:30px;height:30px;background:<?= $akt['status']==='selesai' ? '#d8f3dc' : ($akt['status']==='proses' ? '#dbeafe' : '#fee2e2') ?>;border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none"
                     stroke="<?= $akt['status']==='selesai' ? '#2d6a4f' : ($akt['status']==='proses' ? '#1d4ed8' : '#ef4444') ?>"
                     stroke-width="2">
                  <?php if ($akt['status']==='selesai'): ?>
                    <polyline points="20 6 9 17 4 12"/>
                  <?php elseif ($akt['status']==='proses'): ?>
                    <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                  <?php else: ?>
                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                  <?php endif; ?>
                </svg>
              </div>
              <div style="flex:1">
                <div style="font-size:12px;font-weight:500;color:var(--text1)">
                  <?= htmlspecialchars($akt['nama_periode']) ?>
                </div>
                <div style="font-size:10px;color:var(--text3);margin-top:2px">
                  <?= $akt['jumlah_produk'] ?> produk &middot;
                  <?= date('d M Y, H.i', strtotime($akt['created_at'])) ?>
                </div>
              </div>
              <span class="badge <?= $akt['status']==='selesai' ? 'badge-green' : ($akt['status']==='proses' ? 'badge-blue' : 'badge-red') ?>">
                <?= ucfirst($akt['status']) ?>
              </span>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div style="text-align:center;padding:30px 0;color:var(--text3)">
              <div style="font-size:13px">Belum ada aktivitas</div>
              <div style="font-size:11px;margin-top:4px">Upload data pertama untuk mulai</div>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Row 3: Upload cepat + Rekomendasi + Info centroid -->
      <div class="grid-3">
        <div class="card">
          <div class="card-head"><div class="card-title">Upload &amp; proses cepat</div></div>
          <div class="card-body">
            <div class="upload-area" onclick="document.getElementById('file_quick').click()">
              <div class="upload-icon">
                <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
              </div>
              <div class="upload-label">Seret file atau klik</div>
              <div class="upload-sub">.xlsx / .csv — maks 10 MB</div>
              <input type="file" id="file_quick" accept=".xlsx,.csv" style="display:none"
                     onchange="redirectUpload(this)">
            </div>
            <a href="upload.php" class="btn btn-primary btn-full mt-12">
              <svg viewBox="0 0 24 24"><polygon points="5 3 19 12 5 21 5 3"/></svg>
              Ke halaman upload lengkap
            </a>
          </div>
        </div>

        <div class="card">
          <div class="card-head">
            <div class="card-title">Rekomendasi toko</div>
            <a href="hasil.php" class="view-all">Detail</a>
          </div>
          <div class="card-body">
            <?php if ($sesi_terakhir): ?>
            <div style="display:flex;align-items:flex-start;gap:8px;padding:8px 10px;border-radius:8px;background:#f0fdf420;margin-bottom:6px">
              <div style="width:7px;height:7px;border-radius:50%;background:#2d6a4f;margin-top:3px;flex-shrink:0"></div>
              <div style="font-size:11px;color:var(--text1);line-height:1.5">
                <strong>Paling laris (<?= $dist['c1'] ?> produk)</strong> — Jaga stok, jangan sampai kosong
              </div>
            </div>
            <div style="display:flex;align-items:flex-start;gap:8px;padding:8px 10px;border-radius:8px;background:#fffbeb20;margin-bottom:6px">
              <div style="width:7px;height:7px;border-radius:50%;background:#f59e0b;margin-top:3px;flex-shrink:0"></div>
              <div style="font-size:11px;color:var(--text1);line-height:1.5">
                <strong>Cukup laris (<?= $dist['c2'] ?> produk)</strong> — Coba promo atau bundling
              </div>
            </div>
            <div style="display:flex;align-items:flex-start;gap:8px;padding:8px 10px;border-radius:8px;background:#f8fafc20">
              <div style="width:7px;height:7px;border-radius:50%;background:#94a3b8;margin-top:3px;flex-shrink:0"></div>
              <div style="font-size:11px;color:var(--text1);line-height:1.5">
                <strong>Kurang laris (<?= $dist['c3'] ?> produk)</strong> — Kurangi order, evaluasi harga
              </div>
            </div>
            <?php else: ?>
            <div style="text-align:center;padding:20px 0;color:var(--text3);font-size:12px">
              Rekomendasi muncul setelah clustering pertama
            </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="card">
          <div class="card-head">
            <div class="card-title">Info sistem</div>
            <a href="centroid.php" class="view-all">Atur</a>
          </div>
          <div class="card-body">
            <?php
            $c_default = ['c1'=>[0.6157,0.1505],'c2'=>[0.1116,0.0322],'c3'=>[0.0207,0.0056]];
            $info_rows = [
              ['Centroid C1', number_format($c_default['c1'][0],4).'/'.number_format($c_default['c1'][1],4)],
              ['Centroid C2', number_format($c_default['c2'][0],4).'/'.number_format($c_default['c2'][1],4)],
              ['Centroid C3', number_format($c_default['c3'][0],4).'/'.number_format($c_default['c3'][1],4)],
              ['Total sesi',  $total_sesi.' sesi'],
              ['Clustering terakhir', $sesi_terakhir ? date('d M Y', strtotime($sesi_terakhir['created_at'])) : '—'],
            ];
            foreach ($info_rows as $row): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:0.5px solid var(--border)">
              <span style="font-size:11px;color:var(--text2)"><?= $row[0] ?></span>
              <span style="font-size:11px;font-family:monospace;color:var(--text1);font-weight:500"><?= $row[1] ?></span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

    </main>
    <footer class="app-footer">
      <div class="footer-left">
        <div class="online-dot"></div>
        Sistem aktif &mdash; <?= APP_NAME ?> &copy; <?= date('Y') ?>
      </div>
      <div class="footer-right">
        <div class="footer-stat">Sesi aktif: <span><?= htmlspecialchars($_SESSION['admin_nama']) ?></span></div>
        <div class="footer-stat">Versi: <span><?= APP_VERSION ?></span></div>
      </div>
    </footer>
  </div>
</div>

<script>
<?php if ($sse_log): ?>
const sseData = {
  labels: [<?= implode(',', array_column($sse_log,'iterasi')) ?>].map(i => 'Iterasi '+i),
  datasets: [{
    data: [<?= implode(',', array_column($sse_log,'sse_total')) ?>],
    borderColor: '#2d6a4f', backgroundColor: '#d8f3dc',
    tension: 0.4, fill: true, pointRadius: 4,
    pointBackgroundColor: '#2d6a4f'
  }]
};
new Chart(document.getElementById('chartSSE'), {
  type: 'line', data: sseData,
  options: {
    responsive: true, plugins: { legend: { display: false } },
    scales: {
      x: { grid: { display: false }, ticks: { font: { size: 10 } } },
      y: { grid: { color: '#f0f0f0' }, ticks: { font: { size: 10 } } }
    }
  }
});
<?php endif; ?>

function redirectUpload(input) {
  if (input.files[0]) {
    sessionStorage.setItem('quick_upload', '1');
    window.location.href = 'upload.php';
  }
}

function cardClick(el, msg) {
  el.style.transform = 'scale(0.94) translateY(2px)';
  setTimeout(() => { el.style.transform = ''; }, 150);

  const ripple = document.createElement('div');
  ripple.style.cssText = 'position:absolute;width:60px;height:60px;border-radius:50%;background:rgba(255,255,255,0.22);left:50%;top:50%;margin:-30px 0 0 -30px;transform:scale(0);animation:cardRipple 0.5s linear forwards;pointer-events:none;z-index:2';
  el.appendChild(ripple);
  setTimeout(() => ripple.remove(), 500);

  const box = document.getElementById('cardInfoBox');
  box.style.display = 'block';
  box.style.opacity = '0';
  box.textContent = msg;
  setTimeout(() => box.style.opacity = '1', 10);
}

if ('serviceWorker' in navigator) {
  navigator.serviceWorker.register('../service-worker.js');
}
</script>
</body>
</html>