<?php
// Arquivo: gerenciar_locais.php
// Página para visualizar todos os locais registrados (ativos e inativos) e permitir a exclusão e ativação.

date_default_timezone_set('America/Sao_Paulo'); 

// --- CONFIGURAÇÃO DO BANCO DE DADOS ---\
$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "arduino_db"; 
$conn = new mysqli($servername, $username, $password, $dbname);

$error_message = null;
$locais = [];

if ($conn->connect_error) {
    $error_message = "Erro de Conexão com o Banco de Dados.";
} else {
    // Busca todos os locais, ordenados por status ativo (ativos primeiro) e data de início
    $sql = "SELECT id, nome_local, data_inicio, ativo FROM locais ORDER BY ativo DESC, data_inicio DESC";
    $result = $conn->query($sql);

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $locais[] = $row;
        }
        $result->free();
    } else {
        $error_message = "Erro ao buscar locais: " . $conn->error;
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Locais de Monitoramento</title>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px;
            background-color: #f4f7f6;
            color: #333;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background-color: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        h1 {
            color: #1a56db;
            border-bottom: 2px solid #1a56db;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .btn-voltar {
            text-decoration: none;
            padding: 8px 15px;
            background-color: #555;
            color: white;
            border-radius: 5px;
            font-size: 0.9em;
            font-weight: 600;
            transition: background-color 0.2s;
            margin-bottom: 20px;
            display: inline-block;
        }
        .btn-voltar:hover {
            background-color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        th {
            background-color: #f0f4f8;
            color: #1a56db;
            font-weight: 600;
            position: sticky;
            top: 0;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        tr:hover {
            background-color: #e9ecef;
        }
        /* Estilos para Status - Célula que contém o status */
        .status-cell {
            cursor: pointer;
        }
        /* Status ATIVO */
        .status-ativo {
            color: white;
            background-color: #28a745; /* Verde */
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8em;
            font-weight: bold;
            display: inline-block;
        }
        /* Status INATIVO (Clicável) */
        .status-inativo-label {
            color: white;
            background-color: #6c757d; /* Cinza */
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8em;
            font-weight: bold;
            display: inline-block;
            transition: background-color 0.2s;
        }
        /* Efeito de hover para o status inativo */
        .status-cell:hover .status-inativo-label {
            background-color: #5a6268; /* Cinza um pouco mais escuro */
            text-decoration: underline;
        }
        
        /* Estilo para o Botão de Deletar */
        .btn-delete-tabela {
            background-color: #dc3545;
            color: white;
            padding: 6px 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9em;
            transition: background-color 0.2s;
        }
        .btn-delete-tabela:hover {
            background-color: #c82333;
        }
        
        /* NOVO ESTILO: Botão de Dashboard */
        .btn-dashboard-tabela {
            background-color: #1a56db; /* Azul primário */
            color: white;
            padding: 6px 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9em;
            transition: background-color 0.2s;
            text-decoration: none; /* Como será um link */
            margin-right: 8px; /* Espaço entre o dashboard e o delete */
            display: inline-block;
        }
        .btn-dashboard-tabela:hover {
            background-color: #1546b3;
        }

        /* NOVO ESTILO: Botão de Desativar (Encerrar) */
        .btn-desativar-tabela {
            background-color: #ffc107; /* Amarelo/Laranja */
            color: #212529;
            padding: 6px 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9em;
            transition: background-color 0.2s;
            text-decoration: none; 
            margin-right: 8px; 
            display: inline-block;
            font-weight: 500;
        }
        .btn-desativar-tabela:hover {
            background-color: #e0a800;
        }

        /* Estilos para Mensagens de Feedback */
        .error-message {
            color: #dc3545;
            font-weight: bold;
            margin-bottom: 15px;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            padding: 10px;
            border-radius: 5px;
        }
        .success-message {
            color: #28a745; 
            font-weight: bold; 
            margin-bottom: 15px; 
            background-color: #d4edda; 
            border: 1px solid #c3e6cd; 
            padding: 10px; 
            border-radius: 5px;
        }
    </style>
</head>
<body>

<div class="container">
    
    <a href="index.php" class="btn-voltar" title="Volta para a tela inicial (só exibe o formulário se nenhum local estiver ativo)">
        ⬅️ Tela Inicial
    </a>
    <h1>Gerenciamento de Locais</h1>

    <?php if ($error_message): ?>
        <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>
    
    <?php if (isset($_GET['status']) && $_GET['status'] === 'local_deletado'): ?>
        <div class="success-message">
            ✅ Local e todo o seu histórico foram deletados com sucesso.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['status']) && $_GET['status'] === 'local_ativado'): ?>
        <div class="success-message">
            🌟 Local (ID: <?php echo htmlspecialchars($_GET['id'] ?? 'N/A'); ?>) ativado com sucesso. Agora ele está recebendo dados.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <?php 
            $error_text = "";
            if ($_GET['error'] === 'erro_ativacao') {
                $error_text = "❌ Erro ao tentar ativar o local. Tente novamente.";
            } elseif ($_GET['error'] === 'erro_deletar') {
                $error_text = "❌ Erro Crítico ao Deletar o Local. Detalhes: " . htmlspecialchars($_GET['msg'] ?? 'Erro de banco de dados.');
            } elseif ($_GET['error'] === 'acesso_negado') {
                $error_text = "Acesso negado ou ID inválido.";
            } else {
                $error_text = "Ocorreu um erro desconhecido.";
            }
        ?>
        <div class="error-message">
            <?php echo $error_text; ?>
        </div>
    <?php endif; ?>

    
    <?php if (empty($locais) && !$error_message): ?>
        <p>Nenhum local de monitoramento encontrado. Por favor, registre um novo na página inicial.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Nome do Local</th>
                    <th>Início da Coleta</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($locais as $local): ?>
                    <tr id="local-row-<?php echo $local['id']; ?>">
                        <td><?php echo htmlspecialchars($local['nome_local']); ?></td>
                        <td><?php echo date('d/m/Y H:i:s', strtotime($local['data_inicio'])); ?></td>
                        <td class="status-cell">
                            <?php if ($local['ativo'] == 1): ?>
                                <span class="status-ativo">ATIVO</span>
                            <?php else: ?>
                                <a href="javascript:void(0);" 
                                    onclick="confirmActivation(<?php echo $local['id']; ?>, '<?php echo htmlspecialchars($local['nome_local'], ENT_QUOTES); ?>')"
                                    title="Clique para definir este local como ATIVO">
                                    <span class="status-inativo-label">INATIVO (CLIQUE P/ ATIVAR)</span>
                                </a>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($local['ativo'] == 1): ?>
                                <a href="coleta_ao_vivo.php?local_id=<?php echo $local['id']; ?>" class="btn-dashboard-tabela" title="Acessar o Dashboard de Monitoramento em Tempo Real">
                                    📊 Dashboard
                                </a>
                                
                                <a href="index.php?stop_id=<?php echo $local['id']; ?>" 
                                   class="btn-desativar-tabela" 
                                   title="Encerrar este monitoramento"
                                   onclick="return confirm('Deseja realmente ENCERRAR (desativar) o monitoramento do local \'<?php echo htmlspecialchars($local['nome_local'], ENT_QUOTES); ?>\'? Isso irá parar a coleta de dados.')">
                                    ⛔ Encerrar
                                </a>
                                
                            <?php endif; ?>
                            <form action="deletar_local.php" method="POST" style="margin: 0; display: inline;">
                                <input type="hidden" name="local_id" value="<?php echo $local['id']; ?>">
                                <input type="hidden" name="local_nome" value="<?php echo htmlspecialchars($local['nome_local']); ?>">
                                <input type="hidden" name="source" value="gerenciar_locais">
                                <button type="button" class="btn-delete-tabela" onclick="confirmDelete(this)">
                                    🗑️ Deletar
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php endif; ?>
</div>

<script>
    /**
     * Função para mostrar uma confirmação antes de deletar o local.
     * @param {HTMLElement} button - O botão que foi clicado.
     */
    function confirmDelete(button) {
        const form = $(button).closest('form');
        const localId = form.find('input[name="local_id"]').val();
        const localNome = form.find('input[name="local_nome"]').val();
        
        // Verifica se o local está ativo olhando a classe CSS na linha (tr)
        const isActivo = $(`#local-row-${localId} .status-ativo`).length > 0;
        
        let message = `ATENÇÃO! Você tem certeza que deseja DELETAR o local "${localNome}" (ID: ${localId}) e TODO o seu histórico de dados? Esta ação é irreversível.`;
        
        if (isActivo) {
             message = `ESTE LOCAL ESTÁ ATIVO! Ao deletá-lo, o monitoramento será interrompido.\n\n` + message;
        }
        
        if (confirm(message)) {
            form.submit();
        }
    }

    /**
     * NOVA FUNÇÃO: Mostra uma confirmação antes de ativar um novo local.
     * @param {number} localId - O ID do local a ser ativado.
     * @param {string} localNome - O nome do local a ser ativado.
     */
    function confirmActivation(localId, localNome) {
        const message = `Deseja realmente ATIVAR o local "${localNome}" (ID: ${localId})?\n\nIsso fará com que o local atualmente ativo seja DESATIVADO.`;
        
        if (confirm(message)) {
            // Se confirmado, redireciona para o script de ativação
            window.location.href = `ativar_local.php?local_id=${localId}`;
        }
    }
</script>

</body>
</html>