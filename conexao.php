 <?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = getenv('DB_HOST') ?: '127.0.0.1';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';
$db   = getenv('DB_NAME') ?: 'oficina';
$port = getenv('DB_PORT') ? (int)getenv('DB_PORT') : 3306;

$conn = mysqli_init();
mysqli_options($conn, MYSQLI_OPT_CONNECT_TIMEOUT, 5);

if ($host !== '127.0.0.1' && $host !== 'localhost') {
    mysqli_ssl_set($conn, NULL, NULL, NULL, NULL, NULL);
    $conectado = @mysqli_real_connect($conn, $host, $user, $pass, $db, $port, NULL, MYSQLI_CLIENT_SSL);
} else {
    $conectado = @mysqli_real_connect($conn, $host, $user, $pass, $db, $port);
}

if (!$conectado) {
    die("Erro na conexão com o banco: " . mysqli_connect_error());
}

$conn->set_charset("utf8mb4");

if (empty($_SESSION['estrutura_banco_verificada'])) {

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
        comprovante_gasto LONGTEXT,
        comprovante_pagamento LONGTEXT,
        status VARCHAR(30) DEFAULT 'Na Fila',
        mes_referencia VARCHAR(7),
        data_entrada DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // 2. Estoque Casa de Peças / Produtos
    $conn->query("CREATE TABLE IF NOT EXISTS estoque_pecas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        codigo VARCHAR(50),
        nome_peca VARCHAR(150),
        quantidade INT DEFAULT 0,
        valor_unitario DECIMAL(10,2) DEFAULT 0,
        valor_venda DECIMAL(10,2) DEFAULT 0
    )");
    $conn->query("ALTER TABLE estoque_pecas ADD COLUMN IF NOT EXISTS valor_venda DECIMAL(10,2) DEFAULT 0");

    // 3. Peças usadas na OS
    $conn->query("CREATE TABLE IF NOT EXISTS os_pecas_usadas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        os_id INT,
        peca_id INT,
        nome_peca VARCHAR(150),
        quantidade INT,
        valor_total DECIMAL(10,2),
        valor_venda_total DECIMAL(10,2) DEFAULT 0,
        mes_referencia VARCHAR(7)
    )");
    $conn->query("ALTER TABLE os_pecas_usadas ADD COLUMN IF NOT EXISTS valor_venda_total DECIMAL(10,2) DEFAULT 0");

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
        comprovante LONGTEXT,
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
        logo_path LONGTEXT
    )");
    $conn->query("INSERT IGNORE INTO config_oficina (id, nome_oficina, logo_path) VALUES (1, 'SISTEMA G3', '')");

    // 9. Vendas de Produtos
    $conn->query("CREATE TABLE IF NOT EXISTS vendas_produtos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        data_venda DATE,
        peca_id INT,
        codigo_produto VARCHAR(50),
        nome_produto VARCHAR(150),
        canal_venda VARCHAR(50),
        quantidade INT DEFAULT 1,
        valor_custo_unit DECIMAL(10,2) DEFAULT 0,
        valor_venda_unit DECIMAL(10,2) DEFAULT 0,
        custo_total DECIMAL(10,2) DEFAULT 0,
        valor_total DECIMAL(10,2) DEFAULT 0,
        lucro DECIMAL(10,2) DEFAULT 0,
        comprovante LONGTEXT,
        observacao VARCHAR(255),
        mes_referencia VARCHAR(7),
        data_registro DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // 10. Custos de Pós-Venda
    $conn->query("CREATE TABLE IF NOT EXISTS pos_venda_gastos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        data_gasto DATE,
        cliente_moto VARCHAR(150),
        descricao VARCHAR(255),
        valor DECIMAL(10,2) DEFAULT 0,
        comprovante LONGTEXT,
        mes_referencia VARCHAR(7),
        data_registro DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    // 11. Segurança: Usuários e Senhas Criptografadas
    $conn->query("CREATE TABLE IF NOT EXISTS usuarios_sistema (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario VARCHAR(50) UNIQUE NOT NULL,
        senha_hash VARCHAR(255) NOT NULL,
        perfil VARCHAR(30) NOT NULL,
        nome_exibicao VARCHAR(100)
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS seguranca_adm (
        id INT PRIMARY KEY,
        senha_adm_hash VARCHAR(255) NOT NULL
    )");

    $conn->query("DELETE FROM usuarios_sistema WHERE usuario IN ('admin', 'oficina', 'loja', 'casadepecas', '11111111111', '22222222222', '33333333333')");

    $usuariosPermitidos = [
        ['cpf' => '02303088135', 'senha' => 'shineray2026', 'nome' => 'Usuário 1', 'perfil' => 'geral'],
        ['cpf' => '86120714537', 'senha' => 'Rcz209861',    'nome' => 'Usuário 2', 'perfil' => 'geral'],
        ['cpf' => '02065254602', 'senha' => '15052001',     'nome' => 'Usuário 3', 'perfil' => 'geral'],
    ];

    foreach ($usuariosPermitidos as $u) {
        $cpfLimpo = preg_replace('/\D/', '', $u['cpf']);
        if (!empty($cpfLimpo)) {
            $stmtCheck = $conn->prepare("SELECT id FROM usuarios_sistema WHERE usuario = ? LIMIT 1");
            $stmtCheck->bind_param("s", $cpfLimpo);
            $stmtCheck->execute();
            if ($stmtCheck->get_result()->num_rows === 0) {
                $hash = password_hash($u['senha'], PASSWORD_DEFAULT);
                $stmtU = $conn->prepare("INSERT INTO usuarios_sistema (usuario, senha_hash, perfil, nome_exibicao) VALUES (?, ?, ?, ?)");
                $stmtU->bind_param("ssss", $cpfLimpo, $hash, $u['perfil'], $u['nome']);
                $stmtU->execute();
            }
        }
    }

    $senhaAdmDefinida = 'Hadade';
    $resAdm = $conn->query("SELECT id, senha_adm_hash FROM seguranca_adm WHERE id = 1")->fetch_assoc();

    if (!$resAdm) {
        $hashAdm = password_hash($senhaAdmDefinida, PASSWORD_DEFAULT);
        $stmtA = $conn->prepare("INSERT INTO seguranca_adm (id, senha_adm_hash) VALUES (1, ?)");
        $stmtA->bind_param("s", $hashAdm);
        $stmtA->execute();
    } elseif (!password_verify($senhaAdmDefinida, $resAdm['senha_adm_hash'])) {
        $hashAdm = password_hash($senhaAdmDefinida, PASSWORD_DEFAULT);
        $stmtA = $conn->prepare("UPDATE seguranca_adm SET senha_adm_hash = ? WHERE id = 1");
        $stmtA->bind_param("s", $hashAdm);
        $stmtA->execute();
    }

    $conn->query("ALTER TABLE estoque_motos ADD COLUMN IF NOT EXISTS cor_moto VARCHAR(50) DEFAULT ''");
    $conn->query("ALTER TABLE estoque_motos ADD COLUMN IF NOT EXISTS status_estoque VARCHAR(30) DEFAULT 'Disponível'");
    $conn->query("ALTER TABLE estoque_motos ADD COLUMN IF NOT EXISTS nota_img1 LONGTEXT");
    $conn->query("ALTER TABLE estoque_motos ADD COLUMN IF NOT EXISTS nota_img2 LONGTEXT");
    $conn->query("ALTER TABLE estoque_motos ADD COLUMN IF NOT EXISTS mes_referencia VARCHAR(7)");
    $conn->query("ALTER TABLE vendas_motos ADD COLUMN IF NOT EXISTS custo_emplacamento DECIMAL(10,2) DEFAULT 0");
    $conn->query("ALTER TABLE vendas_motos ADD COLUMN IF NOT EXISTS custo_capacete DECIMAL(10,2) DEFAULT 0");
    $conn->query("ALTER TABLE vendas_motos ADD COLUMN IF NOT EXISTS cor_linha VARCHAR(30) DEFAULT 'branco'");
    $conn->query("UPDATE vendas_motos SET total = valor WHERE total = 0 AND valor > 0");

    $_SESSION['estrutura_banco_verificada'] = true;
}

function formatarRS($v) {
    return 'R$ ' . number_format((float)$v, 2, ',', '.');
}

function verificarLoginCriptografado($conn, $cpfDigitado, $senhaDigitada) {
    $cpfLimpo = preg_replace('/\D/', '', $cpfDigitado);
    if (empty($cpfLimpo)) return false;

    $stmt = $conn->prepare("SELECT id, usuario, senha_hash, perfil, nome_exibicao FROM usuarios_sistema WHERE usuario = ? LIMIT 1");
    $stmt->bind_param("s", $cpfLimpo);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        if (password_verify($senhaDigitada, $row['senha_hash'])) {
            return $row;
        }
    }
    return false;
}

function verificarSenhaAdm($conn, $senhaDigitada) {
    $res = $conn->query("SELECT senha_adm_hash FROM seguranca_adm WHERE id = 1")->fetch_assoc();
    if ($res && password_verify($senhaDigitada, $res['senha_adm_hash'])) {
        return true;
    }
    return false;
}
?>