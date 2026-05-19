<?php
session_start();
include 'koneksi.php';

$username = $_POST['email'];
$password = $_POST['password'];

$query = mysqli_query($mysqli, "SELECT * FROM user 
                                 WHERE email='$username' 
                                 AND password='$password'");

$cek = mysqli_num_rows($query);

if($cek > 0){

    $data = mysqli_fetch_assoc($query);

    $_SESSION['email'] = $data['email'];
    $_SESSION['level'] = $data['level'];

    if($data['level'] == "admin"){
        header("location:halaman_admin.php");
    }else{
        header("location:halaman_anggota.php");
    }

}else{
    header("location:index.php?pesan=gagal");
}
?>