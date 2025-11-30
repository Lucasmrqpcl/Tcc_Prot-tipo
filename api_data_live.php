<?php
// Arquivo: api_data.php (Versão Corrigida)
// Fornece o dado mais recente do cache 'current_reading' para o dashboard.

header('Content-Type: application/json');
date_default_timezone_set('America/Sao_Paulo'); 

// --- CONFIGURAÇÃO DO BANCO DE DADOS ---
$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "arduino_db"; 
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    // Retorna JSON de erro simples em caso de falha na conexão
    echo json_encode(['status' => 'ERROR', 'message' => 'Falha na Conexão com o Banco de Dados.']);
    exit();
}

// *** QUERY CORRIGIDA: BUSCA DADOS DE CACHE + NOME DO LOCAL (JOIN) ***
$sql = "SELECT t1.temperatura, t1.umidade, t1.mq7, t1.dm118, t1.data_hora, t2.nome AS local_nome
        FROM current_reading t1
        JOIN locais t2 ON t1.local_id = t2.id
        WHERE t2.ativo = 1
        LIMIT 1";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $data = $result->fetch_assoc();
    
    // Retorna os dados PLAINOS (FLAT) no JSON
    echo json_encode([
        'status' => 'OK',
        'temperatura' => $data['temperatura'],
        'umidade' => $data['umidade'],
        'mq7' => $data['mq7'],
        'dm118' => $data['dm118'],
        'data_hora' => $data['data_hora'],
        'local_nome' => $data['local_nome'] // Adicionado o campo local_nome
    ]);
} else {
    // Retorna JSON indicando que não há dados de cache, mas mantém o formato
    echo json_encode([
        'status' => 'ERROR', 
        'message' => 'Nenhum dado de leitura ao vivo encontrado.',
        'temperatura' => '0.00', // Valores default para evitar erros no JS
        'umidade' => '0.00',
        'mq7' => '0',
        'dm118' => '0',
        'data_hora' => date('Y-m-d H:i:s'),
        'local_nome' => 'Local Indefinido'
    ]);
}

$conn->close();
?>