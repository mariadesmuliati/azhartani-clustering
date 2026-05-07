<?php
// includes/sidebar.php
$nav = [
    ['id'=>'dashboard', 'label'=>'Dashboard',          'href'=>'dashboard.php', 'icon'=>'grid',     'section'=>'Utama'],
    ['id'=>'upload',    'label'=>'Upload data',        'href'=>'upload.php',    'icon'=>'upload',   'section'=>null],
    ['id'=>'proses',    'label'=>'Proses clustering',  'href'=>'proses.php',    'icon'=>'cpu',      'section'=>null],
    ['id'=>'hasil',     'label'=>'Hasil & grafik',     'href'=>'hasil.php',     'icon'=>'activity', 'section'=>'Hasil'],
    ['id'=>'laporan',   'label'=>'Laporan',            'href'=>'laporan.php',   'icon'=>'file',     'section'=>null],
    ['id'=>'riwayat',   'label'=>'Riwayat sesi',       'href'=>'riwayat.php',   'icon'=>'clock',    'section'=>null],

];
$icons = [
    'grid'     => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
    'upload'   => '<path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>',
    'cpu'      => '<rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/><line x1="9" y1="1" x2="9" y2="4"/><line x1="15" y1="1" x2="15" y2="4"/><line x1="9" y1="20" x2="9" y2="23"/><line x1="15" y1="20" x2="15" y2="23"/><line x1="20" y1="9" x2="23" y2="9"/><line x1="20" y1="14" x2="23" y2="14"/><line x1="1" y1="9" x2="4" y2="9"/><line x1="1" y1="14" x2="4" y2="14"/>',
    'activity' => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
    'file'     => '<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
    'clock'    => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
    'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.07 4.93a10 10 0 010 14.14M4.93 4.93a10 10 0 000 14.14"/>',
];
$last_section = null;
?>
<aside class="sidebar">
  <!-- Brand / nama toko -->
  <div class="sidebar-brand">
    <div class="brand-logo">
      <svg viewBox="0 0 24 24">
        <path d="M17 8C8 10 5.9 16.17 3.82 19.82L5.71 21l1-2C8 15 10 11 17 8zm0 0l-1 8 2-1c1-4 2-7 1-8z"/>
        <path d="M10.5 9.5c0 2.5-2.5 4-2.5 4l1 .5c1.5-1 3-3 2.5-5l-1 .5z" opacity=".5"/>
      </svg>
    </div>
    <div class="brand-name">Azhar Tani Mandiri</div>
    <div class="brand-tagline">Sistem Clustering Produk</div>
  </div>

  <!-- Navigasi -->
  <nav class="sidebar-nav">
    <?php foreach ($nav as $item):
      if ($item['section'] && $item['section'] !== $last_section):
        $last_section = $item['section'];
    ?>
      <div class="nav-section"><?= $item['section'] ?></div>
    <?php endif; ?>
    <a href="<?= $item['href'] ?>" class="nav-item <?= ($active_page === $item['id']) ? 'active' : '' ?>">
  <div class="nav-icon-box">   <!-- tambahkan wrapper ini -->
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
      <?= $icons[$item['icon']] ?>
    </svg>
  </div>
  <?= $item['label'] ?>
</a>
    <?php endforeach; ?>
  </nav>

<!-- Footer sidebar: info admin + logout -->
  <div class="sidebar-footer">
    <div class="user-row">
      <div class="avatar"><?= strtoupper(substr($_SESSION['admin_nama'] ?? 'AD', 0, 2)) ?></div>
      <div style="flex:1">
        <div class="user-name"><?= htmlspecialchars($_SESSION['admin_nama'] ?? 'Admin') ?></div>
        <div class="user-role">Administrator</div>
      </div>
    </div>

    <a href="../logout.php" class="btn-logout">
      <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      Keluar dari sistem
    </a>
  </div>
</aside>