<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$query = "SELECT * FROM data_sensor ORDER BY waktu DESC LIMIT 50";
$stmt = $db->prepare($query);
$stmt->execute();

$num = $stmt->rowCount();

if($num > 0) {
    $data_arr = array();
    $data_arr["records"] = array();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        extract($row);
        $data_item = array(
            "id" => $id,
            "suhu" => $suhu,
            "kelembapan" => $kelembapan,
            "status_suhu" => $status_suhu,
            "waktu" => $waktu
        );
        array_push($data_arr["records"], $data_item);
    }

    http_response_code(200);
    echo json_encode($data_arr);
} else {
    http_response_code(404);
    echo json_encode(array("message" => "Data tidak ditemukan."));
}
?>