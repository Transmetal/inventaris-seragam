<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_seragam"; // Pastikan sama persis dengan nama database di phpMyAdmin XAMPP kamu

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi Gagal: " . mysqli_connect_error());
}
?>