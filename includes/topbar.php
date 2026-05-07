<?php
// includes/topbar.php
?>
<header class="topbar">
  <!-- Hamburger (mobile only) -->
  <button class="hamburger" onclick="toggleSidebar()" aria-label="Menu">
    <span></span>
    <span></span>
    <span></span>
  </button>

  <div>
    <div class="page-title"><?= $page_title ?? 'Dashboard' ?></div>
    <div class="page-breadcrumb">
      <span style="color:var(--g2);font-weight:500">Azhar Tani Mandiri</span>
      <span style="margin:0 4px;color:var(--text3)">/</span>
      <?= $page_title ?? 'Dashboard' ?>
    </div>
  </div>

  <div class="topbar-right">
    <span class="pwa-chip" title="Progressive Web App">PWA</span>
    <div class="icon-btn" title="Notifikasi">
      <svg viewBox="0 0 24 24">
        <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/>
        <path d="M13.73 21a2 2 0 01-3.46 0"/>
      </svg>
    </div>
    <div style="font-size:11px;color:var(--text3);padding:0 6px;border-left:0.5px solid var(--border);margin-left:4px;line-height:1.3;text-align:right">
      <div style="font-weight:500;color:var(--text2)"><?= htmlspecialchars($_SESSION['admin_nama'] ?? 'Admin') ?></div>
      <div><?= date('d M Y') ?></div>
    </div>
  </div>
</header>

<!-- Overlay gelap saat sidebar terbuka di mobile -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<script>
function toggleSidebar() {
  document.querySelector('.sidebar').classList.toggle('open');
  document.getElementById('sidebarOverlay').classList.toggle('show');
}
</script>