<?php
include 'conexao.php';

if (isset($_GET['acessar']) && $_GET['acessar'] === 'oficina') {
    $_SESSION['perfil'] = 'oficina';
    $_SESSION['usuario_logado'] = 'admin';
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SISTEMA G3 — Acesso</title>
    <link rel="stylesheet" href="estilo.css">

    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#d90429">
    <link rel="apple-touch-icon" sizes="180x180" href="/icon-192.png">
    <meta name="apple-mobile-web-app-title" content="SISTEMA G3">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

    <style>
        .portal-wrap { max-width: 780px; width: 100%; padding: 20px; text-align: center; }
        .grade-setores { display: grid; grid-template-columns: repeat(2, 1fr); gap: 24px; margin-top: 28px; }
        .card-setor {
            background: #ffffff; color: #1c1e21; border-radius: 8px; padding: 36px 26px;
            text-decoration: none; border-top: 5px solid #d90429; box-shadow: 0 12px 30px rgba(0,0,0,0.45);
            display: flex; flex-direction: column; justify-content: space-between; transition: transform 0.2s;
        }
        .card-setor:hover { transform: translateY(-5px); }
        .card-setor.loja { border-top-color: #2563eb; }
        .card-setor .icone { font-size: 3.2em; margin-bottom: 12px; }
        .card-setor h2 { margin: 0 0 10px; font-size: 1.5em; color: #16171a; }
        .card-setor p { margin: 0 0 24px; color: #6b7280; font-size: 0.92em; line-height: 1.5; }
        .btn-setor { background: #d90429; color: #fff; padding: 12px; border-radius: 5px; font-weight: 700; font-size: 0.95em; }
        .card-setor.loja .btn-setor { background: #2563eb; }
        @media (max-width: 650px) { .grade-setores { grid-template-columns: 1fr; } }
    </style>
</head>
<body class="login-body">
    <div class="portal-wrap">
        <div class="marca-g3" style="justify-content:center; margin-bottom:8px;">
            <span class="emblema">G3</span>
            <span>SISTEMA G3</span>
        </div>
        <p style="color:#9ca3af; font-size:0.95em; margin:0;">Selecione o módulo que deseja acessar</p>

        <div class="grade-setores">
            <a href="login.php?acessar=oficina" class="card-setor oficina">
                <div>
                    <div class="icone">🔧</div>
                    <h2>Oficina</h2>
                    <p>Recepção de clientes, fila técnica dos mecânicos, montagem de lotes, estoque de peças e laudos PDF.</p>
                </div>
                <div class="btn-setor">ACESSAR OFICINA →</div>
            </a>

            <a href="loja.php" class="card-setor loja">
                <div>
                    <div class="icone">🏍️</div>
                    <h2>Loja</h2>
                    <p>Planilha de vendas de motos, entrada e consulta de estoque com notas fiscais e painel administrativo.</p>
                </div>
                <div class="btn-setor">ACESSAR LOJA →</div>
            </a>
        </div>
    </div>

    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js');
        }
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
