<?php
include 'conexao.php';

if (!isset($_SESSION['perfil'])) {
    header("Location: login.php");
    exit;
}

$perfil = $_SESSION['perfil'];
$aba = $_GET['aba'] ?? ($perfil === 'casadepecas' ? 'estoque' : 'vendedor');

// Bloqueia o Adm automaticamente sempre que sair para outra aba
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
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-topo">
        <div class="marca-g3">
            <img src="/icon-192.png" alt="G3" style="width:34px; height:34px; border-radius:6px;">
            <span>SISTEMA G3</span>
        </div>
    </div>

    <?php if ($perfil === 'oficina'): ?>
        <div class="menu-titulo">Operação</div>
        <a href="?aba=vendedor" class="menu-link <?= $aba==='vendedor'?'ativo':'' ?>">Lançar Clientes</a>
        <a href="?aba=mecanico" class="menu-link <?= $aba==='mecanico'?'ativo':'' ?>">Fila Técnica</a>
        <a href="?aba=montagens" class="menu-link <?= $aba==='montagens'?'ativo':'' ?>">Montagens</a>
        <a href="?aba=estoque" class="menu-link <?= $aba==='estoque'?'ativo':'' ?>">Estoque</a>

        <div class="menu-titulo">Gestão</div>
        <a href="?aba=adm" class="menu-link <?= $aba==='adm'?'ativo':'' ?>">Adm</a>
    <?php else: ?>
        <div class="menu-titulo">Casa de Peças</div>
        <a href="?aba=estoque" class="menu-link ativo">Estoque Disponível</a>
    <?php endif; ?>

    <div style="margin-top:auto;">
        <button type="button" id="btnInstalarSidebar" class="menu-link" style="display:none; width:100%; background:#24262b; color:#fff; border:1px solid #d90429; margin-bottom:8px; text-align:left;">
            📲 Instalar App
        </button>
        <a href="logout.php" class="menu-link" style="color:#f87171;">Encerrar Sessão</a>
    </div>
</aside>

<main class="conteudo">
    <?php
    if ($perfil === 'casadepecas') {
        include 'aba_estoque.php';
    } else {
        if ($aba === 'vendedor') include 'aba_vendedor.php';
        elseif ($aba === 'mecanico') include 'aba_mecanico.php';
        elseif ($aba === 'montagens') include 'aba_montagens.php';
        elseif ($aba === 'estoque') include 'aba_estoque.php';
        elseif ($aba === 'adm') include 'aba_adm.php';
    }
    ?>
</main>

<script>
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js');
  }

  let deferredPrompt;
  const btnInstalar = document.getElementById('btnInstalarSidebar');

  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    btnInstalar.style.display = 'flex';
  });

  btnInstalar.addEventListener('click', async () => {
    if (!deferredPrompt) return;
    deferredPrompt.prompt();
    const { outcome } = await deferredPrompt.userChoice;
    if (outcome === 'accepted') {
      btnInstalar.style.display = 'none';
    }
    deferredPrompt = null;
  });
</script>
</body>
</html>
 