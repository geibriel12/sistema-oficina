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
        body.login-body {
            background: radial-gradient(circle at top, #2c3038 0%, #181a20 55%, #0d0e11 100%);
        }
        .portal-wrap { max-width: 820px; width: 100%; padding: 20px; text-align: center; }
        .grade-setores { display: grid; grid-template-columns: repeat(2, 1fr); gap: 24px; margin-top: 28px; }
        
        .card-setor {
            position: relative;
            border-radius: 10px;
            padding: 48px 28px 32px;
            min-height: 270px;
            text-decoration: none;
            border-top: 5px solid #d90429;
            box-shadow: 0 14px 32px rgba(0,0,0,0.55);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background-size: cover;
            background-position: center;
            overflow: hidden;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .card-setor:hover { 
            transform: translateY(-5px); 
            box-shadow: 0 18px 36px rgba(0,0,0,0.7);
        }

        /* IMAGEM DE FUNDO: OFICINA (.png) */
        .card-setor.oficina {
            background-image: linear-gradient(180deg, rgba(18, 19, 22, 0.35) 0%, rgba(18, 19, 22, 0.80) 100%), url('fundo_oficina.png');
        }

        /* IMAGEM DE FUNDO: LOJA (.png) */
        .card-setor.loja {
            border-top-color: #2563eb;
            background-image: linear-gradient(180deg, rgba(18, 19, 22, 0.35) 0%, rgba(18, 19, 22, 0.80) 100%), url('fundo_loja.png');
        }

        .card-setor h2 { 
            margin: 0 0 10px; 
            font-size: 1.8em; 
            color: #ffffff; 
            text-shadow: 0 2px 6px rgba(0,0,0,0.8);
        }
        .card-setor p { 
            margin: 0 0 26px; 
            color: #e5e7eb; 
            font-size: 0.94em; 
            line-height: 1.5;
            text-shadow: 0 1px 4px rgba(0,0,0,0.8);
        }
        .btn-setor { 
            background: #d90429; 
            color: #fff; 
            padding: 13px; 
            border-radius: 6px; 
            font-weight: 700; 
            font-size: 0.95em; 
            letter-spacing: 0.5px;
        }
        .card-setor.loja .btn-setor { background: #2563eb; }
        
        @media (max-width: 650px) { 
            .grade-setores { grid-template-columns: 1fr; } 
            .card-setor { min-height: 230px; padding: 36px 22px 26px; }
        }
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
                    <h2>Oficina</h2>
                    <p>Recepção de clientes, fila técnica dos mecânicos, montagem de lotes, estoque de peças e laudos PDF.</p>
                </div>
                <div class="btn-setor">ACESSAR OFICINA →</div>
            </a>

            <a href="loja.php" class="card-setor loja">
                <div>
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