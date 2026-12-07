 <?php
include 'conexao.php';

// Cria a tabela de usuários automaticamente se não existir
$conn->query("CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(80) UNIQUE NOT NULL,
    senha VARCHAR(255) NOT NULL,
    perfil VARCHAR(30) DEFAULT 'oficina',
    data_criacao DATETIME DEFAULT CURRENT_TIMESTAMP
)");

$erro = "";
$sucesso = "";
$modo = $_GET['modo'] ?? 'login';

// --- PROCESSAR CADASTRO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'cadastrar') {
    $modo = 'cadastro';
    $usuario = trim($_POST['usuario'] ?? '');
    $senha1  = $_POST['senha1'] ?? '';
    $senha2  = $_POST['senha2'] ?? '';

    if ($usuario === '' || $senha1 === '' || $senha2 === '') {
        $erro = "Preencha todos os campos.";
    } elseif ($senha1 !== $senha2) {
        $erro = "As duas senhas não conferem.";
    } elseif (in_array(strtolower($usuario), ['admin', 'casadepecas'])) {
        $erro = "Este nome de usuário é reservado pelo sistema.";
    } else {
        $stmtCheck = $conn->prepare("SELECT id FROM usuarios WHERE usuario = ?");
        $stmtCheck->bind_param("s", $usuario);
        $stmtCheck->execute();
        $resCheck = $stmtCheck->get_result();

        if ($resCheck->num_rows > 0) {
            $erro = "Este usuário já está cadastrado. Escolha outro.";
        } else {
            $senhaHash = password_hash($senha1, PASSWORD_DEFAULT);
            $stmtIns = $conn->prepare("INSERT INTO usuarios (usuario, senha, perfil) VALUES (?, ?, 'oficina')");
            $stmtIns->bind_param("ss", $usuario, $senhaHash);
            if ($stmtIns->execute()) {
                $sucesso = "Cadastro realizado com sucesso! Faça seu login abaixo.";
                $modo = 'login';
            } else {
                $erro = "Erro ao salvar cadastro. Tente novamente.";
            }
        }
    }
}

// --- PROCESSAR LOGIN ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'entrar') {
    $usuario = trim($_POST['usuario'] ?? '');
    $senha   = $_POST['senha'] ?? '';

    if ($usuario === 'admin' && $senha === '1234') {
        $_SESSION['perfil'] = 'oficina';
        $_SESSION['usuario_logado'] = 'admin';
        header("Location: index.php");
        exit;
    } elseif ($usuario === 'casadepecas' && $senha === '1234') {
        $_SESSION['perfil'] = 'casadepecas';
        $_SESSION['usuario_logado'] = 'casadepecas';
        header("Location: index.php?aba=estoque");
        exit;
    } else {
        $stmt = $conn->prepare("SELECT * FROM usuarios WHERE usuario = ?");
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $userRow = $stmt->get_result()->fetch_assoc();

        if ($userRow && password_verify($senha, $userRow['senha'])) {
            $_SESSION['perfil'] = $userRow['perfil'];
            $_SESSION['usuario_logado'] = $userRow['usuario'];
            header("Location: index.php");
            exit;
        } else {
            $erro = "Usuário ou senha inválidos.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SISTEMA G3</title>
    <link rel="stylesheet" href="estilo.css">

    <!-- Configurações PWA (Android e iPhone) -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#d90429">
    <link rel="apple-touch-icon" href="/icon-192.png">
    <meta name="apple-mobile-web-app-title" content="SISTEMA G3">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
</head>
<body class="login-body">
    <div class="login-box">
        <div style="text-align:center; margin-bottom:14px;">
            <img src="/icon-192.png" alt="Logo IG3" style="width:90px; height:90px; border-radius:16px; object-fit:cover;">
        </div>
        <div class="marca-g3" style="justify-content:center; color:#16171a; margin-bottom:10px;">
            <span class="emblema">G3</span>
            <span>SISTEMA G3</span>
        </div>
        <p style="color:#6b7280; font-size:0.9em; margin-bottom:20px;">
            <?= $modo === 'cadastro' ? 'Criar Novo Acesso' : 'Controle de Serviços, Montagens e Estoque' ?>
        </p>

        <?php if($erro): ?><div class="alerta-erro"><?= htmlspecialchars($erro) ?></div><?php endif; ?>
        <?php if($sucesso): ?><div class="badge bg-concluido" style="padding:10px; margin-bottom:12px; display:block; text-transform:none; font-size:0.88em;"><?= htmlspecialchars($sucesso) ?></div><?php endif; ?>

        <?php if ($modo === 'cadastro'): ?>
            <form method="POST">
                <input type="hidden" name="acao" value="cadastrar">
                <input type="text" name="usuario" placeholder="Digite um Usuário" value="<?= htmlspecialchars($_POST['usuario'] ?? '') ?>" required autofocus>
                <input type="password" name="senha1" placeholder="Digite sua Senha" required>
                <input type="password" name="senha2" placeholder="Repita sua Senha" required>
                <button type="submit" class="btn-shineray" style="width:100%; margin-top:8px;">REALIZAR CADASTRO</button>
            </form>
            <div style="margin-top:16px;">
                <a href="login.php" style="color:#4b5563; font-size:0.88em; text-decoration:none; font-weight:600;">← Voltar para Entrar</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <input type="hidden" name="acao" value="entrar">
                <input type="text" name="usuario" placeholder="Usuário" required autofocus>
                <input type="password" name="senha" placeholder="Senha" required>
                <button type="submit" class="btn-shineray" style="width:100%; margin-top:8px;">ENTRAR</button>
            </form>
            <div style="margin-top:16px;">
                <a href="?modo=cadastro" style="color:#d90429; font-size:0.9em; text-decoration:none; font-weight:700;">Fazer cadastro</a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js');
        }
        // Mantém links internos dentro do app no iPhone sem abrir o Safari
        if (("standalone" in window.navigator) && window.navigator.standalone) {
            document.addEventListener("click", function(e) {
                const a = e.target.closest("a");
                if (a && a.href && a.target !== "_blank" && a.origin === location.origin) {
                    e.preventDefault();
                    location.href = a.href;
                }
            });
        }
    </script>
</body>
</html>