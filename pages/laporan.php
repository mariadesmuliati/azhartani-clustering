<?php
// pages/laporan.php
require_once '../includes/auth.php';
$active_page     = 'laporan';
$page_title      = 'Laporan';
$page_breadcrumb = 'Azhar Tani Mandiri / Laporan';

$sesi_id = intval($_GET['sesi_id'] ?? 0);
$format  = $_GET['format'] ?? '';

if (!$sesi_id) {
    $s = dbFetchOne($conn, "SELECT id FROM tb_sesi WHERE status='selesai' ORDER BY created_at DESC LIMIT 1");
    $sesi_id = $s ? $s['id'] : 0;
}
$sesi    = $sesi_id ? dbFetchOne($conn, "SELECT * FROM tb_sesi WHERE id=?", [$sesi_id], 'i') : null;
$semua_sesi = dbFetchAll($conn, "SELECT id,nama_periode,created_at FROM tb_sesi WHERE status='selesai' ORDER BY created_at DESC");

// ── Export CSV ─────────────────────────────────────────────
if ($format === 'csv' && $sesi_id) {
    $hasil = dbFetchAll($conn, "SELECT * FROM tb_hasil WHERE sesi_id=? ORDER BY cluster,no", [$sesi_id],'i');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_cluster_'.$sesi_id.'_'.date('Ymd').'.csv"');
    $out = fopen('php://output','w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8
    fputcsv($out,['No','Nama Barang','Qty','Total','Qty_Norm','Total_Norm','Jarak C1','Jarak C2','Jarak C3','Jarak Min','Cluster','Kategori'],';');
    foreach ($hasil as $h) {
        fputcsv($out,[
            $h['no'],$h['nama_barang'],$h['qty'],$h['total'],
            $h['qty_norm'],$h['total_norm'],
            $h['jarak_c1'],$h['jarak_c2'],$h['jarak_c3'],$h['jarak_min'],
            strtoupper($h['cluster']), ucwords($h['kategori'])
        ],';');
    }
    fclose($out); exit;
}

// ── Export HTML (untuk print/PDF) ─────────────────────────
if ($format === 'print' && $sesi_id) {
    $hasil   = dbFetchAll($conn, "SELECT * FROM tb_hasil WHERE sesi_id=? ORDER BY cluster,no", [$sesi_id],'i');
    $iterasi = dbFetchAll($conn, "SELECT * FROM tb_iterasi WHERE sesi_id=? ORDER BY iterasi", [$sesi_id],'i');
    $dist = ['c1'=>0,'c2'=>0,'c3'=>0];
    foreach ($hasil as $h) $dist[$h['cluster']]++;
    $ca  = json_decode($sesi['centroid_akhir'],true);
    $caw = json_decode($sesi['centroid_awal'],true);
    ?><!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">
    <title>Laporan Clustering — <?= htmlspecialchars($sesi['nama_periode']) ?></title>
    <style>
      *{box-sizing:border-box;margin:0;padding:0}
      body{font-family:'Segoe UI',sans-serif;font-size:11px;color:#111;padding:20px}
      h1{font-size:16px;color:#1a4731;margin-bottom:4px}
      h2{font-size:13px;color:#2d6a4f;margin:16px 0 8px;border-bottom:1px solid #d8f3dc;padding-bottom:4px}
      .meta{font-size:10px;color:#666;margin-bottom:16px}
      table{width:100%;border-collapse:collapse;margin-bottom:16px;font-size:10px}
      th{background:#2d6a4f;color:#fff;padding:6px 8px;text-align:left}
      td{padding:5px 8px;border-bottom:0.5px solid #e2e8f0}
      tr:nth-child(even) td{background:#f7f8f5}
      .badge{padding:2px 6px;border-radius:10px;font-size:9px;font-weight:600}
      .bg-green{background:#dcfce7;color:#166534}
      .bg-amber{background:#fef3c7;color:#92400e}
      .bg-gray{background:#f1f5f9;color:#475569}
      .stat-row{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:16px}
      .stat-box{border:1px solid #d8f3dc;border-radius:8px;padding:10px;text-align:center}
      .stat-num{font-size:18px;font-weight:700;color:#1a4731}
      .stat-lbl{font-size:9px;color:#666;margin-top:2px}
      @media print{body{padding:10px}button{display:none}}
    </style>
    </head><body>
    <div style="display:flex;justify-content:space-between;align-items:flex-start">
      <div>
        <h1>Laporan Hasil Clustering K-Means</h1>
        <h1 style="font-size:14px;color:#2d6a4f"><?= htmlspecialchars($sesi['nama_periode']) ?></h1>
        <div class="meta">Toko Azhar Tani Mandiri &mdash; Dicetak: <?= date('d M Y, H:i') ?></div>
      </div>
      <button onclick="window.print()" style="padding:8px 16px;background:#2d6a4f;color:#fff;border:none;border-radius:8px;cursor:pointer">Cetak / Simpan PDF</button>
    </div>

    <h2>Ringkasan Hasil</h2>
    <div class="stat-row">
      <div class="stat-box"><div class="stat-num"><?= $sesi['jumlah_produk'] ?></div><div class="stat-lbl">Total Produk</div></div>
      <div class="stat-box"><div class="stat-num" style="color:#2d6a4f"><?= $dist['c1'] ?></div><div class="stat-lbl">Paling Laris (C1)</div></div>
      <div class="stat-box"><div class="stat-num" style="color:#b45309"><?= $dist['c2'] ?></div><div class="stat-lbl">Cukup Laris (C2)</div></div>
      <div class="stat-box"><div class="stat-num" style="color:#475569"><?= $dist['c3'] ?></div><div class="stat-lbl">Kurang Laris (C3)</div></div>
    </div>
    <table><thead><tr><th>Parameter</th><th>Nilai</th></tr></thead><tbody>
      <tr><td>Metode</td><td>K-Means Manual (K=3)</td></tr>
      <tr><td>Normalisasi</td><td>Min-Max Normalization</td></tr>
      <tr><td>Total iterasi</td><td><?= $sesi['total_iterasi'] ?></td></tr>
      <tr><td>SSE akhir</td><td><?= $sesi['sse_akhir'] ?></td></tr>
      <tr><td>Silhouette Score</td><td><?= $sesi['silhouette_score'] ?></td></tr>
      <tr><td>Data mentah</td><td><?= number_format($sesi['jumlah_data_mentah']) ?> baris</td></tr>
    </tbody></table>

    <h2>Log Iterasi K-Means</h2>
    <table><thead><tr><th>Iterasi</th><th>SSE C1</th><th>SSE C2</th><th>SSE C3</th><th>SSE Total</th><th>Angg. C1</th><th>Angg. C2</th><th>Angg. C3</th></tr></thead>
    <tbody><?php foreach ($iterasi as $it): ?>
      <tr><td><?= $it['iterasi'] ?></td><td><?= $it['sse_c1'] ?></td><td><?= $it['sse_c2'] ?></td><td><?= $it['sse_c3'] ?></td>
          <td><strong><?= $it['sse_total'] ?></strong></td><td><?= $it['jumlah_c1'] ?></td><td><?= $it['jumlah_c2'] ?></td><td><?= $it['jumlah_c3'] ?></td></tr>
    <?php endforeach; ?></tbody></table>

    <h2>Tabel Hasil Clustering — Semua Produk</h2>
    <table><thead><tr><th>No</th><th>Nama Barang</th><th>Qty</th><th>Total (Rp)</th><th>Qty Norm</th><th>Total Norm</th><th>Jarak C1</th><th>Jarak C2</th><th>Jarak C3</th><th>Min</th><th>Cluster</th><th>Kategori</th></tr></thead>
    <tbody><?php foreach ($hasil as $h): ?>
      <tr>
        <td><?= $h['no'] ?></td><td><?= htmlspecialchars($h['nama_barang']) ?></td>
        <td><?= number_format($h['qty'],0,'.',',') ?></td>
        <td><?= number_format($h['total'],0,'.',',') ?></td>
        <td><?= $h['qty_norm'] ?></td><td><?= $h['total_norm'] ?></td>
        <td><?= $h['jarak_c1'] ?></td><td><?= $h['jarak_c2'] ?></td><td><?= $h['jarak_c3'] ?></td>
        <td><?= $h['jarak_min'] ?></td>
        <td><span class="badge <?= $h['cluster']==='c1'?'bg-green':($h['cluster']==='c2'?'bg-amber':'bg-gray') ?>"><?= strtoupper($h['cluster']) ?></span></td>
        <td><?= ucwords($h['kategori']) ?></td>
      </tr>
    <?php endforeach; ?></tbody></table>
    <div style="text-align:center;font-size:9px;color:#999;margin-top:20px;border-top:1px solid #eee;padding-top:8px">
      Azhar Tani Mandiri &copy; <?= date('Y') ?> — Sistem Analisis K-Means Clustering
    </div>
    </body></html>
    <?php exit;
}

// Ambil hasil untuk preview
$hasil = $sesi_id ? dbFetchAll($conn, "SELECT cluster,COUNT(*) as jml FROM tb_hasil WHERE sesi_id=? GROUP BY cluster", [$sesi_id],'i') : [];
$dist = ['c1'=>0,'c2'=>0,'c3'=>0];
foreach ($hasil as $h) $dist[$h['cluster']] = $h['jml'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Laporan — Azhar Tani Mandiri</title>
  <link rel="manifest" href="../manifest.json">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="app-shell">
  <?php include '../includes/sidebar.php'; ?>
  <div class="main-area">
    <?php include '../includes/topbar.php'; ?>
    <main class="content">

      <!-- Pilih sesi -->
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:18px">
        <select onchange="window.location.href='laporan.php?sesi_id='+this.value"
                style="padding:8px 12px;border:1px solid var(--border);border-radius:9px;font-size:13px;color:var(--text1);outline:none;background:var(--surface)">
          <?php foreach ($semua_sesi as $ss): ?>
          <option value="<?= $ss['id'] ?>" <?= $sesi_id==$ss['id']?'selected':'' ?>>
            <?= htmlspecialchars($ss['nama_periode']) ?> — <?= date('d M Y', strtotime($ss['created_at'])) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>

      <?php if (!$sesi): ?>
      <div style="text-align:center;padding:50px;color:var(--text3)">
        <div style="font-size:14px">Pilih periode untuk melihat laporan</div>
      </div>
      <?php else: ?>

      <div class="grid-2" style="align-items:start">
        <div style="display:flex;flex-direction:column;gap:14px">

          <div class="card">
            <div class="card-head"><div class="card-title">Ringkasan laporan</div></div>
            <div class="card-body">
              <?php $info = [
                ['Periode', htmlspecialchars($sesi['nama_periode'])],
                ['Total produk', $sesi['jumlah_produk'].' produk'],
                ['Data mentah', number_format($sesi['jumlah_data_mentah']).' baris'],
                ['Iterasi', $sesi['total_iterasi'].' iterasi'],
                ['SSE akhir', $sesi['sse_akhir']],
                ['Silhouette', $sesi['silhouette_score']],
                ['Diproses', date('d M Y, H:i', strtotime($sesi['created_at']))],
              ];
              foreach ($info as $row): ?>
              <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:0.5px solid var(--border)">
                <span style="font-size:12px;color:var(--text2)"><?= $row[0] ?></span>
                <span style="font-size:12px;font-weight:500;color:var(--text1)"><?= $row[1] ?></span>
              </div>
              <?php endforeach; ?>
              <div style="margin-top:14px;display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px">
                <div style="background:#d8f3dc;border-radius:8px;padding:10px;text-align:center">
                  <div style="font-size:18px;font-weight:600;color:#1a4731"><?= $dist['c1'] ?></div>
                  <div style="font-size:10px;color:#2d6a4f">Paling laris</div>
                </div>
                <div style="background:#fef3c7;border-radius:8px;padding:10px;text-align:center">
                  <div style="font-size:18px;font-weight:600;color:#92400e"><?= $dist['c2'] ?></div>
                  <div style="font-size:10px;color:#b45309">Cukup laris</div>
                </div>
                <div style="background:#f1f5f9;border-radius:8px;padding:10px;text-align:center">
                  <div style="font-size:18px;font-weight:600;color:#475569"><?= $dist['c3'] ?></div>
                  <div style="font-size:10px;color:#64748b">Kurang laris</div>
                </div>
              </div>
            </div>
          </div>

          <!-- Saran -->
          <div class="card">
            <div class="card-head"><div class="card-title">Saran &amp; rekomendasi</div></div>
            <div class="card-body">
              <div style="display:flex;gap:8px;padding:10px;background:#f0fdf4;border-radius:8px;margin-bottom:8px">
                <div style="width:8px;height:8px;border-radius:50%;background:#2d6a4f;margin-top:3px;flex-shrink:0"></div>
                <div style="font-size:12px;line-height:1.5"><strong>Paling laris (<?= $dist['c1'] ?> produk)</strong><br>Pastikan stok selalu tersedia. Produk ini memiliki volume penjualan dan pendapatan tertinggi.</div>
              </div>
              <div style="display:flex;gap:8px;padding:10px;background:#fffbeb;border-radius:8px;margin-bottom:8px">
                <div style="width:8px;height:8px;border-radius:50%;background:#f59e0b;margin-top:3px;flex-shrink:0"></div>
                <div style="font-size:12px;line-height:1.5"><strong>Cukup laris (<?= $dist['c2'] ?> produk)</strong><br>Pertahankan stok, pertimbangkan bundling atau promo untuk meningkatkan penjualan.</div>
              </div>
              <div style="display:flex;gap:8px;padding:10px;background:#f8fafc;border-radius:8px">
                <div style="width:8px;height:8px;border-radius:50%;background:#94a3b8;margin-top:3px;flex-shrink:0"></div>
                <div style="font-size:12px;line-height:1.5"><strong>Kurang laris (<?= $dist['c3'] ?> produk)</strong><br>Evaluasi harga, kurangi kuantitas pemesanan ulang, atau pertimbangkan promosi khusus.</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Kanan: tombol unduh -->
        <div class="card">
          <div class="card-head"><div class="card-title">Unduh laporan</div></div>
          <div class="card-body" style="display:flex;flex-direction:column;gap:10px">
            <a href="laporan.php?sesi_id=<?= $sesi_id ?>&format=print"
               target="_blank" class="btn btn-primary btn-full">
              <svg viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
              Cetak / Simpan PDF
            </a>
            <a href="laporan.php?sesi_id=<?= $sesi_id ?>&format=csv"
               class="btn btn-secondary btn-full">
              <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
              Unduh CSV (Excel)
            </a>
            <a href="hasil.php?sesi_id=<?= $sesi_id ?>"
               class="btn btn-secondary btn-full">
              <svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
              Lihat grafik &amp; tabel lengkap
            </a>

            <div class="alert alert-info" style="margin-top:6px">
              <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
              <div class="alert-text">
                <strong>PDF:</strong> Buka di tab baru, lalu Ctrl+P → Save as PDF.<br>
                <strong>CSV:</strong> Bisa dibuka langsung di Excel/Spreadsheet.
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>

    </main>
    <footer class="app-footer">
      <div class="footer-left"><div class="online-dot"></div><?= APP_NAME ?> &copy; <?= date('Y') ?></div>
      <div class="footer-right"><div class="footer-stat">Versi: <span><?= APP_VERSION ?></span></div></div>
    </footer>
  </div>
</div>
</body>
</html>
