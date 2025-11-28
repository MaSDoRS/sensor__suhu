<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Ambil 20 data terbaru untuk chart
$query = "SELECT suhu, kelembapan, waktu FROM data_sensor ORDER BY waktu DESC LIMIT 20";
$stmt = $db->prepare($query);
$stmt->execute();

$data = array();
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $data[] = $row;
}

// Balik urutan agar data terlama di depan
$data = array_reverse($data);

http_response_code(200);
echo json_encode($data);
?>