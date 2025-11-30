<?php
// Arquivo: api_data_historico.php
// Fornece o histórico de leituras (salvas a cada 20 minutos) para o dashboard.

header('Content-Type: application/json');
date_default_timezone_set('America/Sao_Paulo'); 

// --- CONFIGURAÇÃO DO BANCO DE DADOS ---
$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "arduino_db"; 
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "Connection Error"]);
    exit();
}

$local_id = $_GET['local_id'] ?? null;

if (!is_numeric($local_id)) {
    echo json_encode(["status" => "error", "message" => "Invalid Local ID"]);
    exit();
}

// Busca os 50 registros mais recentes (para evitar carregar demais)
$sql = "SELECT sr.temperatura, sr.umidade, sr.mq7, sr.dm118, sr.data_hora, l.nome_local 
        FROM sensor_readings sr
        JOIN locais l ON sr.local_id = l.id
        WHERE sr.local_id = ?
        ORDER BY sr.data_hora DESC
        LIMIT 50";

$stmt = $conn->prepare($sql);
if (!$stmt || !$stmt->bind_param("i", $local_id) || !$stmt->execute()) {
    $conn->close();
    echo json_encode(["status" => "error", "message" => "Database Query Error"]);
    exit();
}

$result = $stmt->get_result();
$readings = [];
while ($row = $result->fetch_assoc()) {
    $readings[] = $row;
}
$stmt->close();
$conn->close();

echo json_encode(["status" => "success", "readings" => $readings]);
?>