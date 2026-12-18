<?php
include 'conexao.php';

header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");

$erro = "";
if (!isset($_SESSION['tentativas_login'])) {
    $_SESSION['tentativas_login'] = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['entrar_sistema'])) {
    if ($_SESSION['tentativas_login'] >= 6 && (time() - ($_SESSION['ultimo_erro_login'] ?? 0)) < 60) {
        $erro = "Muitas tentativas incorretas. Aguarde 1 minuto.";
    } else {
        $cpf   = $_POST['cpf'] ?? '';
        $senha = $_POST['senha'] ?? '';

        $dadosUser = verificarLoginCriptografado($conn, $cpf, $senha);

        if ($dadosUser) {
            session_regenerate_id(true);
            $_SESSION['tentativas_login'] = 0;
            $_SESSION['autenticado']      = true;
            $_SESSION['usuario_nome']     = $dadosUser['nome_exibicao'];
            $_SESSION['perfil']           = $dadosUser['perfil'];
        } else {
            $_SESSION['tentativas_login']++;
            $_SESSION['ultimo_erro_login'] = time();
            $erro = "CPF ou senha inválidos.";
        }
    }
}

$logado = !empty($_SESSION['autenticado']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SISTEMA G3 — Acesso Protegido</title>
    <link rel="stylesheet" href="estilo.css">
    <style>
        .cards-escolha {
            display: grid; grid-template-columns: repeat(2, 1fr);
            gap: 18px; max-width: 720px; width: 100%; margin: 0 auto;
        }
        .card-setor {
            background: #ffffff; border-radius: 10px; padding: 28px 22px;
            text-align: center; text-decoration: none; color: #16171a;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.45);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            border-top: 6px solid #d90429;
            display: flex; flex-direction: column; justify-content: space-between;
        }
        .card-setor.loja { border-top-color: #2563eb; }
        .card-setor:hover { transform: translateY(-5px); box-shadow: 0 18px 38px rgba(0, 0, 0, 0.6); }
        .card-setor h3 { margin: 0 0 8px; font-size: 1.35em; color: #0f172a; }
        .card-setor p { color: #64748b; font-size: 0.9em; margin-bottom: 18px; }
        @media (max-width: 650px) { .cards-escolha { grid-template-columns: 1fr; } }
    </style>
</head>
<body class="login-body" style="flex-direction:column; gap:20px;">

<?php if (!$logado): ?>
    <div class="login-box">
        <div class="marca-g3" style="justify-content:center; color:#16171a; margin-bottom:10px;">
            <span class="emblema">G3</span>
            <span>SISTEMA G3</span>
        </div>
        <p style="color:#6b7280; font-size:0.9em; margin-bottom:20px;">Acesso Restrito — Informe seu CPF e Senha</p>
        <?php if($erro): ?><div class="alerta-erro"><?= htmlspecialchars($erro) ?></div><?php endif; ?>
        <form method="POST">
            <input type="hidden" name="entrar_sistema" value="1">
            <input type="text" name="cpf" placeholder="CPF (000.000.000-00)" maxlength="14" required autofocus oninput="this.value=this.value.replace(/\D/g,'').replace(/(\d{3})(\d)/,'$1.$2').replace(/(\d{3})(\d)/,'$1.$2').replace(/(\d{3})(\d{1,2})$/,'$1-$2')">
            <input type="password" name="senha" placeholder="Senha" required>
            <button type="submit" class="btn-shineray" style="width:100%; margin-top:8px;">DESBLOQUEAR SISTEMA</button>
        </form>
    </div>
<?php else: ?>
    <div style="text-align:center; color:#fff;">
        <div class="marca-g3" style="justify-content:center; margin-bottom:6px;">
            <span class="emblema">G3</span>
            <span>SISTEMA G3</span>
        </div>
        <p style="color:#cbd5e1; font-size:0.92em; margin:0;">Selecione o módulo de trabalho</p>
    </div>

    <div class="cards-escolha">
        <a href="index.php?aba=vendedor" class="card-setor">
            <div>
                <h3>Oficina & Peças</h3>
                <p>Recepção, fila técnica dos mecânicos, montagem de lotes, pós-venda e estoque.</p>
            </div>
            <span class="btn btn-shineray" style="width:100%;">ACESSAR OFICINA</span>
        </a>

        <a href="loja.php" class="card-setor loja">
            <div>
                <h3>Loja de Motos</h3>
                <p>Planilha de vendas, indicadores, estoque de motocicletas e gestão comercial.</p>
            </div>
            <span class="btn" style="width:100%; background:#2563eb; color:#fff;">ACESSAR LOJA</span>
        </a>
    </div>

    <a href="logout.php" style="color:#f87171; font-size:0.88em; text-decoration:none; font-weight:600;">Sair / Bloquear Acesso</a>
<?php endif; ?>

</body>
</html>