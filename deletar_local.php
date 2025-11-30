<?php
// Arquivo: deletar_local.php
// Responsável por DELETAR um local de monitoramento e seus dados históricos.

date_default_timezone_set('America/Sao_Paulo');

// --- CONFIGURAÇÃO DO BANCO DE DADOS ---
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "arduino_db";
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Erro de Conexão com o Banco de Dados.");
}

// Verifica se o ID do local foi enviado via POST e se é numérico
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['local_id']) && is_numeric($_POST['local_id'])) {
    $local_id = (int)$_POST['local_id'];
    
    // Inicia uma transação para garantir que ambas as exclusões ocorram ou nenhuma ocorra.
    $conn->begin_transaction();
    $success = true;

    // 1. Deleta os dados históricos associados (sensor_readings)
    // Isso garante que o banco de dados fique limpo e sem referências órfãs.
    $stmt_readings = $conn->prepare("DELETE FROM sensor_readings WHERE local_id = ?");
    if ($stmt_readings) {
        $stmt_readings->bind_param("i", $local_id);
        if (!$stmt_readings->execute()) {
            $success = false;
        }
        $stmt_readings->close();
    } else {
        $success = false;
    }

    // 2. Deleta o local em si (locais)
    if ($success) {
        $stmt_local = $conn->prepare("DELETE FROM locais WHERE id = ?");
        if ($stmt_local) {
            $stmt_local->bind_param("i", $local_id);
            if (!$stmt_local->execute()) {
                $success = false;
            }
            $stmt_local->close();
        } else {
            $success = false;
        }
    }

    if ($success) {
        $conn->commit();
        // Redireciona para a tela inicial após a exclusão bem-sucedida
        header("Location: index.php?status=local_deletado");
        exit();
    } else {
        $conn->rollback();
        // Em caso de erro, redireciona de volta com uma mensagem de erro
        $conn->close();
        // Note: Se der erro, ele tenta manter o local_id na URL para referência, 
        // mas a página de coleta pode falhar se o local já tiver sido excluído parcialmente.
        header("Location: coleta_ao_vivo.php?local_id={$local_id}&error=erro_deletar"); 
        exit();
    }

} else {
    // Redireciona se não for um POST válido ou não tiver ID
    $conn->close();
    header("Location: index.php?error=acesso_negado");
    exit();
}
?>