<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "perpustakaan";

$mysqli = mysqli_connect($host, $user, $pass, $db);

if (!$mysqli) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>