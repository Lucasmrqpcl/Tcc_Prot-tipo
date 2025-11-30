<?php
// Arquivo: registrar_local.php
// Salva um novo local, desativa os antigos e redireciona para a tela de gerenciamento.

date_default_timezone_set('America/Sao_Paulo'); 

// --- CONFIGURAÇÃO DO BANCO DE DADOS ---
$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "arduino_db"; 
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    // Redireciona com mensagem de erro
    header("Location: gerenciar_locais.php?message=" . urlencode("erro=Erro de Conexão com o Banco de Dados."));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nome_local'], $_POST['data_inicio'])) {
    $nome = $conn->real_escape_string($_POST['nome_local']);
    $data_inicio = $conn->real_escape_string($_POST['data_inicio']);

    // 1. Desativa qualquer local que estava ativo
    $conn->query("UPDATE locais SET ativo = 0");

    // 2. Insere e ATIVA o novo local (ativo = 1)
    $stmt = $conn->prepare("INSERT INTO locais (nome_local, data_inicio, ativo) VALUES (?, ?, 1)");
    $stmt->bind_param("ss", $nome, $data_inicio);
    
    if ($stmt->execute()) {
        $novo_local_id = $conn->insert_id;
        $conn->close();
        
        // Redireciona para a tela de gerenciamento com mensagem de sucesso
        $msg = "sucesso=Local '{$nome}' registrado e ATIVADO com sucesso. ID #{$novo_local_id}.";
        header("Location: gerenciar_locais.php?message=" . urlencode($msg));
        exit();
        
    } else {
        $conn->close();
        // Redireciona com mensagem de erro na inserção
        header("Location: gerenciar_locais.php?message=" . urlencode("erro=Falha ao registrar local no banco de dados."));
        exit();
    }
} else {
    // Se a requisição não for POST ou estiver incompleta
    header("Location: index.php");
    exit();
}
?>