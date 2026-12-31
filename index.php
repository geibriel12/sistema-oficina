<?php
include 'conexao.php';

if (!isset($_SESSION['perfil'])) {
    header("Location: login.php");
    exit;
}

$perfil = $_SESSION['perfil'];
$aba = $_GET['aba'] ?? ($perfil === 'casadepecas' ? 'estoque' : 'vendedor');
$cfg = $conn->query("SELECT * FROM config_oficina WHERE id = 1")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SISTEMA G3 — Oficina</title>
    <link rel="stylesheet" href="estilo.css">

    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#d90429">
    <link rel="apple-touch-icon" sizes="180x180" href="/icon-192.png">
    <meta name="apple-mobile-web-app-title" content="SISTEMA G3">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
</head>
<body class="fundo-animado">

<aside class="sidebar" style="background-image: linear-gradient(180deg, rgba(15, 23, 42, 0.35) 0%, rgba(15, 23, 42, 0.78) 100%), url('fundo_oficina.png'); background-size: cover; background-position: center;">
    <div class="sidebar-topo">
        <div class="marca-g3">
            <span class="emblema">G3</span>
            <span>OFICINA</span>
        </div>
    </div>

    <?php if ($perfil === 'oficina' || $perfil === 'geral'): ?>
        <div class="menu-titulo">Operação</div>
        <a href="?aba=vendedor" class="menu-link <?= $aba==='vendedor'?'ativo':'' ?>">Recepção / Clientes</a>
        <a href="?aba=mecanico" class="menu-link <?= $aba==='mecanico'?'ativo':'' ?>">Fila Técnica</a>
        <a href="?aba=montagens" class="menu-link <?= $aba==='montagens'?'ativo':'' ?>">Montagem de Lotes</a>
        <a href="?aba=estoque" class="menu-link <?= $aba==='estoque'?'ativo':'' ?>">Estoque de Peças</a>
        <a href="?aba=vendas_produtos" class="menu-link <?= $aba==='vendas_produtos'?'ativo':'' ?>">Venda de Produtos</a>
        <a href="?aba=pos_venda" class="menu-link <?= $aba==='pos_venda'?'ativo':'' ?>">Pós-Venda</a>

        <div class="menu-titulo">Gestão</div>
        <a href="?aba=adm" class="menu-link <?= $aba==='adm'?'ativo':'' ?>">Administração</a>
    <?php else: ?>
        <div class="menu-titulo">Casa de Peças</div>
        <a href="?aba=estoque" class="menu-link ativo">Estoque Disponível</a>
    <?php endif; ?>

    <div style="margin-top:auto; padding-top:15px; border-top:1px solid rgba(255,255,255,0.15);">
        <a href="login.php" class="menu-link" style="color:#93c5fd; font-weight:700;">Trocar Setor</a>
    </div>
</aside>

<main class="conteudo">
    <div class="card" style="background:#16171a; color:#fff; border-top:4px solid #d90429;">
        <h2 style="margin:0; color:#fff;">G3 Motos — Gestão de Oficina</h2>
        <small style="color:#9ca3af;">Controle de recepção, fila técnica, montagem de lotes, peças e pós-venda</small>
    </div>

    <?php
    if ($perfil === 'casadepecas') {
        include 'aba_estoque.php';
    } else {
        if ($aba === 'vendedor') include 'aba_vendedor.php';
        elseif ($aba === 'mecanico') include 'aba_mecanico.php';
        elseif ($aba === 'montagens') include 'aba_montagens.php';
        elseif ($aba === 'estoque') include 'aba_estoque.php';
        elseif ($aba === 'vendas_produtos') include 'aba_vendas_produtos.php';
        elseif ($aba === 'pos_venda') include 'aba_pos_venda.php';
        elseif ($aba === 'adm') include 'aba_adm.php';
    }
    ?>
</main>

<script>
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js');
    }
</script>
</script>
    <?php include 'widget_gg.php'; ?>
</body>
</html>