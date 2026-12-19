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
    <link rel="stylesheet" href="estilo.css">

    <link rel="manifest" href="manifest.json?v=6">
    <meta name="theme-color" content="#d90429">
    <link rel="icon" type="image/png" sizes="192x192" href="icon-192.png?v=6">
    <link rel="apple-touch-icon" sizes="180x180" href="icon-192.png?v=6">
    <meta name="apple-mobile-web-app-title" content="SISTEMA G3">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <style>
        body.login-animado {
            margin: 0; min-height: 100vh; display: flex; flex-direction: column;
            justify-content: center; align-items: center; padding: 20px;
            background: linear-gradient(-45deg, #090d16, #1e293b, #450a0a, #172554);
            background-size: 400% 400%;
            animation: fundoVivoPaginas 12s ease infinite;
        }
        .painel-login-glass {
            background: rgba(15, 23, 42, 0.78);
            backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-top: 5px solid #d90429;
            border-radius: 16px; padding: 38px 32px;
            width: 100%; max-width: 410px; text-align: center;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.75);
            animation: aparecerCard 0.5s ease-out;
        }
        .painel-login-glass h2 { color: #ffffff; margin: 12px 0 4px; font-size: 1.35em; }
        .painel-login-glass p { color: #94a3b8; font-size: 0.88em; margin: 0 0 22px; }
        .campo-grupo { position: relative; margin-bottom: 14px; text-align: left; }
        .campo-grupo label { color: #cbd5e1; font-size: 0.78em; text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 5px; }
        .campo-grupo input {
            width: 100%; padding: 13px 14px; margin: 0;
            background: rgba(30, 41, 59, 0.85); color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.16); border-radius: 8px;
            font-size: 15px; transition: all 0.2s ease;
        }
        .campo-grupo input::placeholder { color: #64748b; }
        .campo-grupo input:focus {
            border-color: #d90429; background: rgba(30, 41, 59, 1);
            box-shadow: 0 0 0 3px rgba(217, 4, 41, 0.25);
        }
        .btn-olho {
            position: absolute; right: 12px; bottom: 11px;
            background: transparent; border: none; color: #94a3b8;
            padding: 2px 6px; font-size: 0.82em; cursor: pointer;
        }
        .btn-olho:hover { color: #fff; transform: none; box-shadow: none; }
        .btn-desbloquear {
            width: 100%; padding: 14px; margin-top: 6px; border: none; border-radius: 8px;
            background: linear-gradient(135deg, #d90429 0%, #991b1b 100%);
            color: #ffffff; font-weight: 800; font-size: 0.95em; letter-spacing: 1px;
            cursor: pointer; box-shadow: 0 8px 20px rgba(217, 4, 41, 0.4);
            transition: all 0.2s ease;
        }
        .btn-desbloquear:hover { transform: translateY(-2px); box-shadow: 0 12px 26px rgba(217, 4, 41, 0.6); }
        .cards-escolha {
            display: grid; grid-template-columns: repeat(2, 1fr);
            gap: 20px; max-width: 760px; width: 100%; margin: 0 auto;
            animation: aparecerCard 0.45s ease-out;
        }
        .card-setor {
            background: rgba(15, 23, 42, 0.82);
            backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-top: 5px solid #d90429; border-radius: 14px;
            padding: 30px 24px; text-align: center; text-decoration: none;
            color: #ffffff; box-shadow: 0 20px 40px rgba(0, 0, 0, 0.55);
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
            display: flex; flex-direction: column; justify-content: space-between;
        }
        .card-setor.loja { border-top-color: #2563eb; }
        .card-setor:hover {
            transform: translateY(-6px);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.75);
            border-color: rgba(255, 255, 255, 0.3);
        }
        .card-setor h3 { margin: 0 0 10px; font-size: 1.4em; color: #ffffff; }
        .card-setor p { color: #cbd5e1; font-size: 0.9em; line-height: 1.5; margin-bottom: 22px; }
        @media (max-width: 650px) { .cards-escolha { grid-template-columns: 1fr; } }
    </style>
</head>
<body class="login-animado" style="gap:24px;">

<?php if (!$logado): ?>
    <div class="painel-login-glass">
        <div class="marca-g3" style="justify-content:center; font-size:1.6em;">
            <span class="emblema">G3</span>
            <span>SISTEMA G3</span>
        </div>
        <h2>Acesso Restrito</h2>
        <p>Informe seu CPF e senha para desbloquear o sistema</p>

        <?php if($erro): ?>
            <div class="alerta-erro" style="border-radius:8px; font-weight:600;"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="entrar_sistema" value="1">

            <div class="campo-grupo">
                <label>CPF do Responsável</label>
                <input type="text" name="cpf" placeholder="000.000.000-00" maxlength="14" required autofocus
                    oninput="this.value=this.value.replace(/\D/g,'').replace(/(\d{3})(\d)/,'$1.$2').replace(/(\d{3})(\d)/,'$1.$2').replace(/(\d{3})(\d{1,2})$/,'$1-$2')">
            </div>

            <div class="campo-grupo">
                <label>Senha de Segurança</label>
                <input type="password" id="inputSenhaLogin" name="senha" placeholder="Digite sua senha" required>
                <button type="button" class="btn-olho" onclick="var i=document.getElementById('inputSenhaLogin'); i.type=(i.type==='password'?'text':'password'); this.textContent=(i.type==='password'?'Mostrar':'Ocultar');">Mostrar</button>
            </div>

            <button type="submit" class="btn-desbloquear">DESBLOQUEAR SISTEMA</button>
        </form>

        <div style="margin-top:20px; padding-top:14px; border-top:1px solid rgba(255,255,255,0.08); font-size:0.75em; color:#64748b;">
            Ambiente Criptografado • Shineray G3
        </div>
    </div>

<?php else: ?>
    <div style="text-align:center; color:#fff;">
        <div class="marca-g3" style="justify-content:center; margin-bottom:6px; font-size:1.6em;">
            <span class="emblema">G3</span>
            <span>SISTEMA G3</span>
        </div>
        <p style="color:#cbd5e1; font-size:0.95em; margin:0;">Acesso liberado — Escolha o módulo de trabalho</p>
    </div>

    <div class="cards-escolha">
        <a href="index.php?aba=vendedor" class="card-setor">
            <div>
                <h3>Oficina & Casa de Peças</h3>
                <p>Recepção de clientes, fila técnica dos mecânicos, montagem de lotes, pós-venda, vendas de produtos e estoque.</p>
            </div>
            <span class="btn btn-shineray" style="width:100%; padding:13px; font-weight:800;">ACESSAR OFICINA</span>
        </a>

        <a href="loja.php" class="card-setor loja">
            <div>
                <h3>Loja de Motos</h3>
                <p>Planilha comercial de vendas, indicadores de desempenho, estoque de motocicletas e administração.</p>
            </div>
            <span class="btn" style="width:100%; padding:13px; font-weight:800; background:linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); color:#fff;">ACESSAR LOJA</span>
        </a>
    </div>

    <a href="logout.php" style="color:#fca5a5; background:rgba(220,38,38,0.18); border:1px solid rgba(220,38,38,0.35); padding:8px 18px; border-radius:20px; font-size:0.85em; text-decoration:none; font-weight:700;">
        Bloquear e Sair do Sistema
    </a>
<?php endif; ?>
<script>
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('sw.js?v=6');
    }
</script>
</body>
</html>
