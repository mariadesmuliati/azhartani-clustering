<?php
// includes/auth.php — Cek login, include di semua halaman
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../index.php');
    exit;
}
require_once '../config/db.php';
