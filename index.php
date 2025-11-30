<?php
// Arquivo: index.php
// Tela inicial para registrar um novo local de monitoramento.

date_default_timezone_set('America/Sao_Paulo'); 

// --- CONFIGURAÇÃO DO BANCO DE DADOS ---
$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "arduino_db"; 

// Tenta conectar
$conn = new mysqli($servername, $username, $password, $dbname);

$connection_error = $conn->connect_error ? "Erro de Conexão com o Banco de Dados. Por favor, verifique as credenciais." : null;


// --- LÓGICA DE ENCERRAR MONITORAMENTO ---
// Verifica se o usuário clicou em 'Encerrar' em gerenciar_locais.php
if (!$connection_error && isset($_GET['stop_id']) && is_numeric($_GET['stop_id'])) {
    $stop_id = (int)$_GET['stop_id'];
    
    // 1. Desativa o local que estava ativo (Método seguro)
    $stmt = $conn->prepare("UPDATE locais SET ativo = 0 WHERE id = ?");
    $stmt->bind_param("i", $stop_id);
    $stmt->execute();
    $stmt->close();
    
    // 2. Limpa a tabela de cache de leitura atual para garantir um novo início
    $conn->query("TRUNCATE TABLE current_reading");
    
    $conn->close();
    // 3. Redireciona para a página limpa (sem o stop_id), encerrando o loop e a sessão de monitoramento.
    header("Location: index.php");
    exit();
}
// -----------------------------------------------------------

// --- LÓGICA DE REDIRECIONAMENTO AUTOMÁTICO (OBRIGATÓRIO) ---
// Se um local estiver ativo, o usuário SEMPRE será enviado para o dashboard.
if (!$connection_error) {
    $local_ativo = $conn->query("SELECT id FROM locais WHERE ativo = 1 LIMIT 1")->fetch_assoc();
    
    // **** MODIFICAÇÃO (AQUI) ****
    // Se houver local ativo, REDIRECIONA. Sem exceções.
    if ($local_ativo) {
        $conn->close();
        // Redireciona para o monitoramento ativo
        header("Location: coleta_ao_vivo.php?local_id=" . $local_ativo['id']);
        exit();
    }
    
    // Se não houver local ativo, fecha a conexão e continua para o formulário
    $conn->close(); 
}
// Se não houver local ativo ou houver erro de conexão, continua para o formulário.
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Local de Monitoramento</title>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px;
            background-color: #f4f7f6;
            color: #333;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }
        .container {
            background-color: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 450px;
            text-align: center;
            position: relative; 
        }
        
        /* ESTILO PARA O BOTÃO NO CANTO SUPERIOR DIREITO */
        .top-controls {
            position: absolute;
            top: 15px; 
            right: 15px; 
        }
        .btn-gerenciar {
            text-decoration: none;
            padding: 8px 12px;
            background-color: #555; 
            color: white;
            border-radius: 5px;
            font-size: 0.9em;
            font-weight: 600;
            transition: background-color 0.2s;
        }
        .btn-gerenciar:hover {
            background-color: #333;
        }
        
        h1 {
            color: #1a56db;
            font-size: 1.8em;
            margin-bottom: 20px;
            border-bottom: 2px solid #1a56db;
            padding-bottom: 10px;
        }
        label {
            display: block;
            text-align: left;
            margin-bottom: 5px;
            font-weight: 600;
            color: #555;
        }
        input[type="text"] {
            width: 100%;
            padding: 12px;
            margin-bottom: 20px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
            transition: border-color 0.3s;
        }
        input[type="text"]:focus {
            border-color: #1a56db;
            outline: none;
        }
        .info-box {
            background-color: #e6f0ff;
            border: 1px solid #1a56db;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 0.95em;
            text-align: left;
        }
        .info-box strong {
            color: #1a56db;
        }
        .btn-submit {
            background-color: #28a745;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1.1em;
            font-weight: bold;
            transition: background-color 0.2s, transform 0.1s;
            width: 100%;
        }
        .btn-submit:hover {
            background-color: #218838;
            transform: translateY(-1px);
        }
        .error-message {
            color: #dc3545;
            font-weight: bold;
            margin-bottom: 15px;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            padding: 10px;
            border-radius: 5px;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="top-controls">
        <a href="gerenciar_locais.php" class="btn-gerenciar">
            Gerenciar Locais
        </a>
    </div>

    <h1>Iniciar Novo Monitoramento</h1>

    <?php 
    if ($connection_error) {
        // Exibe erro de conexão, se houver
        echo '<div class="error-message">' . htmlspecialchars($connection_error) . '</div>';
    } else if (isset($_GET['error']) && $_GET['error'] === 'local_nao_ativo') {
        // Exibe erro de ID de local inválido, se houver
        echo '<div class="error-message">Erro: O ID do local é inválido ou não está mais ativo. Por favor, inicie um novo monitoramento.</div>';
    }
    ?>

    <div class="form-container">
        <form action="registrar_local.php" method="POST">
            <label for="nome_local">Nome do Local (Ex: Sala 01, Armazém B)</label>
            <input type="text" id="nome_local" name="nome_local" required placeholder="Digite o nome do local...">

            <div class="info-box">
                <label>Data/Hora de Início da Coleta</label>
                <strong id="data_hora_display">Aguardando...</strong>
            </div>

            <input type="hidden" name="data_inicio" id="data_inicio_hidden">
            
            <button type="submit" class="btn-submit" style="margin-top: 20px;">
                Salvar Local e Iniciar Coleta
            </button>
        </form>
    </div>
</div>

<script>
    $(document).ready(function() {
        const dataHoraDisplay = $('#data_hora_display');
        const dataInicioHidden = $('#data_inicio_hidden');

        // Função para formatar a data/hora
        function updateDateTime() {
            const now = new Date();
            const year = now.getFullYear();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const day = String(now.getDate()).padStart(2, '0');
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            
            // Valor exibido
            const formattedDateTime = `${day}/${month}/${year} ${hours}:${minutes}:${seconds}`;
            // Valor no formato MySQL para o backend
            const hiddenValue = `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;

            dataHoraDisplay.text(formattedDateTime);
            dataInicioHidden.val(hiddenValue);
        }

        // Inicia o relógio e o loop de atualização
        updateDateTime();
        setInterval(updateDateTime, 1000); 
    });
</script>
</body>
</html>