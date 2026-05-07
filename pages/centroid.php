<?php
// pages/centroid.php
require_once '../includes/auth.php';
$active_page     = 'centroid';
$page_title      = 'Pengaturan Centroid';
$page_breadcrumb = 'Azhar Tani Mandiri / Pengaturan Centroid';

$DEFAULT = [
    ['qty'=>0.6157,'total'=>0.1505],
    ['qty'=>0.1116,'total'=>0.0322],
    ['qty'=>0.0207,'total'=>0.0056],
];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Simpan ke file config atau session — untuk simplisitas kita simpan di file JSON
    $baru = [
        ['qty'=>floatval($_POST['c1_qty']),'total'=>floatval($_POST['c1_total'])],
        ['qty'=>floatval($_POST['c2_qty']),'total'=>floatval($_POST['c2_total'])],
        ['qty'=>floatval($_POST['c3_qty']),'total'=>floatval($_POST['c3_total'])],
    ];
    file_put_contents('../config/centroid_custom.json', json_encode($baru));
    $msg = 'Centroid berhasil disimpan.';
}

// Baca centroid saat ini
$custom_file = '../config/centroid_custom.json';
$current = file_exists($custom_file) ? json_decode(file_get_contents($custom_file), true) : $DEFAULT;

// Ambil centroid akhir dari sesi-sesi sebelumnya
$sesi_list = dbFetchAll($conn,
    "SELECT id, nama_periode, centroid_akhir, sse_akhir, created_at
     FROM tb_sesi WHERE status='selesai' ORDER BY created_at DESC LIMIT 5"
);

$cl_colors = ['#2d6a4f','#f59e0b','#94a3b8'];
$cl_labels = ['Paling Laris','Cukup Laris','Kurang Laris'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Pengaturan Centroid — Azhar Tani Mandiri</title>
  <link rel="manifest" href="../manifest.json">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="app-shell">
  <?php include '../includes/sidebar.php'; ?>
  <div class="main-area">
    <?php include '../includes/topbar.php'; ?>
    <main class="content">

      <?php if ($msg): ?>
      <div class="alert alert-success mb-16">
        <svg viewBox="0 0 24 24" fill="none" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
        <div class="alert-text"><?= $msg ?></div>
      </div>
      <?php endif; ?>

      <div class="grid-2" style="align-items:start">
        <div style="display:flex;flex-direction:column;gap:14px">

          <div class="card">
            <div class="card-head">
              <div>
                <div class="card-title">Centroid awal aktif</div>
                <div style="font-size:11px;color:var(--text3);margin-top:2px">Digunakan saat proses clustering dijalankan</div>
              </div>
              <div style="display:flex;gap:6px">
                <button type="button" class="btn btn-sm btn-secondary" onclick="setDefault()">Reset default</button>
              </div>
            </div>
            <div class="card-body">
              <div class="alert alert-info mb-16">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <div class="alert-text">
                  Centroid default berasal daridata 2024–2026.
                  Ubah hanya jika ada alasan khusus. Nilai di luar rentang 0–1 tidak valid.
                </div>
              </div>

              <form method="POST" id="formCentroid">
                <table style="width:100%;border-collapse:collapse;font-size:12px;margin-bottom:16px">
                  <thead>
                    <tr>
                      <th style="text-align:left;padding:8px 10px;border-bottom:0.5px solid var(--border);font-size:11px;color:var(--text2)">Cluster</th>
                      <th style="text-align:left;padding:8px 10px;border-bottom:0.5px solid var(--border);font-size:11px;color:var(--text2)">Kategori</th>
                      <th style="padding:8px 10px;border-bottom:0.5px solid var(--border);font-size:11px;color:var(--text2);text-align:center">Qty_Norm</th>
                      <th style="padding:8px 10px;border-bottom:0.5px solid var(--border);font-size:11px;color:var(--text2);text-align:center">Total_Norm</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php for ($j=0; $j<3; $j++):
                      $num = $j+1;
                      $clr = $cl_colors[$j];
                      $lbl = $cl_labels[$j];
                      $bdg = $j===0?'badge-green':($j===1?'badge-amber':'badge-gray');
                    ?>
                    <tr>
                      <td style="padding:10px;border-bottom:0.5px solid var(--border)">
                        <span style="display:inline-block;width:9px;height:9px;border-radius:3px;background:<?= $clr ?>;margin-right:6px;vertical-align:middle"></span>
                        <strong>C<?= $num ?></strong>
                      </td>
                      <td style="padding:10px;border-bottom:0.5px solid var(--border)">
                        <span class="badge <?= $bdg ?>"><?= $lbl ?></span>
                      </td>
                      <td style="padding:10px;border-bottom:0.5px solid var(--border);text-align:center">
                        <input type="number" name="c<?= $num ?>_qty" id="c<?= $num ?>_qty"
                               value="<?= $current[$j]['qty'] ?>"
                               step="0.0001" min="0" max="1"
                               data-default="<?= $DEFAULT[$j]['qty'] ?>"
                               style="width:90px;padding:6px 8px;border:0.5px solid var(--border);border-radius:6px;font-size:12px;text-align:center;font-family:monospace;outline:none">
                      </td>
                      <td style="padding:10px;border-bottom:0.5px solid var(--border);text-align:center">
                        <input type="number" name="c<?= $num ?>_total" id="c<?= $num ?>_total"
                               value="<?= $current[$j]['total'] ?>"
                               step="0.0001" min="0" max="1"
                               data-default="<?= $DEFAULT[$j]['total'] ?>"
                               style="width:90px;padding:6px 8px;border:0.5px solid var(--border);border-radius:6px;font-size:12px;text-align:center;font-family:monospace;outline:none">
                      </td>
                    </tr>
                    <?php endfor; ?>
                  </tbody>
                </table>

                <div style="display:flex;gap:8px">
                  <button type="submit" class="btn btn-primary">Simpan centroid</button>
                  <button type="button" class="btn btn-secondary" onclick="setDefault()">Reset ke default </button>
                </div>
              </form>
            </div>
          </div>

          <!-- Centroid default referensi -->
          <div class="card">
            <div class="card-head"><div class="card-title">Centroid default</div></div>
            <div class="card-body">
              <?php foreach ($DEFAULT as $j => $d): ?>
              <div style="display:flex;align-items:center;gap:12px;padding:9px 0;border-bottom:0.5px solid var(--border)">
                <span style="display:inline-block;width:9px;height:9px;border-radius:3px;background:<?= $cl_colors[$j] ?>"></span>
                <span style="font-size:12px;font-weight:500;min-width:30px">C<?= $j+1 ?></span>
                <span class="badge <?= $j===0?'badge-green':($j===1?'badge-amber':'badge-gray') ?> "><?= $cl_labels[$j] ?></span>
                <span style="margin-left:auto;font-size:12px;font-family:monospace;color:var(--text1)">
                  Qty: <strong><?= $d['qty'] ?></strong> &nbsp;|&nbsp; Total: <strong><?= $d['total'] ?></strong>
                </span>
              </div>
              <?php endforeach; ?>
              <div style="margin-top:10px;font-size:10px;color:var(--text3)">
                Sumber: penelitian Maria Desmuliati, Azhar Tani Mandiri 2026
              </div>
            </div>
          </div>
        </div>

        <!-- Kanan: centroid dari sesi sebelumnya -->
        <div class="card">
          <div class="card-head">
            <div class="card-title">Centroid akhir sesi sebelumnya</div>
            <div style="font-size:11px;color:var(--text3)">Klik "Gunakan" untuk memakai centroid ini</div>
          </div>
          <div class="card-body">
            <?php if ($sesi_list): ?>
            <?php foreach ($sesi_list as $s):
              $ca = json_decode($s['centroid_akhir'], true);
              if (!$ca) continue;
            ?>
            <div style="border:0.5px solid var(--border);border-radius:10px;padding:12px 14px;margin-bottom:10px">
              <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
                <div>
                  <div style="font-size:12px;font-weight:500;color:var(--text1)"><?= htmlspecialchars($s['nama_periode']) ?></div>
                  <div style="font-size:10px;color:var(--text3)"><?= date('d M Y', strtotime($s['created_at'])) ?> &middot; SSE <?= $s['sse_akhir'] ?></div>
                </div>
                <button type="button"
                        onclick="pakaiCentroid(<?= htmlspecialchars(json_encode($ca)) ?>)"
                        class="btn btn-sm btn-secondary">Gunakan</button>
              </div>
              <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:6px">
                <?php for ($j=0; $j<3 && isset($ca[$j]); $j++): ?>
                <div style="background:var(--bg);border-radius:6px;padding:6px 8px;text-align:center">
                  <div style="font-size:9px;color:var(--text3)">C<?= $j+1 ?></div>
                  <div style="font-size:10px;font-family:monospace;color:var(--text1);margin-top:2px">
                    <?= $ca[$j][0] ?><br><?= $ca[$j][1] ?>
                  </div>
                </div>
                <?php endfor; ?>
              </div>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div style="text-align:center;padding:30px 0;color:var(--text3);font-size:12px">
              Belum ada sesi selesai
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

    </main>
    <footer class="app-footer">
      <div class="footer-left"><div class="online-dot"></div><?= APP_NAME ?> &copy; <?= date('Y') ?></div>
      <div class="footer-right"><div class="footer-stat">Versi: <span><?= APP_VERSION ?></span></div></div>
    </footer>
  </div>
</div>
<script>
const defaults = [
  {qty:0.6157,total:0.1505},
  {qty:0.1116,total:0.0322},
  {qty:0.0207,total:0.0056},
];
function setDefault() {
  defaults.forEach((d,i) => {
    document.getElementById('c'+(i+1)+'_qty').value   = d.qty;
    document.getElementById('c'+(i+1)+'_total').value = d.total;
  });
}
function pakaiCentroid(ca) {
  ca.forEach((c,i) => {
    document.getElementById('c'+(i+1)+'_qty').value   = c[0];
    document.getElementById('c'+(i+1)+'_total').value = c[1];
  });
  document.getElementById('formCentroid').scrollIntoView({behavior:'smooth'});
}
</script>
</body>
</html>
