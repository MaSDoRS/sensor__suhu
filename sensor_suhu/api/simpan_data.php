<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$data = json_decode(file_get_contents("php://input"));

if(
    !empty($data->suhu) &&
    !empty($data->kelembapan) &&
    !empty($data->status_suhu)
) {
    $query = "INSERT INTO data_sensor SET suhu=:suhu, kelembapan=:kelembapan, status_suhu=:status_suhu";
    $stmt = $db->prepare($query);

    $stmt->bindParam(":suhu", $data->suhu);
    $stmt->bindParam(":kelembapan", $data->kelembapan);
    $stmt->bindParam(":status_suhu", $data->status_suhu);

    if($stmt->execute()) {
        http_response_code(201);
        echo json_encode(array("message" => "Data berhasil disimpan."));
    } else {
        http_response_code(503);
        echo json_encode(array("message" => "Tidak dapat menyimpan data."));
    }
} else {
    http_response_code(400);
    echo json_encode(array("message" => "Data tidak lengkap."));
}
?>