<?php
include 'koneksi.php';

echo "<h3>Struktur Tabel BUKU:</h3>";
$r = mysqli_query($mysqli, "DESCRIBE buku");
if(!$r){ echo "Error: ".mysqli_error($mysqli); die; }
echo "<table border='1' cellpadding='8'><tr><th>Field</th><th>Type</th><th>Null</th></tr>";
while($row=mysqli_fetch_assoc($r)){
    echo "<tr><td><b>{$row['Field']}</b></td><td>{$row['Type']}</td><td>{$row['Null']}</td></tr>";
}
echo "</table>";

echo "<br><h3>Sample Data Buku (5 baris pertama):</h3>";
$r = mysqli_query($mysqli, "SELECT * FROM buku LIMIT 5");
if(!$r){ echo "Error: ".mysqli_error($mysqli); die; }
echo "<table border='1' cellpadding='8'>";
$first=true;
while($row=mysqli_fetch_assoc($r)){
    if($first){ echo "<tr>"; foreach(array_keys($row) as $k) echo "<th>$k</th>"; echo "</tr>"; $first=false; }
    echo "<tr>"; foreach($row as $v) echo "<td>$v</td>"; echo "</tr>";
}
echo "</table>";
?>