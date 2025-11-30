<?php
// Arquivo: recebe_dados.php
// Recebe dados do sensor, atualiza o cache (Ao Vivo) e, se as condições de 1 minuto
// e local ativo forem atendidas, salva no histórico. Retorna OK_CACHE ou OK_HISTORICO.

date_default_timezone_set('America/Sao_Paulo'); 

// --- CONFIGURAÇÃO DO BANCO DE DADOS ---
$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "arduino_db"; 
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("ERRO_CONEXAO");
}

// --- 0. Encontrar Local Ativo ---
// Busca o ID do local onde ativo = 1.
$sql_local = "SELECT id, nome_local FROM locais WHERE ativo = 1 LIMIT 1";
$local_info = $conn->query($sql_local)->fetch_assoc();
$local_id = $local_info ? (int)$local_info['id'] : null;

if (!$local_id) {
    // Se nenhum local estiver ativo, a leitura é ignorada
    die("ERRO_LOCAL_NAO_ATIVO"); 
}

// --- Recebe e Converte Dados ---
if (!isset($_GET['temperatura']) || !isset($_GET['umidade']) || !isset($_GET['mq7']) || !isset($_GET['dm118'])) {
    die("ERRO_DADOS_INCOMPLETOS");
}

$temperatura = (float)$_GET['temperatura'];
$umidade = (float)$_GET['umidade'];
$mq7 = (int)$_GET['mq7']; // Assumindo que MQ7 e DM118 são inteiros
$dm118 = (int)$_GET['dm118'];
$data_hora = date('Y-m-d H:i:s');
$current_time = time();


// --- 1. Atualizar o Cache (Dados Ao Vivo) ---
// O cache é essencial para o monitoramento em tempo real (api_data.php)

// 1.1 Tenta ATUALIZAR o registro existente para este local
$sql_update = "UPDATE current_reading 
                SET temperatura=?, umidade=?, mq7=?, dm118=?, data_hora=? 
                WHERE local_id = ?";
$stmt_update = $conn->prepare($sql_update);

$cache_updated = false;
if ($stmt_update) {
    $stmt_update->bind_param("ddiisi", $temperatura, $umidade, $mq7, $dm118, $data_hora, $local_id);
    if ($stmt_update->execute() && $stmt_update->affected_rows > 0) {
        $cache_updated = true;
    }
    $stmt_update->close();
}

// 1.2 Se a atualização falhou (o local_id não existe no cache), faz um INSERT
if (!$cache_updated) {
    $sql_insert = "INSERT INTO current_reading (local_id, temperatura, umidade, mq7, dm118, data_hora) 
                    VALUES (?, ?, ?, ?, ?, ?)";
    $stmt_insert = $conn->prepare($sql_insert);
    
    if ($stmt_insert) {
        $stmt_insert->bind_param("idddis", $local_id, $temperatura, $umidade, $mq7, $dm118, $data_hora);
        if (!$stmt_insert->execute()) {
            // Em caso de erro, retorna falha para o dispositivo/simulador
            die("ERRO_CACHE_INSERT");
        }
        $stmt_insert->close();
    } else {
        die("ERRO_PREPARE_INSERT");
    }
    $response = "OK_CACHE_INSERT";
} else {
    $response = "OK_CACHE_UPDATE";
}


// --- 2. Salvar no Histórico (A cada 1 minuto) ---

$should_insert = true;

// 2.1 Busca o timestamp da última inserção para este local
$sql_last = "SELECT data_hora FROM sensor_readings 
              WHERE local_id = ? 
              ORDER BY id DESC 
              LIMIT 1";
$stmt_last = $conn->prepare($sql_last);

if ($stmt_last && $stmt_last->bind_param("i", $local_id) && $stmt_last->execute()) {
    $last_insert = $stmt_last->get_result()->fetch_assoc();
    $stmt_last->close();
    
    if ($last_insert) {
        $last_time = strtotime($last_insert['data_hora']);
        
        // MODIFICADO PARA 1 MINUTO (60 segundos)
        $intervalo_segundos = 300; 
        
        if (($current_time - $last_time) < $intervalo_segundos) { 
            $should_insert = false;
        }
    }
} 

// 2.2 Salva no histórico se as condições forem atendidas
if ($should_insert) {
    $sql_hist = "INSERT INTO sensor_readings (local_id, temperatura, umidade, mq7, dm118, data_hora) 
                    VALUES (?, ?, ?, ?, ?, ?)";
    $stmt_hist = $conn->prepare($sql_hist);
    
    if ($stmt_hist) {
        $stmt_hist->bind_param("idddis", $local_id, $temperatura, $umidade, $mq7, $dm118, $data_hora);
        if ($stmt_hist->execute()) {
            $response = "OK_HISTORICO";
        } else {
            // Se falhar a inserção no histórico, ainda retorna o sucesso do cache
            error_log("Falha ao inserir no histórico para local_id: " . $local_id);
            $response = $response . "_HIST_FAIL";
        }
        $stmt_hist->close();
    }
}

// --- Retorno Final ---
$conn->close();
echo $response;
?>