<?php
include 'conexao.php';

if (!isset($_SESSION['perfil'])) {
    header("Location: login.php");
    exit;
}

$perfil = $_SESSION['perfil'];
$aba = $_GET['aba'] ?? ($perfil === 'casadepecas' ? 'estoque' : 'vendedor');

if ($aba !== 'adm') {
    unset($_SESSION['adm_liberado']);
}

$cfg = $conn->query("SELECT * FROM config_oficina WHERE id = 1")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SISTEMA G3</title>
    <link rel="stylesheet" href="estilo.css">

    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#d90429">
    <link rel="apple-touch-icon" href="/icon-192.png">
    <meta name="apple-mobile-web-app-title" content="SISTEMA G3">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-topo">
        <div class="marca-g3">
            <span class="emblema">G3</span>
            <span>SISTEMA G3</span>
        </div>
    </div>

    <?php if ($perfil === 'oficina'): ?>
        <div class="menu-titulo">Operação</div>
        <a href="?aba=vendedor" class="menu-link <?= $aba==='vendedor'?'ativo':'' ?>">Lançar Clientes</a>
        <a href="?aba=mecanico" class="menu-link <?= $aba==='mecanico'?'ativo':'' ?>">Fila Técnica</a>
        <a href="?aba=montagens" class="menu-link <?= $aba==='montagens'?'ativo':'' ?>">Montagens</a>
        <a href="?aba=vendas_produtos" class="menu-link <?= $aba==='vendas_produtos'?'ativo':'' ?>">Vender Produtos</a>
        <a href="?aba=estoque" class="menu-link <?= $aba==='estoque'?'ativo':'' ?>">Estoque</a>

        <div class="menu-titulo">Gestão</div>
        <a href="?aba=adm" class="menu-link <?= $aba==='adm'?'ativo':'' ?>">Adm</a>
    <?php else: ?>
        <div class="menu-titulo">Casa de Peças</div>
        <a href="?aba=estoque" class="menu-link <?= $aba==='estoque'?'ativo':'' ?>">Estoque Disponível</a>
        <a href="?aba=vendas_produtos" class="menu-link <?= $aba==='vendas_produtos'?'ativo':'' ?>">Vender Produtos</a>
    <?php endif; ?>

    <a href="logout.php" class="menu-link" style="margin-top:auto; color:#f87171;">Encerrar Sessão</a>
</aside>

<main class="conteudo">
    <?php
    if ($perfil === 'casadepecas') {
        if ($aba === 'vendas_produtos') include 'aba_vendas_produtos.php';
        else include 'aba_estoque.php';
    } else {
        if ($aba === 'vendedor') include 'aba_vendedor.php';
        elseif ($aba === 'mecanico') include 'aba_mecanico.php';
        elseif ($aba === 'montagens') include 'aba_montagens.php';
        elseif ($aba === 'vendas_produtos') include 'aba_vendas_produtos.php';
        elseif ($aba === 'estoque') include 'aba_estoque.php';
        elseif ($aba === 'adm') include 'aba_adm.php';
    }
    ?>
</main>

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