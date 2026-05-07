<?php
require_once '../includes/auth.php';
$active_page     = 'hasil';
$page_title      = 'Hasil & Visualisasi';
$page_breadcrumb = 'Azhar Tani Mandiri / Hasil & Visualisasi';

// Ambil sesi_id
$sesi_id = intval($_GET['sesi_id'] ?? 0);
$done    = isset($_GET['done']);

// Jika tidak ada, ambil sesi terakhir yang selesai
if (!$sesi_id) {
    $s = dbFetchOne($conn, "SELECT id FROM tb_sesi WHERE status='selesai' ORDER BY created_at DESC LIMIT 1");
    $sesi_id = $s ? $s['id'] : 0;
}

$sesi    = $sesi_id ? dbFetchOne($conn, "SELECT * FROM tb_sesi WHERE id=?", [$sesi_id], 'i') : null;
$semua_sesi = dbFetchAll($conn, "SELECT id,nama_periode,created_at FROM tb_sesi WHERE status='selesai' ORDER BY created_at DESC");

// Data hasil cluster
$hasil   = $sesi_id ? dbFetchAll($conn, "SELECT * FROM tb_hasil WHERE sesi_id=? ORDER BY no", [$sesi_id], 'i') : [];
$iterasi = $sesi_id ? dbFetchAll($conn, "SELECT * FROM tb_iterasi WHERE sesi_id=? ORDER BY iterasi", [$sesi_id], 'i') : [];

// Distribusi cluster
$dist = ['c1'=>[],'c2'=>[],'c3'=>[]];
foreach ($hasil as $h) {
    $dist[$h['cluster']][] = $h;
}

// Warna cluster
$warna = ['c1'=>'#2d6a4f','c2'=>'#f59e0b','c3'=>'#94a3b8'];
$label_map = ['c1'=>'Paling Laris','c2'=>'Cukup Laris','c3'=>'Kurang Laris'];

// Data untuk Chart.js
$scatter_data = ['c1'=>[],'c2'=>[],'c3'=>[]];
foreach ($hasil as $h) {
    $scatter_data[$h['cluster']][] = ['x'=>floatval($h['qty_norm']),'y'=>floatval($h['total_norm']),'nama'=>$h['nama_barang']];
}

// Centroid akhir
$centroid_akhir = $sesi ? json_decode($sesi['centroid_akhir'], true) : [];
$centroid_awal  = $sesi ? json_decode($sesi['centroid_awal'],  true) : [];

// SSE history
$sse_labels = array_column($iterasi, 'iterasi');
$sse_values = array_column($iterasi, 'sse_total');

// Filter pencarian
$search = trim($_GET['search'] ?? '');
$filter_cluster = $_GET['cluster'] ?? '';
$hasil_filter = array_filter($hasil, function($h) use ($search, $filter_cluster) {
    $ok_search  = !$search  || stripos($h['nama_barang'], $search) !== false;
    $ok_cluster = !$filter_cluster || $h['cluster'] === $filter_cluster;
    return $ok_search && $ok_cluster;
});
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Hasil Clustering — Azhar Tani Mandiri</title>
  <link rel="manifest" href="../manifest.json">
  <link rel="stylesheet" href="../assets/css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
</head>
<body>
<div class="app-shell">
  <?php include '../includes/sidebar.php'; ?>
  <div class="main-area">
    <?php include '../includes/topbar.php'; ?>
    <main class="content">

      <?php if ($done): ?>
      <div class="alert alert-success mb-16">
        <svg viewBox="0 0 24 24" fill="none" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
        <div class="alert-text">
          Clustering selesai! Menampilkan hasil untuk periode <strong><?= htmlspecialchars($sesi['nama_periode'] ?? '') ?></strong>.
          <a href="laporan.php?sesi_id=<?= $sesi_id ?>" style="color:var(--g2);font-weight:500;margin-left:8px">Unduh laporan →</a>
        </div>
      </div>
      <?php endif; ?>

      <?php if (!$sesi): ?>
      <div style="text-align:center;padding:60px 0;color:var(--text3)">
        <div style="font-size:16px;font-weight:500;margin-bottom:8px">Belum ada hasil clustering</div>
        <div style="font-size:13px;margin-bottom:20px">Upload data dan jalankan proses clustering terlebih dahulu</div>
        <a href="upload.php" class="btn btn-primary">Mulai upload data</a>
      </div>
      <?php else: ?>

      <!-- Pilih sesi -->
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:18px">
        <select onchange="window.location.href='hasil.php?sesi_id='+this.value"
                style="padding:8px 12px;border:1px solid var(--border);border-radius:9px;font-size:13px;color:var(--text1);outline:none;background:var(--surface)">
          <?php foreach ($semua_sesi as $ss): ?>
          <option value="<?= $ss['id'] ?>" <?= $sesi_id==$ss['id']?'selected':'' ?>>
            <?= htmlspecialchars($ss['nama_periode']) ?> — <?= date('d M Y', strtotime($ss['created_at'])) ?>
          </option>
          <?php endforeach; ?>
        </select>
        <a href="laporan.php?sesi_id=<?= $sesi_id ?>" class="btn btn-secondary btn-sm">
          <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          Unduh laporan
        </a>
      </div>

<!-- Stat cards -->
<div class="stats-grid mb-16">

  <!-- Card 1: Total produk — hijau forest -->
  <div class="stat-card" onclick="cardClick(this,'Total <?= $sesi['jumlah_produk'] ?> produk diproses dalam <?= $sesi['total_iterasi'] ?> iterasi. SSE akhir: <?= $sesi['sse_akhir'] ?>')"
    style="background:#1a4731;border:none;border-radius:18px;box-shadow:0 6px 0 #0a2418,0 12px 28px rgba(10,36,24,0.55),inset 0 1px 0 rgba(255,255,255,0.18);position:relative;overflow:hidden;cursor:pointer;transition:transform 0.18s cubic-bezier(.34,1.56,.64,1),box-shadow 0.18s ease"
    onmouseenter="this.style.transform='translateY(-4px) scale(1.02)';this.style.boxShadow='0 10px 0 #0a2418,0 18px 36px rgba(10,36,24,0.6),inset 0 1px 0 rgba(255,255,255,0.18)'"
    onmouseleave="this.style.transform='';this.style.boxShadow='0 6px 0 #0a2418,0 12px 28px rgba(10,36,24,0.55),inset 0 1px 0 rgba(255,255,255,0.18)'">
    <div style="position:absolute;top:0;left:0;right:0;height:50%;background:linear-gradient(180deg,rgba(255,255,255,0.14) 0%,transparent 100%);border-radius:18px 18px 0 0;pointer-events:none"></div>
    <div style="position:absolute;top:8px;left:12px;right:12px;height:1px;background:linear-gradient(90deg,transparent,rgba(255,255,255,0.5),transparent);pointer-events:none"></div>
    <div style="position:absolute;top:-30px;right:-20px;width:100px;height:100px;border-radius:50%;background:radial-gradient(circle,rgba(255,255,255,0.12) 0%,transparent 70%);pointer-events:none"></div>
    <div style="position:relative;z-index:1">
      <div class="stat-top">
        <div class="stat-icon" style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.25);box-shadow:inset 0 1px 0 rgba(255,255,255,0.3),0 2px 6px rgba(0,0,0,0.2)">
          <svg viewBox="0 0 24 24" stroke="#fff" fill="none" stroke-width="1.8"><path d="M20 7H4a2 2 0 00-2 2v10a2 2 0 002 2h16a2 2 0 002-2V9a2 2 0 00-2-2z"/></svg>
        </div>
        <span style="font-size:10px;font-weight:500;padding:3px 8px;border-radius:20px;background:rgba(255,255,255,0.18);color:rgba(255,255,255,0.92);border:1px solid rgba(255,255,255,0.25)"><?= $sesi['total_iterasi'] ?> iterasi</span>
      </div>
      <div class="stat-num" style="color:#fff;text-shadow:0 2px 12px rgba(0,0,0,0.25)"><?= $sesi['jumlah_produk'] ?></div>
      <div class="stat-label" style="color:rgba(255,255,255,0.92)">Total produk</div>
      <div class="stat-hint" style="color:rgba(255,255,255,0.6)">SSE akhir: <?= $sesi['sse_akhir'] ?></div>
    </div>
  </div>

  <!-- Card 2: Paling laris C1 — teal gelap -->
  <div class="stat-card" onclick="cardClick(this,'C1 Paling Laris: <?= count($dist['c1']) ?> produk. Ini adalah produk prioritas utama untuk stok.')"
    style="background:#0a5c52;border:none;border-radius:18px;box-shadow:0 6px 0 #053830,0 12px 28px rgba(5,56,48,0.55),inset 0 1px 0 rgba(255,255,255,0.18);position:relative;overflow:hidden;cursor:pointer;transition:transform 0.18s cubic-bezier(.34,1.56,.64,1),box-shadow 0.18s ease"
    onmouseenter="this.style.transform='translateY(-4px) scale(1.02)';this.style.boxShadow='0 10px 0 #053830,0 18px 36px rgba(5,56,48,0.6),inset 0 1px 0 rgba(255,255,255,0.18)'"
    onmouseleave="this.style.transform='';this.style.boxShadow='0 6px 0 #053830,0 12px 28px rgba(5,56,48,0.55),inset 0 1px 0 rgba(255,255,255,0.18)'">
    <div style="position:absolute;top:0;left:0;right:0;height:50%;background:linear-gradient(180deg,rgba(255,255,255,0.14) 0%,transparent 100%);border-radius:18px 18px 0 0;pointer-events:none"></div>
    <div style="position:absolute;top:8px;left:12px;right:12px;height:1px;background:linear-gradient(90deg,transparent,rgba(255,255,255,0.5),transparent);pointer-events:none"></div>
    <div style="position:absolute;top:-30px;right:-20px;width:100px;height:100px;border-radius:50%;background:radial-gradient(circle,rgba(255,255,255,0.12) 0%,transparent 70%);pointer-events:none"></div>
    <div style="position:relative;z-index:1">
      <div class="stat-top">
        <div class="stat-icon" style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.25);box-shadow:inset 0 1px 0 rgba(255,255,255,0.3),0 2px 6px rgba(0,0,0,0.2)">
          <svg viewBox="0 0 24 24" stroke="#fff" fill="none" stroke-width="1.8"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
        </div>
        <span style="font-size:10px;font-weight:500;padding:3px 8px;border-radius:20px;background:rgba(255,255,255,0.18);color:rgba(255,255,255,0.92);border:1px solid rgba(255,255,255,0.25)">C1</span>
      </div>
      <div class="stat-num" style="color:#fff;text-shadow:0 2px 12px rgba(0,0,0,0.25)"><?= count($dist['c1']) ?></div>
      <div class="stat-label" style="color:rgba(255,255,255,0.92)">Paling laris</div>
      <div class="stat-hint" style="color:rgba(255,255,255,0.6)">Prioritas stok utama</div>
    </div>
  </div>

  <!-- Card 3: Cukup laris C2 — cyan teal -->
  <div class="stat-card" onclick="cardClick(this,'C2 Cukup Laris: <?= count($dist['c2']) ?> produk. Perlu perhatian untuk menjaga ketersediaan stok.')"
    style="background:#0e7490;border:none;border-radius:18px;box-shadow:0 6px 0 #075268,0 12px 28px rgba(7,82,104,0.5),inset 0 1px 0 rgba(255,255,255,0.18);position:relative;overflow:hidden;cursor:pointer;transition:transform 0.18s cubic-bezier(.34,1.56,.64,1),box-shadow 0.18s ease"
    onmouseenter="this.style.transform='translateY(-4px) scale(1.02)';this.style.boxShadow='0 10px 0 #075268,0 18px 36px rgba(7,82,104,0.6),inset 0 1px 0 rgba(255,255,255,0.18)'"
    onmouseleave="this.style.transform='';this.style.boxShadow='0 6px 0 #075268,0 12px 28px rgba(7,82,104,0.5),inset 0 1px 0 rgba(255,255,255,0.18)'">
    <div style="position:absolute;top:0;left:0;right:0;height:50%;background:linear-gradient(180deg,rgba(255,255,255,0.14) 0%,transparent 100%);border-radius:18px 18px 0 0;pointer-events:none"></div>
    <div style="position:absolute;top:8px;left:12px;right:12px;height:1px;background:linear-gradient(90deg,transparent,rgba(255,255,255,0.5),transparent);pointer-events:none"></div>
    <div style="position:absolute;top:-30px;right:-20px;width:100px;height:100px;border-radius:50%;background:radial-gradient(circle,rgba(255,255,255,0.12) 0%,transparent 70%);pointer-events:none"></div>
    <div style="position:relative;z-index:1">
      <div class="stat-top">
        <div class="stat-icon" style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.25);box-shadow:inset 0 1px 0 rgba(255,255,255,0.3),0 2px 6px rgba(0,0,0,0.2)">
          <svg viewBox="0 0 24 24" stroke="#fff" fill="none" stroke-width="1.8"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
        </div>
        <span style="font-size:10px;font-weight:500;padding:3px 8px;border-radius:20px;background:rgba(255,255,255,0.18);color:rgba(255,255,255,0.92);border:1px solid rgba(255,255,255,0.25)">C2</span>
      </div>
      <div class="stat-num" style="color:#fff;text-shadow:0 2px 12px rgba(0,0,0,0.25)"><?= count($dist['c2']) ?></div>
      <div class="stat-label" style="color:rgba(255,255,255,0.92)">Cukup laris</div>
      <div class="stat-hint" style="color:rgba(255,255,255,0.6)">Perlu perhatian</div>
    </div>
  </div>

  <!-- Card 4: Kurang laris C3 — hijau emerald -->
  <div class="stat-card" onclick="cardClick(this,'C3 Kurang Laris: <?= count($dist['c3']) ?> produk. Lakukan evaluasi stok untuk produk ini.')"
    style="background:#1d6b4e;border:none;border-radius:18px;box-shadow:0 6px 0 #0e3e2b,0 12px 28px rgba(14,62,43,0.55),inset 0 1px 0 rgba(255,255,255,0.18);position:relative;overflow:hidden;cursor:pointer;transition:transform 0.18s cubic-bezier(.34,1.56,.64,1),box-shadow 0.18s ease"
    onmouseenter="this.style.transform='translateY(-4px) scale(1.02)';this.style.boxShadow='0 10px 0 #0e3e2b,0 18px 36px rgba(14,62,43,0.6),inset 0 1px 0 rgba(255,255,255,0.18)'"
    onmouseleave="this.style.transform='';this.style.boxShadow='0 6px 0 #0e3e2b,0 12px 28px rgba(14,62,43,0.55),inset 0 1px 0 rgba(255,255,255,0.18)'">
    <div style="position:absolute;top:0;left:0;right:0;height:50%;background:linear-gradient(180deg,rgba(255,255,255,0.14) 0%,transparent 100%);border-radius:18px 18px 0 0;pointer-events:none"></div>
    <div style="position:absolute;top:8px;left:12px;right:12px;height:1px;background:linear-gradient(90deg,transparent,rgba(255,255,255,0.5),transparent);pointer-events:none"></div>
    <div style="position:absolute;top:-30px;right:-20px;width:100px;height:100px;border-radius:50%;background:radial-gradient(circle,rgba(255,255,255,0.12) 0%,transparent 70%);pointer-events:none"></div>
    <div style="position:relative;z-index:1">
      <div class="stat-top">
        <div class="stat-icon" style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.25);box-shadow:inset 0 1px 0 rgba(255,255,255,0.3),0 2px 6px rgba(0,0,0,0.2)">
          <svg viewBox="0 0 24 24" stroke="#fff" fill="none" stroke-width="1.8"><polyline points="23 18 13.5 8.5 8.5 13.5 1 6"/></svg>
        </div>
        <span style="font-size:10px;font-weight:500;padding:3px 8px;border-radius:20px;background:rgba(255,255,255,0.18);color:rgba(255,255,255,0.92);border:1px solid rgba(255,255,255,0.25)">C3</span>
      </div>
      <div class="stat-num" style="color:#fff;text-shadow:0 2px 12px rgba(0,0,0,0.25)"><?= count($dist['c3']) ?></div>
      <div class="stat-label" style="color:rgba(255,255,255,0.92)">Kurang laris</div>
      <div class="stat-hint" style="color:rgba(255,255,255,0.6)">Evaluasi stok</div>
    </div>
  </div>

</div>

<!-- Info box klik card -->
<div id="cardInfoBox" style="display:none;margin-bottom:16px;padding:10px 16px;border-radius:12px;background:rgba(10,92,82,0.08);border:1px solid rgba(10,92,82,0.2);font-size:13px;color:var(--text2);transition:opacity 0.2s"></div>

      <!-- Grafik row 1: Scatter + SSE -->
      <div class="grid-2 mb-16" style="grid-template-columns:1.6fr 1fr">
        <div class="card">
          <div class="card-head">
            <div class="card-title">Scatter Plot — Distribusi Cluster</div>
            <span class="badge badge-blue">K=3</span>
          </div>
          <div class="card-body">
            <canvas id="chartScatter" height="220"></canvas>
          </div>
        </div>
        <div class="card">
          <div class="card-head">
            <div class="card-title">SSE per Iterasi</div>
            <span class="badge badge-green">Konvergen iter-<?= $sesi['total_iterasi'] ?></span>
          </div>
          <div class="card-body">
            <canvas id="chartSSE" height="160"></canvas>
            <div style="margin-top:14px;display:grid;grid-template-columns:1fr 1fr;gap:8px">
              <div style="background:var(--bg);border-radius:8px;padding:8px 10px">
                <div style="font-size:10px;color:var(--text3)">SSE awal</div>
                <div style="font-size:14px;font-weight:500;color:var(--text1)"><?= $sse_values[0] ?? '—' ?></div>
              </div>
              <div style="background:var(--bg);border-radius:8px;padding:8px 10px">
                <div style="font-size:10px;color:var(--text3)">SSE akhir</div>
                <div style="font-size:14px;font-weight:500;color:var(--g2)"><?= $sesi['sse_akhir'] ?></div>
              </div>
              <div style="background:var(--bg);border-radius:8px;padding:8px 10px">
                <div style="font-size:10px;color:var(--text3)">Silhouette</div>
                <div style="font-size:14px;font-weight:500;color:var(--text1)"><?= $sesi['silhouette_score'] ?></div>
              </div>
              <div style="background:var(--bg);border-radius:8px;padding:8px 10px">
                <div style="font-size:10px;color:var(--text3)">Total iterasi</div>
                <div style="font-size:14px;font-weight:500;color:var(--text1)"><?= $sesi['total_iterasi'] ?></div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Detail iterasi (untuk dosen) -->
      <div class="card mb-16">
        <div class="card-head">
          <div class="card-title">Detail iterasi K-Means</div>
          <button onclick="toggleIterasi()" class="btn btn-sm btn-secondary" id="btnIterasi">Tampilkan</button>
        </div>
        <div id="iterasiDetail" style="display:none">
          <div style="overflow-x:auto">
            <table>
              <thead>
                <tr>
                  <th>Iterasi</th>
                  <th>SSE C1</th><th>SSE C2</th><th>SSE C3</th>
                  <th>SSE Total</th>
                  <th>Anggota C1</th><th>Anggota C2</th><th>Anggota C3</th>
                  <th>Centroid C1 (baru)</th>
                  <th>Centroid C2 (baru)</th>
                  <th>Centroid C3 (baru)</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($iterasi as $it):
                  $cc1 = json_decode($it['centroid_c1'], true);
                  $cc2 = json_decode($it['centroid_c2'], true);
                  $cc3 = json_decode($it['centroid_c3'], true);
                ?>
                <tr>
                  <td><strong><?= $it['iterasi'] ?></strong></td>
                  <td class="font-mono"><?= $it['sse_c1'] ?></td>
                  <td class="font-mono"><?= $it['sse_c2'] ?></td>
                  <td class="font-mono"><?= $it['sse_c3'] ?></td>
                  <td class="font-mono" style="font-weight:500;color:var(--g2)"><?= $it['sse_total'] ?></td>
                  <td style="color:var(--g2);font-weight:500"><?= $it['jumlah_c1'] ?></td>
                  <td style="color:#b45309;font-weight:500"><?= $it['jumlah_c2'] ?></td>
                  <td style="color:#64748b;font-weight:500"><?= $it['jumlah_c3'] ?></td>
                  <td class="font-mono text-sm"><?= $cc1[0]??'—' ?>/<?= $cc1[1]??'—' ?></td>
                  <td class="font-mono text-sm"><?= $cc2[0]??'—' ?>/<?= $cc2[1]??'—' ?></td>
                  <td class="font-mono text-sm"><?= $cc3[0]??'—' ?>/<?= $cc3[1]??'—' ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <!-- Centroid awal vs akhir -->
          <div style="padding:14px 18px;border-top:0.5px solid var(--border)">
            <div style="font-size:12px;font-weight:500;color:var(--text1);margin-bottom:10px">Perbandingan centroid awal vs akhir</div>
            <div style="overflow-x:auto">
              <table>
                <thead>
                  <tr>
                    <th>Cluster</th>
                    <th>Qty_Norm Awal</th><th>Total_Norm Awal</th>
                    <th>Qty_Norm Akhir</th><th>Total_Norm Akhir</th>
                    <th>Kategori</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $kat_map = ['c1'=>'Paling Laris','c2'=>'Cukup Laris','c3'=>'Kurang Laris'];
                  for ($j=0; $j<3; $j++):
                    $cl_key = 'c'.($j+1);
                  ?>
                  <tr>
                    <td><span style="display:inline-block;width:9px;height:9px;border-radius:3px;background:<?= $warna[$cl_key] ?>;margin-right:6px;vertical-align:middle"></span><strong><?= strtoupper($cl_key) ?></strong></td>
                    <td class="font-mono"><?= $centroid_awal[$j][0] ?? '—' ?></td>
                    <td class="font-mono"><?= $centroid_awal[$j][1] ?? '—' ?></td>
                    <td class="font-mono" style="color:var(--g2)"><?= $centroid_akhir[$j][0] ?? '—' ?></td>
                    <td class="font-mono" style="color:var(--g2)"><?= $centroid_akhir[$j][1] ?? '—' ?></td>
                    <td><span class="badge <?= $j===0?'badge-green':($j===1?'badge-amber':'badge-gray') ?>"><?= $kat_map[$cl_key] ?></span></td>
                  </tr>
                  <?php endfor; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Tabel hasil lengkap -->
      <div class="card">
        <div class="card-head">
          <div>
            <div class="card-title">Tabel hasil clustering — semua produk</div>
            <div style="font-size:11px;color:var(--text3);margin-top:2px"><?= count($hasil) ?> produk total</div>
          </div>
          <div style="display:flex;gap:8px;align-items:center">
            <input type="text" id="searchInput" placeholder="Cari nama barang..."
                   value="<?= htmlspecialchars($search) ?>"
                   style="padding:7px 12px;border:1px solid var(--border);border-radius:8px;font-size:12px;outline:none;width:180px"
                   oninput="filterTable()">
            <select id="filterCluster" onchange="filterTable()"
                    style="padding:7px 10px;border:1px solid var(--border);border-radius:8px;font-size:12px;outline:none">
              <option value="">Semua cluster</option>
              <option value="c1">C1 — Paling laris</option>
              <option value="c2">C2 — Cukup laris</option>
              <option value="c3">C3 — Kurang laris</option>
            </select>
          </div>
        </div>
        <div class="table-wrap">
          <table id="tabelHasil">
            <thead>
              <tr>
                <th>No</th>
                <th>Nama Barang</th>
                <th>Qty</th>
                <th>Total (Rp)</th>
                <th>Qty Norm</th>
                <th>Total Norm</th>
                <th>Jarak C1</th>
                <th>Jarak C2</th>
                <th>Jarak C3</th>
                <th>Jarak Min</th>
                <th>Cluster</th>
                <th>Kategori</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($hasil as $h):
                $cl = $h['cluster'];
                $wc = $warna[$cl];
              ?>
              <tr class="row-cluster" data-cluster="<?= $cl ?>"
                  data-nama="<?= strtolower($h['nama_barang']) ?>">
                <td><?= $h['no'] ?></td>
                <td style="font-weight:500;max-width:200px;word-break:break-word"><?= htmlspecialchars($h['nama_barang']) ?></td>
                <td class="font-mono"><?= number_format($h['qty'],0,'.',',') ?></td>
                <td class="font-mono"><?= number_format($h['total'],0,'.',',') ?></td>
                <td class="font-mono"><?= $h['qty_norm'] ?></td>
                <td class="font-mono"><?= $h['total_norm'] ?></td>
                <td class="font-mono"><?= $h['jarak_c1'] ?></td>
                <td class="font-mono"><?= $h['jarak_c2'] ?></td>
                <td class="font-mono"><?= $h['jarak_c3'] ?></td>
                <td class="font-mono" style="font-weight:500;color:<?= $wc ?>"><?= $h['jarak_min'] ?></td>
                <td>
                  <span style="display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:600;color:<?= $wc ?>">
                    <span style="width:7px;height:7px;border-radius:50%;background:<?= $wc ?>"></span>
                    <?= strtoupper($cl) ?>
                  </span>
                </td>
                <td><span class="badge <?= $cl==='c1'?'badge-green':($cl==='c2'?'badge-amber':'badge-gray') ?>"><?= ucwords($h['kategori']) ?></span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <?php endif; ?>
    </main>
    <footer class="app-footer">
      <div class="footer-left"><div class="online-dot"></div><?= APP_NAME ?> &copy; <?= date('Y') ?></div>
      <div class="footer-right">
        <div class="footer-stat">Sesi: <span><?= htmlspecialchars($sesi['nama_periode'] ?? '—') ?></span></div>
        <div class="footer-stat">Versi: <span><?= APP_VERSION ?></span></div>
      </div>
    </footer>
  </div>
</div>

<script>
// ── Scatter Plot ──────────────────────────────────────────
<?php if ($hasil): ?>
const scatterDatasets = [
  {
    label: 'C1 — Paling Laris',
    data: <?= json_encode($scatter_data['c1']) ?>,
    backgroundColor: '#2d6a4f90', borderColor: '#2d6a4f', pointRadius: 5,
  },
  {
    label: 'C2 — Cukup Laris',
    data: <?= json_encode($scatter_data['c2']) ?>,
    backgroundColor: '#f59e0b90', borderColor: '#f59e0b', pointRadius: 5,
  },
  {
    label: 'C3 — Kurang Laris',
    data: <?= json_encode($scatter_data['c3']) ?>,
    backgroundColor: '#94a3b890', borderColor: '#94a3b8', pointRadius: 4,
  },
  // Centroid markers
  <?php if ($centroid_akhir): ?>
  {
    label: 'Centroid',
    data: [
      <?php foreach ($centroid_akhir as $j => $c): ?>
      { x: <?= $c[0] ?>, y: <?= $c[1] ?> },
      <?php endforeach; ?>
    ],
    backgroundColor: '#ef4444',
    pointStyle: 'crossRot',
    pointRadius: 10, pointBorderWidth: 3,
    borderColor: '#ef4444',
  },
  <?php endif; ?>
];
new Chart(document.getElementById('chartScatter'), {
  type: 'scatter', data: { datasets: scatterDatasets },
  options: {
    responsive: true,
    plugins: {
      legend: { position: 'bottom', labels: { font: { size: 11 } } },
      tooltip: {
        callbacks: {
          label: ctx => {
            const d = ctx.raw;
            return d.nama
              ? `${d.nama} (${d.x?.toFixed(4)}, ${d.y?.toFixed(4)})`
              : `(${d.x?.toFixed(4)}, ${d.y?.toFixed(4)})`;
          }
        }
      }
    },
    scales: {
      x: { title: { display: true, text: 'Qty (Normalized)', font: { size: 11 } } },
      y: { title: { display: true, text: 'Total (Normalized)', font: { size: 11 } } },
    }
  }
});

// ── SSE Chart ────────────────────────────────────────────
new Chart(document.getElementById('chartSSE'), {
  type: 'line',
  data: {
    labels: [<?= implode(',', array_map(fn($v) => '"Iterasi '.$v.'"', $sse_labels)) ?>],
    datasets: [{
      label: 'SSE',
      data: [<?= implode(',', $sse_values) ?>],
      borderColor: '#2d6a4f', backgroundColor: '#d8f3dc80',
      tension: 0.3, fill: true,
      pointRadius: 5, pointBackgroundColor: '#2d6a4f',
    }]
  },
  options: {
    responsive: true,
    plugins: {
      legend: { display: false },
      datalabels: {
        anchor: 'end', align: 'top',
        font: { size: 9 }, color: '#4a5568',
        formatter: v => v.toFixed(4)
      }
    },
    scales: {
      x: { grid: { display: false }, ticks: { font: { size: 10 } } },
      y: { grid: { color: '#f0f0f0' }, ticks: { font: { size: 10 } } }
    }
  },
  plugins: [ChartDataLabels]
});
<?php endif; ?>

// ── Filter tabel ─────────────────────────────────────────
function filterTable() {
  const q  = document.getElementById('searchInput').value.toLowerCase();
  const cl = document.getElementById('filterCluster').value;
  document.querySelectorAll('#tabelHasil .row-cluster').forEach(row => {
    const nama    = row.dataset.nama;
    const cluster = row.dataset.cluster;
    const ok = (!q || nama.includes(q)) && (!cl || cluster === cl);
    row.style.display = ok ? '' : 'none';
  });
}

// ── Toggle iterasi detail ────────────────────────────────
function toggleIterasi() {
  const el  = document.getElementById('iterasiDetail');
  const btn = document.getElementById('btnIterasi');
  const show = el.style.display === 'none';
  el.style.display = show ? 'block' : 'none';
  btn.textContent  = show ? 'Sembunyikan' : 'Tampilkan';
}

// ── Card click interaction ────────────────────────────────
function cardClick(el, msg) {
  // Animasi press
  el.style.transform = 'scale(0.94) translateY(2px)';
  el.style.transition = 'transform 0.1s ease';
  setTimeout(() => {
    el.style.transform = '';
    el.style.transition = 'transform 0.35s cubic-bezier(.34,1.56,.64,1), box-shadow 0.18s ease';
  }, 120);

  // Ripple
  const ripple = document.createElement('div');
  ripple.style.cssText = 'position:absolute;width:60px;height:60px;border-radius:50%;background:rgba(255,255,255,0.22);left:50%;top:50%;margin:-30px 0 0 -30px;transform:scale(0);animation:cardRipple 0.5s linear forwards;pointer-events:none;z-index:2';
  el.appendChild(ripple);
  setTimeout(() => ripple.remove(), 500);

  // Info box
  const box = document.getElementById('cardInfoBox');
  box.style.display = 'block';
  box.style.opacity = '0';
  box.textContent = msg;
  setTimeout(() => box.style.opacity = '1', 10);
}

// Auto-filter dari parameter URL
const urlParams = new URLSearchParams(window.location.search);
const clusterParam = urlParams.get('cluster');
if (clusterParam) {
  document.getElementById('filterCluster').value = clusterParam;
  filterTable();
  // Scroll ke tabel
  document.querySelector('.card:last-of-type').scrollIntoView({ behavior: 'smooth' });
}
</script>
</body>
</html>