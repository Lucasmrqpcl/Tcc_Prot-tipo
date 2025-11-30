import serial
import time
import requests

# --- CONFIGURAÇÕES ---
# Confirme se a porta COM3 é a correta no seu Arduino IDE
porta = 'COM3' 
baud = 9600
# URL do script PHP (recebe_dados.php) no seu servidor local
url = "http://localhost/arduino_data/recebe_dados.php" 
TIMEOUT_SERIAL = 1 
DELAY_LOOP = 0.1

# Conecta ao Arduino
try:
    ser = serial.Serial(porta, baud, timeout=TIMEOUT_SERIAL) 
    time.sleep(2) # Espera a conexão estabilizar
    print("Conexão serial estabelecida. Lendo e enviando dados...")
except serial.SerialException as e:
    print(f"ERRO DE CONEXÃO: Não foi possível abrir a porta {porta}. {e}")
    exit() 

# Loop principal
while True:
    try:
        # Verifica se há dados disponíveis para leitura
        if ser.in_waiting > 0:
            # Lendo a linha do Arduino. Usando errors='replace' para evitar UnicodeDecodeError
            # e 'latin-1' na decodificação, caso o 'utf-8' falhe (embora 'replace' já ajude)
            linha = ser.readline().decode('utf-8', errors='replace').strip()
            
            # --- DEBUG: IMPRIME QUALQUER COISA RECEBIDA ---
            if linha: 
                print(f"DEBUG RECEBIDO: '{linha}'")
            # ---------------------------------------------
            
            # O Arduino deve enviar no formato: DATA:22.70,40.00,133,604
            if linha.startswith("DATA:"):
                
                # Remove o prefixo "DATA:" (os primeiros 5 caracteres) e divide por vírgulas
                dados_raw = linha[5:].split(',')
                
                if len(dados_raw) == 4:
                    
                    dados_sensores = {
                        'temperatura': dados_raw[0],
                        'umidade': dados_raw[1],
                        'mq7': dados_raw[2],
                        'dm118': dados_raw[3]
                    }
                    
                    # --- ENVIO HTTP ---
                    try:
                        r = requests.get(url, params=dados_sensores, timeout=10)
                        
                        # Usa r.text, que tenta decodificar com base no header, ou utf-8
                        resposta = r.text.strip()
                        
                        print(f"Enviado -> {dados_sensores} | Resposta: {resposta}")
                        
                    except requests.exceptions.RequestException as req_e:
                        print(f"ERRO DE REQUISIÇÃO HTTP: {req_e}")
                        
                else:
                    print(f"AVISO: Linha com número incorreto de dados ({len(dados_raw)}). Ignorado.")
                
        time.sleep(DELAY_LOOP) # Pequena pausa para evitar sobrecarga
        
    except KeyboardInterrupt:
        print("\nPrograma interrompido pelo usuário (Ctrl+C). Fechando porta serial...")
        ser.close()
        break
        
    except serial.SerialException as e:
        print(f"ERRO SERIAL: A porta foi desconectada ou ocorreu um erro de I/O. {e}")
        time.sleep(5)
        
    except Exception as e:
        print(f"ERRO INESPERADO no loop principal: {e}")
        time.sleep(5)