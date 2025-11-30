<?php
// Define que o retorno será JSON (muito importante para o JavaScript)
header('Content-Type: application/json');

// Define o fuso horário para garantir que a data_hora esteja correta
date_default_timezone_set('America/Sao_Paulo'); 

// --- CONFIGURAÇÃO DO BANCO DE DADOS ---
$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "arduino_db"; 

// Tenta conectar
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    // Se a conexão falhar, retorna um JSON de erro
    echo json_encode(['status' => 'ERROR', 'message' => 'Falha na Conexão com o Banco de Dados.']);
    exit();
}

// 1. Busca o ID e nome do local ATIVO (onde ativo = 1)
$local_info = $conn->query("SELECT id, nome_local FROM locais WHERE ativo = 1 LIMIT 1")->fetch_assoc();
$local_id = $local_info ? (int)$local_info['id'] : null;
$local_nome = $local_info ? $local_info['nome_local'] : 'N/A';

if (!$local_id) {
    echo json_encode(['status' => 'ERROR', 'message' => 'Nenhum local ativo encontrado para monitoramento.']);
    $conn->close();
    exit();
}


// 2. CORREÇÃO CRÍTICA: Busca o dado de CACHE (Ao Vivo) da tabela 'current_reading'
// ESTA TABELA É ATUALIZADA PELO PYTHON A CADA SEGUNDO.
$sql = "SELECT temperatura, umidade, mq7, dm118, data_hora 
        FROM current_reading 
        WHERE local_id = ? 
        LIMIT 1"; 
        
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $local_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    $data = $result->fetch_assoc();
    
    // Retorna os dados no formato JSON com status OK
    echo json_encode([
        'status' => 'OK',
        'local_nome' => $local_nome,
        'temperatura' => (float)$data['temperatura'], // Garante que é float para o JavaScript
        'umidade' => (float)$data['umidade'],
        'mq7' => (int)$data['mq7'], // Garante que é int
        'dm118' => (int)$data['dm118'], // Garante que é int
        'data_hora' => $data['data_hora']
    ]);
    
} else {
    // Retorna JSON indicando que não há dados no cache
    echo json_encode([
        'status' => 'WARNING', 
        'message' => 'Sem leituras recentes no cache para o local ativo.',
        'local_nome' => $local_nome,
        'temperatura' => 0,
        'umidade' => 0,
        'mq7' => 0,
        'dm118' => 0,
        'data_hora' => date('Y-m-d H:i:s')
    ]);
}

$conn->close();
?>