<?php
// Arquivo: toggle_local.php

// Define o fuso horário
date_default_timezone_set('America/Sao_Paulo'); 

// --- CONFIGURAÇÃO DO BANCO DE DADOS ---
$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "arduino_db"; 

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    // Em um ambiente de produção real, você usaria um log em vez de um die
    die("Conexão falhou: " . $conn->connect_error);
}

// Lógica de Registro de Novo Local (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nome_local'])) {
    $nome = $conn->real_escape_string($_POST['nome_local']);
    $desc = $conn->real_escape_string($_POST['descricao'] ?? '');

    // 1. Desativa qualquer local que esteja ativo no momento
    $conn->query("UPDATE locais SET ativo = 0");

    // 2. Insere e ativa o novo local
    $stmt = $conn->prepare("INSERT INTO locais (nome_local, descricao, ativo) VALUES (?, ?, 1)");
    $stmt->bind_param("ss", $nome, $desc);
    
    if ($stmt->execute()) {
        // Redireciona de volta com uma mensagem de sucesso
        header("Location: index.php");
    } else {
        // Em caso de erro
        header("Location: index.php?error=registro_falhou");
    }
    exit();
} 

// Lógica de Desativação (FINALIZAR VIAGEM) (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'desativar') {
    // Simplesmente desativa todos os locais
    $conn->query("UPDATE locais SET ativo = 0");
    
    // Redireciona de volta
    header("Location: index.php");
    exit();
}

$conn->close();

// Caso chegue aqui sem POST ou GET válidos
header("Location: index.php");
?>