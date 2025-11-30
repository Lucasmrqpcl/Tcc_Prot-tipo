<?php
// Arquivo: ativar_local.php
// Responsável por ATIVAR um local de monitoramento, desativando o local ativo anterior.

date_default_timezone_set('America/Sao_Paulo');

// --- CONFIGURAÇÃO DO BANCO DE DADOS ---
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "arduino_db";
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    // Retorna para a página de gerenciamento com erro
    header("Location: gerenciar_locais.php?error=erro_conexao");
    exit();
}

// Verifica se o ID do local foi enviado via GET e se é numérico
if (isset($_GET['local_id']) && is_numeric($_GET['local_id'])) {
    $local_id = (int)$_GET['local_id'];
    
    // Inicia uma transação para garantir a atomicidade (ou ambos ocorrem, ou nenhum)
    $conn->begin_transaction();
    $success = true;

    try {
        // 1. Desativa qualquer local que estava ativo
        // Usamos prepare e execute mesmo para queries sem parâmetros para melhor segurança
        if (!$conn->query("UPDATE locais SET ativo = 0")) {
            throw new Exception("Erro ao desativar locais antigos.");
        }

        // 2. Ativa o novo local
        // Usa PreparedStatement para evitar SQL Injection
        $stmt_activate = $conn->prepare("UPDATE locais SET ativo = 1 WHERE id = ?");
        if ($stmt_activate) {
            $stmt_activate->bind_param("i", $local_id);
            if (!$stmt_activate->execute()) {
                throw new Exception("Erro ao ativar o local selecionado.");
            }
            $stmt_activate->close();
        } else {
            throw new Exception("Erro de preparação da query de ativação.");
        }

        $conn->commit();
        $conn->close();
        
        // Redireciona de volta para a página de gerenciamento com sucesso
        header("Location: gerenciar_locais.php?status=local_ativado&id={$local_id}");
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        $conn->close();
        // Redireciona com mensagem de erro
        header("Location: gerenciar_locais.php?error=erro_ativacao&msg=" . urlencode($e->getMessage())); 
        exit();
    }

} else {
    // Redireciona se não for um acesso válido
    $conn->close();
    header("Location: gerenciar_locais.php?error=acesso_negado");
    exit();
}
?>
```eof

Com este arquivo no seu projeto e o `gerenciar_locais.php` (fornecido na resposta anterior) configurado para chamar o `confirmActivation()`, a funcionalidade de ativação ao clique deve estar completa.