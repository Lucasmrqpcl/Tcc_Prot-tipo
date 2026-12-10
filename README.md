# 🌡️ Capstone Project: Environmental Monitoring Prototype

This project was developed as a school capstone project to demonstrate technical skills in electronics, programming, and real-time data monitoring.

The system integrates sensors for collecting environmental data with a web interface for managing and visualizing the information.

## 🛠️ Technologies and Languages

- **Main back end:** PHP (94.7%) for data processing and the web interface.
- **Data integration:** Python (5.3%) for sending and collection scripts.
- **Web:** HTML/PHP for creating dynamic dashboards.
- **Database:** Structure for storing historical and live data.

## 📂 System Features

The repository supports a complete data flow:

- **Collection and transmission:** Scripts such as `envia_dados.py` and `coleta_ao_vivo.php` manage incoming information.
- **Internal API:** `api_data.php` and `api_data_live.php` enable structured data consumption.
- **Management:** Interfaces for registering, deleting, and activating monitoring locations (`registrar_local.php`, `gerenciar_locais.php`).
- **History:** Retrospective data visualization through `api_data_historico.php`.

## 🚀 Technical Highlights

- **IoT (Internet of Things):** Demonstrates the ability to connect the physical and digital worlds.
- **Full stack:** Development from data capture logic (Python) to the end-user display (PHP/HTML).
- **Version control:** Project organized with a commit history on GitHub.
