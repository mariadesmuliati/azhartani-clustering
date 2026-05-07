<?php
require_once '../includes/auth.php';
$active_page     = 'upload';
$page_title      = 'Upload Data';
$page_breadcrumb = 'Azhar Tani Mandiri / Upload Data';

$msg     = '';
$type    = '';
$sesi_id = null;

// ── Proses upload ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file_excel'])) {
    $file    = $_FILES['file_excel'];
    $periode = trim($_POST['nama_periode'] ?? '');
    $allowed = ['csv', 'xlsx'];
    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $msg = 'Upload gagal. Coba lagi.'; $type = 'error';
    } elseif (!in_array($ext, $allowed)) {
        $msg = 'Format file tidak didukung. Gunakan .xlsx atau .csv.'; $type = 'error';
    } elseif ($file['size'] > 10 * 1024 * 1024) {
        $msg = 'Ukuran file melebihi 10 MB.'; $type = 'error';
    } elseif (!$periode) {
        $msg = 'Nama periode harus diisi.'; $type = 'error';
    } else {
        // ── Parse LANGSUNG dari file temp (tanpa pindah dulu) ──
        $tempPath = $file['tmp_name'];

        if ($ext === 'csv') {
            $rows = parseCSV($tempPath);
        } else {
            $rows = parseXLSX($tempPath);
        }

        if (empty($rows)) {
            $msg = 'File kosong atau format kolom tidak sesuai.'; $type = 'error';
        } else {
            // Simpan file ke folder uploads (opsional, tidak blocking)
            $filename = 'upload_' . time() . '_' . preg_replace('/[^a-zA-Z0-9.]/', '_', $file['name']);
            if (!is_dir('../uploads/')) {
                mkdir('../uploads/', 0777, true);
            }
            @copy($tempPath, '../uploads/' . $filename);

            // Buat sesi baru
            $sesi_id = dbInsert($conn,
                "INSERT INTO tb_sesi (nama_periode, nama_file, status) VALUES (?,?,'proses')",
                [$periode, $filename ?? $file['name']], 'ss'
            );

            // Insert ke tb_upload
            $jumlah = 0;
            foreach ($rows as $row) {
                if (empty($row['nama_barang'])) continue;
                $tanggal = !empty($row['tanggal']) ? formatTanggal($row['tanggal']) : null;
                $qty   = floatval(str_replace(',', '', $row['qty']   ?? 0));
                $harga = floatval(str_replace(',', '', $row['harga'] ?? 0));
                $total = floatval(str_replace(',', '', $row['total'] ?? 0));
                // Hitung total otomatis jika 0
                if ($total == 0 && $qty > 0 && $harga > 0) $total = $qty * $harga;

                dbInsert($conn,
                    "INSERT INTO tb_upload (sesi_id,no,tanggal,nama_barang,qty,harga,total)
                     VALUES (?,?,?,?,?,?,?)",
                    [$sesi_id, ++$jumlah, $tanggal,
                     trim($row['nama_barang']), $qty, $harga, $total],
                    'iissddd'
                );
            }

            // Update jumlah data mentah di sesi
            $conn->query("UPDATE tb_sesi SET jumlah_data_mentah=$jumlah WHERE id=$sesi_id");
            $msg  = "✓ Berhasil upload $jumlah baris data. Silakan lanjut ke proses clustering.";
            $type = 'success';
        }
    }
}

// ── Helper: parse CSV ──────────────────────────────────────
function parseCSV($path) {
    $rows = []; $header = null;
    if (($h = fopen($path, 'r')) !== false) {
        while (($data = fgetcsv($h, 1000, ',')) !== false) {
            if (!$header) {
                $header = array_map(fn($v) => strtolower(trim($v)), $data);
                continue;
            }
            if (count($data) < 3) continue;
            $row = array_combine(array_slice($header, 0, count($data)), $data);
            $rows[] = normalizeKeys($row);
        }
        fclose($h);
    }
    return $rows;
}

// ── Helper: parse XLSX (baca sebagai ZIP+XML) ──────────────
function parseXLSX($path) {
    $rows = [];
    $zip  = new ZipArchive();
    if ($zip->open($path) !== true) return [];

    // ── Baca shared strings dengan namespace-safe ──
    $strings = [];
    $ssXml   = $zip->getFromName('xl/sharedStrings.xml');
    if ($ssXml) {
        // Hapus namespace agar xpath/simplexml tidak error
        $ssXml = preg_replace('/xmlns[^=]*="[^"]*"/i', '', $ssXml);
        $ss = simplexml_load_string($ssXml);
        if ($ss) {
            foreach ($ss->si as $si) {
                $t = '';
                // Ambil semua <t> di dalam <si> termasuk nested
                foreach ($si->xpath('.//t') as $node) {
                    $t .= (string)$node;
                }
                $strings[] = $t;
            }
        }
    }

    // Baca sheet1
    $shXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    if (!$shXml) return [];

    // Hapus SEMUA namespace agar simplexml tidak error
    // 1. Hapus deklarasi xmlns (xmlns="..." dan xmlns:prefix="...")
    $shXml = preg_replace('/\s+xmlns(?::\w+)?="[^"]*"/i', '', $shXml);
    // 2. Hapus atribut ber-prefix namespace (mc:Ignorable, x14ac:dyDescent, xr:uid, dst)
    $shXml = preg_replace('/\s+\w+:\w+="[^"]*"/i', '', $shXml);
    // 3. Hapus tag ber-prefix namespace (<mc:AlternateContent>, dst) — jarang tapi aman
    $shXml = preg_replace('/<\/?[a-zA-Z]+:[^>]*>/i', '', $shXml);

    $sh = simplexml_load_string($shXml);
    if (!$sh) return [];

    // ── Kumpulkan semua baris dulu ──
    $allRows = [];
    foreach ($sh->sheetData->row as $row) {
        $cells = [];
        foreach ($row->c as $cell) {
            $ref       = (string)$cell['r'];
            $colLetter = preg_replace('/[0-9]/', '', $ref);
            $colIdx    = colToNum($colLetter);
            $type      = (string)$cell['t'];
            $val       = '';

            if ($type === 's') {
                // Shared string — index ke array $strings
                $idx = isset($cell->v) ? intval((string)$cell->v) : -1;
                $val = ($idx >= 0 && isset($strings[$idx])) ? $strings[$idx] : '';
            } elseif ($type === 'str' || $type === 'inlineStr') {
                $val = isset($cell->v) ? (string)$cell->v : '';
            } elseif (isset($cell->v)) {
                $val = (string)$cell->v;
            }
            $cells[$colIdx] = trim($val);
        }
        ksort($cells);
        $allRows[] = array_values($cells);
    }

    if (empty($allRows)) return [];

    // ── Cari baris header: baris pertama yang punya kata kunci kolom ──
    $headerIdx = -1;
    $headerRow = null;
    $keywords  = ['nama barang','nama_barang','namabarang','produk','barang','item','name',
                  'qty','quantity','jumlah','harga','price','total','amount'];

    foreach ($allRows as $i => $cells) {
        $lower = array_map(fn($v) => strtolower(trim($v)), $cells);
        foreach ($lower as $cell) {
            if (in_array($cell, $keywords)) {
                $headerIdx = $i;
                $headerRow = $lower;
                break 2;
            }
        }
    }

    // Kalau tidak ketemu header, pakai baris pertama yang tidak kosong
    if ($headerIdx < 0) {
        foreach ($allRows as $i => $cells) {
            $nonEmpty = array_filter($cells, fn($v) => $v !== '');
            if (count($nonEmpty) >= 3) {
                $headerIdx = $i;
                $headerRow = array_map(fn($v) => strtolower(trim($v)), $cells);
                break;
            }
        }
    }

    if ($headerIdx < 0 || !$headerRow) return [];

    // ── Proses baris data (setelah header) ──
    for ($i = $headerIdx + 1; $i < count($allRows); $i++) {
        $cells = $allRows[$i];
        // Skip baris yang terlalu sedikit kolom atau semua kosong
        $nonEmpty = array_filter($cells, fn($v) => $v !== '');
        if (count($nonEmpty) < 2) continue;

        while (count($cells) < count($headerRow)) $cells[] = '';
        $row2 = array_combine(array_slice($headerRow, 0, count($cells)), $cells);
        $norm = normalizeKeys($row2);

        // ── Hitung total dari qty×harga jika kosong/0 ──
        $qty   = floatval(str_replace(',', '', $norm['qty']   ?? 0));
        $harga = floatval(str_replace(',', '', $norm['harga'] ?? 0));
        $total = floatval(str_replace(',', '', $norm['total'] ?? 0));
        if ($total <= 0 && $qty > 0 && $harga > 0) {
            $norm['total'] = (string)($qty * $harga);
        }

        $rows[] = $norm;
    }

    return $rows;
}

function colToNum($col) {
    $num = 0;
    foreach (str_split(strtoupper($col)) as $c) {
        $num = $num * 26 + (ord($c) - ord('A') + 1);
    }
    return $num - 1;
}

// ── Normalisasi nama kolom → standar ──────────────────────
function normalizeKeys($row) {
    $map = [
        'nama barang'     => 'nama_barang',
        'namabarang'      => 'nama_barang',
        'nama_barang'     => 'nama_barang',
        'name'            => 'nama_barang',
        'produk'          => 'nama_barang',
        'barang'          => 'nama_barang',
        'item'            => 'nama_barang',
        'nama produk'     => 'nama_barang',
        'qty'             => 'qty',
        'quantity'        => 'qty',
        'jumlah'          => 'qty',
        'jml'             => 'qty',
        'harga'           => 'harga',
        'price'           => 'harga',
        'harga satuan'    => 'harga',
        'harga/satuan'    => 'harga',
        'total'           => 'total',
        'total penjualan' => 'total',
        'total sales'     => 'total',
        'amount'          => 'total',
        'subtotal'        => 'total',
        'tanggal'         => 'tanggal',
        'date'            => 'tanggal',
        'tgl'             => 'tanggal',
    ];
    $result = [];
    foreach ($row as $k => $v) {
        $k_lower = strtolower(trim($k));
        $k2      = $map[$k_lower] ?? $k_lower;
        $result[$k2] = $v;
    }
    return $result;
}

// ── Konversi tanggal Excel → Y-m-d ────────────────────────
function formatTanggal($val) {
    // Excel serial number (misal: 45292)
    if (is_numeric($val) && $val > 1000) {
        $unix = ($val - 25569) * 86400;
        return date('Y-m-d', $unix);
    }
    // String tanggal biasa
    $d = date_create($val);
    return $d ? date_format($d, 'Y-m-d') : null;
}

// Sesi terakhir untuk ditampilkan di riwayat
$sesi_list = dbFetchAll($conn,
    "SELECT * FROM tb_sesi ORDER BY created_at DESC LIMIT 8"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Upload Data — Azhar Tani Mandiri</title>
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
      <div class="alert alert-<?= $type === 'success' ? 'success' : 'error' ?> mb-16">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <?php if ($type === 'success'): ?>
            <polyline points="20 6 9 17 4 12"/>
          <?php else: ?>
            <circle cx="12" cy="12" r="10"/>
            <line x1="12" y1="8" x2="12" y2="12"/>
            <line x1="12" y1="16" x2="12.01" y2="16"/>
          <?php endif; ?>
        </svg>
        <div class="alert-text">
          <?= htmlspecialchars($msg) ?>
          <?php if ($type === 'success' && $sesi_id): ?>
            <br><a href="proses.php?sesi_id=<?= $sesi_id ?>"
               style="color:var(--g2);font-weight:500;text-decoration:underline">
              → Lanjut ke proses clustering sekarang
            </a>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>

      <div class="grid-2-1" style="align-items:start">

        <!-- ── Form Upload ── -->
        <div class="card">
          <div class="card-head">
            <div>
              <div class="card-title">Upload file data penjualan</div>
              <div style="font-size:11px;color:var(--text3);margin-top:2px">
                Format .xlsx atau .csv — pastikan kolom sesuai template
              </div>
            </div>
          </div>
          <div class="card-body">
            <div class="alert alert-info mb-16">
              <svg viewBox="0 0 24 24" fill="none" stroke-width="2">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
              </svg>
              <div class="alert-text">
                File harus memiliki kolom:
                <strong>No, Tanggal, Nama Barang, Qty, Harga, Total</strong>.
                Nama kolom tidak case-sensitive. Baris kosong dan duplikat dihapus otomatis.
              </div>
            </div>

            <form method="POST" enctype="multipart/form-data" id="formUpload">
              <!-- Nama periode -->
              <div style="margin-bottom:16px">
                <label style="font-size:12px;font-weight:500;color:var(--text2);display:block;margin-bottom:6px">
                  Nama periode <span style="color:#ef4444">*</span>
                </label>
                <input type="text" name="nama_periode"
                       placeholder="Contoh: Januari–Desember 2024"
                       value="<?= htmlspecialchars($_POST['nama_periode'] ?? '') ?>"
                       style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:9px;font-size:13px;outline:none;color:var(--text1)"
                       required>
                <div style="font-size:10px;color:var(--text3);margin-top:4px">
                  Nama ini ditampilkan di riwayat dan laporan
                </div>
              </div>

              <!-- File picker -->
              <div style="margin-bottom:16px">
                <label style="font-size:12px;font-weight:500;color:var(--text2);display:block;margin-bottom:6px">
                  File Excel / CSV <span style="color:#ef4444">*</span>
                </label>
                <div class="upload-area" id="dropArea"
                     onclick="document.getElementById('file_excel').click()">
                  <div class="upload-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="2">
                      <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/>
                      <polyline points="17 8 12 3 7 8"/>
                      <line x1="12" y1="3" x2="12" y2="15"/>
                    </svg>
                  </div>
                  <div class="upload-label" id="uploadLabel">
                    Seret file ke sini atau klik untuk pilih
                  </div>
                  <div class="upload-sub">.xlsx atau .csv — maksimal 10 MB</div>
                  <input type="file" id="file_excel" name="file_excel"
                         accept=".xlsx,.csv" style="display:none" required
                         onchange="handleFile(this)">
                </div>
              </div>

              <!-- Progress bar -->
              <div id="progressWrap" style="display:none;margin-bottom:12px">
                <div class="progress-label">
                  <span>Mengupload &amp; memproses...</span>
                  <span id="progressPct">0%</span>
                </div>
                <div class="progress-track">
                  <div class="progress-fill" id="progressBar" style="width:0%"></div>
                </div>
              </div>

              <button type="submit" class="btn btn-primary btn-full" id="btnSubmit">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="2">
                  <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/>
                  <polyline points="17 8 12 3 7 8"/>
                  <line x1="12" y1="3" x2="12" y2="15"/>
                </svg>
                Upload &amp; Simpan Data
              </button>
            </form>
          </div>
        </div>

        <!-- ── Panduan + Riwayat ── -->
        <div style="display:flex;flex-direction:column;gap:14px">

          <!-- Format kolom -->
          <div class="card">
            <div class="card-head">
              <div class="card-title">Format kolom yang dibutuhkan</div>
            </div>
            <div class="card-body">
              <?php
              $cols = [
                ['No',          'Nomor urut baris',   '1, 2, 3...'],
                ['Tanggal',     'Tanggal transaksi',  '01/01/2024'],
                ['Nama Barang', 'Nama produk',         'Pupuk NPK'],
                ['Qty',         'Jumlah terjual',      '50'],
                ['Harga',       'Harga satuan',        '25000'],
                ['Total',       'Total penjualan',     '1250000'],
              ];
              foreach ($cols as $c): ?>
              <div style="display:flex;align-items:flex-start;gap:10px;
                          padding:7px 0;border-bottom:0.5px solid var(--border)">
                <span style="font-size:11px;font-weight:600;color:var(--g2);
                             min-width:80px;font-family:monospace"><?= $c[0] ?></span>
                <div>
                  <div style="font-size:11px;color:var(--text1)"><?= $c[1] ?></div>
                  <div style="font-size:10px;color:var(--text3)">Contoh: <?= $c[2] ?></div>
                </div>
              </div>
              <?php endforeach; ?>
              <div style="margin-top:10px;font-size:10px;color:var(--text3)">
                * Kolom No &amp; Tanggal boleh kosong.
                  Kolom wajib: Nama Barang, Qty, Total.
              </div>
            </div>
          </div>

          <!-- Riwayat upload -->
          <div class="card">
            <div class="card-head">
              <div class="card-title">Riwayat upload</div>
              <a href="riwayat.php" class="view-all">Semua</a>
            </div>
            <div class="card-body">
              <?php if ($sesi_list): ?>
                <?php foreach ($sesi_list as $s): ?>
                <div style="display:flex;align-items:center;gap:8px;
                            padding:7px 0;border-bottom:0.5px solid var(--border)">
                  <div style="flex:1">
                    <div style="font-size:12px;font-weight:500;color:var(--text1)">
                      <?= htmlspecialchars($s['nama_periode']) ?>
                    </div>
                    <div style="font-size:10px;color:var(--text3)">
                      <?= $s['jumlah_data_mentah'] ?> baris
                      · <?= date('d M Y', strtotime($s['created_at'])) ?>
                    </div>
                  </div>
                  <span class="badge
                    <?= $s['status']==='selesai'
                          ? 'badge-green'
                          : ($s['status']==='proses' ? 'badge-blue' : 'badge-red') ?>">
                    <?= ucfirst($s['status']) ?>
                  </span>
                  <?php if ($s['status'] !== 'selesai'): ?>
                  <a href="proses.php?sesi_id=<?= $s['id'] ?>"
                     class="btn btn-sm btn-secondary"
                     style="padding:4px 10px;font-size:10px">Proses</a>
                  <?php endif; ?>
                </div>
                <?php endforeach; ?>
              <?php else: ?>
                <div style="text-align:center;padding:20px 0;
                            color:var(--text3);font-size:12px">
                  Belum ada data diupload
                </div>
              <?php endif; ?>
            </div>
          </div>

        </div><!-- /kanan -->
      </div><!-- /grid -->

    </main>
    <footer class="app-footer">
      <div class="footer-left">
        <div class="online-dot"></div>
        Sistem aktif — <?= APP_NAME ?> &copy; <?= date('Y') ?>
      </div>
      <div class="footer-right">
        <div class="footer-stat">Versi: <span><?= APP_VERSION ?></span></div>
      </div>
    </footer>
  </div>
</div>

<script>
function handleFile(input) {
  const file = input.files[0];
  if (file) {
    document.getElementById('uploadLabel').textContent =
      '✓ ' + file.name + ' (' + (file.size / 1024).toFixed(0) + ' KB)';
    document.getElementById('dropArea').style.borderColor = '#2d6a4f';
    document.getElementById('dropArea').style.background  = '#f0fdf4';
  }
}

// Drag & drop
const da = document.getElementById('dropArea');
da.addEventListener('dragover',  e => { e.preventDefault(); da.classList.add('dragover'); });
da.addEventListener('dragleave', () => da.classList.remove('dragover'));
da.addEventListener('drop', e => {
  e.preventDefault(); da.classList.remove('dragover');
  const file = e.dataTransfer.files[0];
  if (file) {
    document.getElementById('file_excel').files = e.dataTransfer.files;
    handleFile(document.getElementById('file_excel'));
  }
});

// Progress animasi saat submit
document.getElementById('formUpload').addEventListener('submit', function () {
  document.getElementById('progressWrap').style.display = 'block';
  document.getElementById('btnSubmit').disabled    = true;
  document.getElementById('btnSubmit').textContent = 'Memproses...';
  let pct = 0;
  setInterval(() => {
    pct = Math.min(pct + Math.random() * 15, 90);
    document.getElementById('progressBar').style.width    = pct + '%';
    document.getElementById('progressPct').textContent    = Math.round(pct) + '%';
  }, 200);
});
</script>
</body>
</html>