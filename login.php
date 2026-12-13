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
        /* FUNDO VIVO COM MOVIMENTO SUAVE */
        body.login-body {
            background: linear-gradient(-45deg, #0f172a, #1e293b, #450a0a, #172554);
            background-size: 400% 400%;
            animation: fundoVivo 12s ease infinite;
            overflow-x: hidden;
        }

        @keyframes fundoVivo {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        @keyframes surgirSuave {
            from { opacity: 0; transform: translateY(25px) scale(0.97); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        @keyframes pulsarEmblema {
            0%, 100% { box-shadow: 0 0 12px rgba(217, 4, 41, 0.5); }
            50% { box-shadow: 0 0 26px rgba(217, 4, 41, 0.95); }
        }

        .portal-wrap {
            max-width: 820px;
            width: 100%;
            padding: 20px;
            text-align: center;
            animation: surgirSuave 0.7s ease-out;
        }

        .marca-g3 .emblema {
            animation: pulsarEmblema 3s infinite ease-in-out;
        }

        .grade-setores {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 28px;
            margin-top: 34px;
        }

        /* CARTÕES CENTRALIZADOS E INTERATIVOS */
        .card-setor {
            position: relative;
            border-radius: 14px;
            padding: 36px 28px;
            min-height: 260px;
            text-decoration: none;
            border-top: 5px solid #d90429;
            box-shadow: 0 16px 36px rgba(0, 0, 0, 0.55);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 22px;
            background-size: cover;
            background-position: center;
            overflow: hidden;
            transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.35s ease, border-color 0.35s ease;
        }

        .card-setor:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 24px 48px rgba(217, 4, 41, 0.35);
        }

        .card-setor.loja:hover {
            box-shadow: 0 24px 48px rgba(37, 99, 235, 0.35);
        }

        /* IMAGEM DE FUNDO: OFICINA (.png) */
        .card-setor.oficina {
            background-image: linear-gradient(180deg, rgba(15, 23, 42, 0.35) 0%, rgba(15, 23, 42, 0.78) 100%), url('fundo_oficina.png');
        }

        /* IMAGEM DE FUNDO: LOJA (.png) */
        .card-setor.loja {
            border-top-color: #2563eb;
            background-image: linear-gradient(180deg, rgba(15, 23, 42, 0.35) 0%, rgba(15, 23, 42, 0.78) 100%), url('fundo_loja.png');
        }

        .card-setor h2 {
            margin: 0;
            font-size: 2.1em;
            color: #ffffff;
            letter-spacing: 1px;
            text-transform: uppercase;
            text-shadow: 0 3px 10px rgba(0, 0, 0, 0.85);
            transition: transform 0.3s ease;
        }

        .card-setor:hover h2 {
            transform: scale(1.06);
        }

        /* BOTÃO COM EFEITO DE BRILHO AO PASSAR O MOUSE */
        .btn-setor {
            position: relative;
            overflow: hidden;
            background: #d90429;
            color: #fff;
            padding: 13px 28px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 0.95em;
            letter-spacing: 0.8px;
            width: 85%;
            max-width: 240px;
            box-shadow: 0 4px 15px rgba(217, 4, 41, 0.45);
            transition: transform 0.25s ease, background 0.25s ease;
        }

        .card-setor.loja .btn-setor {
            background: #2563eb;
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.45);
        }

        .btn-setor::after {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 60%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.35), transparent);
            transition: left 0.55s ease;
        }

        .card-setor:hover .btn-setor::after {
            left: 140%;
        }

        .card-setor:hover .btn-setor {
            transform: scale(1.04);
        }

        @media (max-width: 650px) {
            .grade-setores { grid-template-columns: 1fr; gap: 20px; }
            .card-setor { min-height: 210px; padding: 30px 20px; }
            .card-setor h2 { font-size: 1.8em; }
        }
    </style>
</head>
<body class="login-body">
    <div class="portal-wrap">
        <div class="marca-g3" style="justify-content:center; margin-bottom:8px;">
            <span class="emblema">G3</span>
            <span>SISTEMA G3</span>
        </div>
        <p style="color:#cbd5e1; font-size:0.98em; margin:0;">Selecione o módulo que deseja acessar</p>

        <div class="grade-setores">
            <a href="login.php?acessar=oficina" class="card-setor oficina">
                <h2>Oficina</h2>
                <div class="btn-setor">ACESSAR OFICINA →</div>
            </a>

            <a href="loja.php" class="card-setor loja">
                <h2>Loja</h2>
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