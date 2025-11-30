<?php
// Arquivo: processar_local.php
// Recebe requisições POST para ativar ou deletar um local de monitoramento.

header('Content-Type: application/json');
date_default_timezone_set('America/Sao_Paulo'); 

// --- CONFIGURAÇÃO DO BANCO DE DADOS ---
$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "arduino_db"; 
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'Erro de Conexão com o Banco de Dados.']);
    exit();
}

$local_id = $_POST['id'] ?? null;
$action = $_POST['action'] ?? null;

if (!is_numeric($local_id) || !in_array($action, ['activate', 'delete'])) {
    echo json_encode(['status' => 'error', 'message' => 'Requisição inválida.']);
    $conn->close();
    exit();
}

if ($action === 'activate') {
    // 1. Desativa todos os locais
    $conn->query("UPDATE locais SET ativo = 0");
    
    // 2. Ativa o local selecionado
    $stmt = $conn->prepare("UPDATE locais SET ativo = 1 WHERE id = ?");
    $stmt->bind_param("i", $local_id);
    
    if ($stmt->execute()) {
        $response = ['status' => 'success', 'message' => 'Local ativado com sucesso.'];
    } else {
        $response = ['status' => 'error', 'message' => 'Falha ao ativar o local.'];
    }
    $stmt->close();
    
} elseif ($action === 'delete') {
    // VERIFICAÇÕES DE INTEGRIDADE:

    // 1. Verifica se é o local ATIVO (Não pode deletar o ativo)
    $stmt_check = $conn->prepare("SELECT ativo FROM locais WHERE id = ?");
    $stmt_check->bind_param("i", $local_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result()->fetch_assoc();
    $stmt_check->close();

    if ($result_check && $result_check['ativo'] == 1) {
         $response = ['status' => 'error', 'message' => 'Não é possível deletar o local que está ativo no momento. Desative-o primeiro.'];
    } else {
        // 2. Deleta o local (a FK 'on delete cascade' se tivesse, deletaria o histórico. 
        // Como não tem, o histórico (sensor_readings) e o cache (current_reading) mantém a referência ao local_id deletado).
        
        $stmt_delete = $conn->prepare("DELETE FROM locais WHERE id = ?");
        $stmt_delete->bind_param("i", $local_id);

        if ($stmt_delete->execute()) {
            $response = ['status' => 'success', 'message' => 'Local deletado com sucesso.'];
        } else {
            $response = ['status' => 'error', 'message' => 'Falha ao deletar o local.'];
        }
        $stmt_delete->close();
    }
}

$conn->close();
echo json_encode($response);
?>