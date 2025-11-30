<?php
// Arquivo: coleta_ao_vivo.php
// Página principal que mostra os dados "Ao Vivo" (1s) e o "Histórico" (20m).

date_default_timezone_set('America/Sao_Paulo'); 

// --- CONFIGURAÇÃO DO BANCO DE DADOS ---
$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "arduino_db"; 
$conn = new mysqli($servername, $username, $password, $dbname);

$local_id = $_GET['local_id'] ?? null;
$local_info = null;

if ($conn->connect_error) {
    // Melhorando a mensagem de erro para o desenvolvedor
    die("Erro de Conexão com o Banco de Dados: " . $conn->connect_error);
}

// Lógica para obter as informações do local monitorado
if ($local_id && is_numeric($local_id)) {
    $stmt = $conn->prepare("SELECT nome_local, data_inicio FROM locais WHERE id = ? AND ativo = 1 LIMIT 1");
    $stmt->bind_param("i", $local_id);
    $stmt->execute();
    $local_info = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$local_info) {
        $conn->close();
        // Redireciona se o local não for encontrado ou não estiver ativo
        header("Location: index.php?error=local_nao_ativo");
        exit();
    }
} else {
    $conn->close();
    // Redireciona se o local_id não for fornecido ou for inválido
    header("Location: index.php");
    exit();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coleta ao Vivo - Dashboard</title>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f0f2f5;
            color: #333;
            margin: 0;
            padding: 20px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }
        h1 {
            color: #1a56db;
            margin-top: 0;
            font-size: 1.8em;
        }
        .local-info {
            font-size: 1.1em;
            color: #555;
        }
        .local-info strong {
            color: #000;
        }
        /* Cor alterada para CINZA (Ação Secundária) */
        .btn-voltar {
            text-decoration: none;
            padding: 10px 15px;
            background-color: #6c757d; /* Cor Cinza (secundária/voltar) */
            color: white;
            border-radius: 5px;
            font-weight: bold;
            transition: background-color 0.2s, transform 0.1s;
            white-space: nowrap;
            margin-left: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .btn-voltar:hover {
            background-color: #5a6268; /* Cinza mais escuro no hover */
            transform: translateY(-1px);
        }
        
        /* --- Cards de Dados Ao Vivo (1 segundo) --- */
        .live-data-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 30px;
        }
        .data-card {
            flex: 1 1 200px; 
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            padding: 20px;
            border-left: 5px solid #1a56db;
            transition: transform 0.3s;
        }
        .data-card.critical-alert {
            border-left: 5px solid #dc3545;
            animation: pulse 1s infinite alternate;
        }
        @keyframes pulse {
            from { box-shadow: 0 0 10px rgba(220, 53, 69, 0.5); }
            to { box-shadow: 0 0 15px rgba(220, 53, 69, 0.8); }
        }
        .card-header {
            font-weight: bold;
            color: #555;
            margin-bottom: 10px;
        }
        .card-value {
            font-size: 2.5em;
            font-weight: 700;
            color: #1a56db;
        }
        .data-card.critical-alert .card-value {
            color: #dc3545;
        }
        .card-footer {
            font-size: 0.8em;
            color: #777;
            margin-top: 10px;
        }
        
        /* --- Tabela Histórica (20 minutos) --- */
        .historico-section {
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
        }
        .historico-section h2 {
            margin-top: 0;
            color: #007bff;
        }
        #historico-status {
            font-weight: bold;
            margin-bottom: 10px;
            color: #555;
        }
        .tabela-container {
            max-height: 500px; 
            overflow-y: auto;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        th, td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }
        th {
            background-color: #f8f9fa;
            color: #333;
            position: sticky;
            top: 0;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        tr:hover {
            background-color: #e9ecef;
        }

        /* Responsividade */
        @media (max-width: 768px) {
            .live-data-container {
                flex-direction: column;
            }
            .data-card {
                flex: 1 1 100%;
            }
            .header {
                flex-direction: column; 
                align-items: flex-start;
            }
            .btn-voltar {
                margin-left: 0;
                margin-top: 15px;
                width: 100%; 
                text-align: center;
            }
        }
    </style>
</head>
<body>

<div class="header">
    <div>
        <h1>Coleta ao Vivo</h1>
        <div class="local-info">
            Local Monitorado: <strong><?php echo htmlspecialchars($local_info['nome_local']); ?></strong>
            <br>
            Início da Coleta: <strong><?php echo date('d/m/Y H:i:s', strtotime($local_info['data_inicio'])); ?></strong>
        </div>
    </div>
    
    <a href="gerenciar_locais.php?stop_id=<?php echo htmlspecialchars($local_id); ?>" class="btn-voltar">
        ⬅️ Voltar
    </a>
</div>

<h2>Monitoramento Ao Vivo (Atualiza a cada 1 segundo)</h2>
<div class="live-data-container" id="live-data-container">
    <div id='card-temperatura' class='data-card'>
        <div class='card-header'>🌡️ Temperatura</div>
        <div class='card-value'>
            <span id='value-temperatura'>...</span> °C
        </div>
        <div class='card-footer'>
            <span class='update-time' id='time-temperatura'>Aguardando dados...</span>
        </div>
    </div>
    
    <div id='card-umidade' class='data-card'>
        <div class='card-header'>💧 Umidade</div>
        <div class='card-value'>
            <span id='value-umidade'>...</span> %
        </div>
        <div class='card-footer'>
            <span class='update-time' id='time-umidade'>Aguardando dados...</span>
        </div>
    </div>
    
    <div id='card-mq7' class='data-card'>
        <div class='card-header'>⚠️ Monóxido Carbono (MQ7)</div>
        <div class='card-value'>
            <span id='value-mq7'>...</span> ppm
        </div>
        <div class='card-footer'>
            <span class='update-time' id='time-mq7'>Aguardando dados...</span>
        </div>
    </div>

    <div id='card-dm118' class='data-card'>
        <div class='card-header'>🔥 Gás/Fumaça (DM118)</div>
        <div class='card-value'>
            <span id='value-dm118'>...</span> ppm
        </div>
        <div class='card-footer'>
            <span class='update-time' id='time-dm118'>Aguardando dados...</span>
        </div>
    </div>
</div>

<div class="historico-section">
    <h2>Últimos Registros (Atualiza a cada 5 minutos)</h2>
    <div id="historico-status">Carregando histórico...</div>
    
    <div class="tabela-container">
        <table id="tabela-historico">
            <thead>
                <tr>
                    <th>Local Monitorado</th>
                    <th>Data e Hora</th>
                    <th>Temperatura (°C)</th>
                    <th>Umidade (%)</th>
                    <th>MQ7 (ppm)</th>
                    <th>DM118 (ppm)</th>
                </tr>
            </thead>
            <tbody>
                </tbody>
        </table>
    </div>
</div>

<script>
    // Variável global para o ID do local
    const LOCAL_ID = <?php echo json_encode($local_id); ?>;

    // Mapeamento centralizado de dados (melhora legibilidade)
    const DATA_MAP = {
        'temperatura': { unit: '°C', limit: 30, decimal: 2 },
        'umidade': { unit: '%', limit: 80, decimal: 2 },
        'mq7': { unit: 'ppm', limit: 500, decimal: 0 },
        'dm118': { unit: 'ppm', limit: 250, decimal: 0 }
    };

    // --- FUNÇÕES DE ATUALIZAÇÃO AO VIVO (1 SEGUNDO) ---
    function updateLiveData() {
        // Esta API deve ser configurada para retornar apenas o LATEST reading
        $.getJSON('api_data.php', function(data) { 
            
            if (data.status === 'OK') {
                const reading = data; 
                const timeStr = new Date(reading.data_hora).toLocaleTimeString('pt-BR');

                for (const key in DATA_MAP) {
                    const config = DATA_MAP[key];
                    const value = parseFloat(reading[key]);
                    const card = $(`#card-${key}`);
                    
                    // Formata o valor com base na configuração decimal
                    $(`#value-${key}`).text(value.toFixed(config.decimal));
                    $(`#time-${key}`).text(`Última leitura: ${timeStr}`);

                    // Lógica de alerta crítico (acima do limite)
                    if (value > config.limit) {
                        card.addClass('critical-alert');
                    } else {
                        card.removeClass('critical-alert');
                    }
                }
            } else {
                console.error("Erro ao carregar dados ao vivo:", data.message);
                $(`#time-temperatura`).text(`Erro de conexão: ${data.message || 'Dados inválidos'}`);
            }
        }).fail(function(jqXHR, textStatus, errorThrown) {
            console.error("Falha na requisição AJAX para dados ao vivo.", textStatus, errorThrown);
            $(`#time-temperatura`).text(`Falha na requisição AJAX.`);
        });
    }

    // --- FUNÇÃO DE ATUALIZAÇÃO DO HISTÓRICO (20 MINUTOS) ---
    function updateHistoricData() {
        $('#historico-status').text('Atualizando registros históricos...');
        
        // Esta API deve ser configurada para retornar os últimos 20 minutos de dados
        $.getJSON('api_data_historico.php', { local_id: LOCAL_ID }, function(data) {
            const tbody = $('#tabela-historico tbody');
            tbody.empty(); 
            
            if (data.status === 'success' && data.readings.length > 0) {
                $.each(data.readings, function(i, item) {
                    const dateObj = new Date(item.data_hora);
                    // Uso de Intl.DateTimeFormat para formatação limpa
                    const formatter = new Intl.DateTimeFormat('pt-BR', { 
                        year: 'numeric', month: '2-digit', day: '2-digit', 
                        hour: '2-digit', minute: '2-digit', second: '2-digit' 
                    });
                    const formattedDate = formatter.format(dateObj);

                    const row = `
                        <tr>
                            <td>${item.nome_local}</td>
                            <td>${formattedDate}</td>
                            <td>${parseFloat(item.temperatura).toFixed(2)}</td>
                            <td>${parseFloat(item.umidade).toFixed(2)}</td>
                            <td>${item.mq7}</td>
                            <td>${item.dm118}</td>
                        </tr>
                    `;
                    tbody.append(row);
                });
                $('#historico-status').text(`Registros carregados. Próxima atualização em 5 minutos.`);

            } else if (data.status === 'success' && data.readings.length === 0) {
                 $('#historico-status').text(`Nenhum registro histórico encontrado ainda. O primeiro salvamento ocorre após 20 minutos de coleta.`);
            }
              else {
                console.error("Erro ao carregar histórico:", data.message);
                $('#historico-status').text(`Erro ao carregar histórico: ${data.message || 'Erro desconhecido'}`);
            }
        }).fail(function() {
            console.error("Falha na requisição AJAX para dados históricos.");
            $('#historico-status').text(`Erro de conexão com o servidor.`);
        });
    }

    // --- INICIALIZAÇÃO ---
    $(document).ready(function() {
        // 1. Monitoramento Ao Vivo (1 segundo)
        updateLiveData();
        setInterval(updateLiveData, 1000); 

        // 2. Histórico (20 minutos = 1.200.000 ms)
        updateHistoricData();
        setInterval(updateHistoricData, 1200000); 
    });
</script>
</body>
</html>