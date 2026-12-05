<?php
/* ==================================================
MULAI SESSION
================================================== */
session_start();

/* ==================================================
HAPUS SEMUA DATA SESSION (LOGOUT)
================================================== */
// Hapus semua variabel session
$_SESSION = array();

// Hancurkan session di server
session_destroy();

/* ==================================================
REDIRECT KE HALAMAN UTAMA (LANDING PAGE)
================================================== */
// ../ artinya naik 1 folder dari admin/ ke folder utama
header("Location: ../index.php");
exit;
?>