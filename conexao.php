<?php
session_start();

foreach (['uploads/comprovantes_gastos', 'uploads/comprovantes_clientes'] as $pasta) {
    if (!is_dir($pasta)) mkdir($pasta, 0775, true);
}

$db_host = getenv('DB_HOST') ?: "127.0.0.1";
$db_user = getenv('DB_USER') ?: "root";
$db_pass = getenv('DB_PASS') ?: "";
$db_name = getenv('DB_NAME') ?: "oficina";
$db_port = (int)(getenv('DB_PORT') ?: 3306);

$conn = mysqli_init();
if ($db_host !== "127.0.0.1" && $db_host !== "localhost") {
    $conn->ssl_set(NULL, NULL, NULL, NULL, NULL);
    $conn->real_connect($db_host, $db_user, $db_pass, $db_name, $db_port, NULL, MYSQLI_CLIENT_SSL);
} else {
    $conn->real_connect($db_host, $db_user, $db_pass, $db_name, $db_port);
}

if ($conn->connect_error) { die("Erro na conexão: " . $conn->connect_error); }
$conn->set_charset("utf8mb4");

// 1. Ordens de Serviço / Fila Oficina
$conn->query("CREATE TABLE IF NOT EXISTS ordens_servico (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente VARCHAR(150),
    telefone VARCHAR(50),
    modelo_moto VARCHAR(100),
    chassi VARCHAR(100),
    km_chegada VARCHAR(50),
    demanda_vendedor TEXT,
    laudo_mecanico TEXT,
    valor_servico DECIMAL(10,2) DEFAULT 0,
    custo_pecas_estoque DECIMAL(10,2) DEFAULT 0,
    gasto_excedente DECIMAL(10,2) DEFAULT 0,
    desc_gasto_excedente VARCHAR(255),
    comprovante_gasto VARCHAR(255),
    comprovante_pagamento VARCHAR(255),
    status VARCHAR(30) DEFAULT 'Na Fila',
    mes_referencia VARCHAR(7),
    data_entrada DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// 2. Estoque Casa de Peças
$conn->query("CREATE TABLE IF NOT EXISTS estoque_pecas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(50),
    nome_peca VARCHAR(150),
    quantidade INT DEFAULT 0,
    valor_unitario DECIMAL(10,2) DEFAULT 0
)");

// 3. Peças usadas na OS
$conn->query("CREATE TABLE IF NOT EXISTS os_pecas_usadas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    os_id INT,
    peca_id INT,
    nome_peca VARCHAR(150),
    quantidade INT,
    valor_total DECIMAL(10,2),
    mes_referencia VARCHAR(7)
)");

// 4. Montagens de Lotes
$conn->query("CREATE TABLE IF NOT EXISTS montagens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    data_montagem DATE,
    chassi VARCHAR(100),
    modelo VARCHAR(100),
    estado_moto VARCHAR(100),
    observacao TEXT,
    mes_referencia VARCHAR(7)
)");

// 5. Investimentos e Patrimônio
$conn->query("CREATE TABLE IF NOT EXISTS investimentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item VARCHAR(150),
    categoria VARCHAR(80),
    quantidade INT DEFAULT 1,
    valor_investido DECIMAL(10,2) DEFAULT 0,
    data_registro DATE
)");

// 6. Vendas de Motos
$conn->query("CREATE TABLE IF NOT EXISTS vendas_motos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    data_venda DATE,
    chassi VARCHAR(100),
    vendedor VARCHAR(100),
    modelo_moto VARCHAR(100),
    cliente VARCHAR(150),
    regiao VARCHAR(100),
    valor DECIMAL(10,2) DEFAULT 0,
    banco VARCHAR(80),
    modo_venda VARCHAR(80),
    valor_financiado DECIMAL(10,2) DEFAULT 0,
    forma_pagamento VARCHAR(50),
    moto_entrada VARCHAR(150),
    comprovante VARCHAR(255),
    custo DECIMAL(10,2) DEFAULT 0,
    total DECIMAL(10,2) DEFAULT 0,
    observacoes TEXT,
    mes_referencia VARCHAR(7)
)");

// 7. Estoque de Motos
$conn->query("CREATE TABLE IF NOT EXISTS estoque_motos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chassi VARCHAR(100),
    ano_modelo VARCHAR(50),
    nome_moto VARCHAR(120),
    nota_imagem VARCHAR(255),
    data_entrada DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// 8. Configurações Sistema G3
$conn->query("CREATE TABLE IF NOT EXISTS config_oficina (
    id INT PRIMARY KEY,
    nome_oficina VARCHAR(150),
    logo_path VARCHAR(255)
)");
$conn->query("INSERT IGNORE INTO config_oficina (id, nome_oficina, logo_path) VALUES (1, 'SISTEMA G3', '')");

function formatarRS($v) {
    return 'R$ ' . number_format((float)$v, 2, ',', '.');
}
?>