<?php
include 'conexao.php';
if (!isset($_SESSION['perfil'])) {
    header("Location: login.php");
    exit;
}
$aba = $_GET['aba'] ?? 'vendas';
$anoFiltro = $_GET['ano'] ?? date('Y');
$mesNumFiltro = $_GET['mes_num'] ?? date('m');

if ($aba !== 'adm') {
    unset($_SESSION['adm_motos_liberado']);
}

$nomesMeses = [
    '01' => 'Janeiro', '02' => 'Fevereiro', '03' => 'Março', '04' => 'Abril',
    '05' => 'Maio', '06' => 'Junho', '07' => 'Julho', '08' => 'Agosto',
    '09' => 'Setembro', '10' => 'Outubro', '11' => 'Novembro', '12' => 'Dezembro'
];

if ($mesNumFiltro === 'todos') {
    $condicaoPeriodo = "mes_referencia LIKE '" . $conn->real_escape_string($anoFiltro) . "-%'";
    $textoPeriodo = "Ano Completo de " . $anoFiltro;
} else {
    $mesComp = $anoFiltro . '-' . str_pad($mesNumFiltro, 2, '0', STR_PAD_LEFT);
    $condicaoPeriodo = "mes_referencia = '" . $conn->real_escape_string($mesComp) . "'";
    $textoPeriodo = ($nomesMeses[$mesNumFiltro] ?? $mesNumFiltro) . " / " . $anoFiltro;
}

$queryPeriodoUrl = "&mes_num=" . urlencode($mesNumFiltro) . "&ano=" . urlencode($anoFiltro);

if (isset($_GET['ajax'])) {
    if ($aba === 'estoque') {
        include 'aba_estoque_motos.php';
    } elseif ($aba === 'adm') {
        include 'aba_adm_motos.php';
    } else {
        include 'aba_vendas_motos.php';
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>G3 MOTOS — Estoque & Vendas</title>
    <link rel="stylesheet" href="estilo.css">

    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#d90429">
    <link rel="apple-touch-icon" sizes="180x180" href="/icon-192.png">
    <meta name="apple-mobile-web-app-title" content="SISTEMA G3">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
</head>
<body class="fundo-animado">

<aside class="sidebar sidebar-loja">
    <div class="sidebar-topo">
        <div class="marca-g3">
            <span class="emblema">G3</span>
            <span>LOJA MOTOS</span>
        </div>
    </div>

    <div class="menu-titulo">Operação</div>
    <a href="loja.php?aba=vendas<?= $queryPeriodoUrl ?>" data-aba="vendas" class="menu-link <?= $aba==='vendas'?'ativo':'' ?>">Planilha de Vendas</a>
    <a href="loja.php?aba=estoque<?= $queryPeriodoUrl ?>" data-aba="estoque" class="menu-link <?= $aba==='estoque'?'ativo':'' ?>">Estoque</a>

    <div class="menu-titulo">Gestão</div>
    <a href="loja.php?aba=adm<?= $queryPeriodoUrl ?>" data-aba="adm" class="menu-link <?= $aba==='adm'?'ativo':'' ?>">Administração</a>

    <div style="margin-top:auto; padding-top:15px; border-top:1px solid rgba(255,255,255,0.15);">
        <a href="login.php" class="menu-link" style="color:#93c5fd; font-weight:700;">Trocar Setor</a>
    </div>
</aside>

<main class="conteudo">
    <div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; background:#16171a; color:#fff; border-top:4px solid #d90429;">
        <div>
            <h2 style="margin:0; color:#fff;">G3 Motos — Controle de Estoque e Vendas</h2>
            <small style="color:#9ca3af;">Período selecionado: <strong style="color:#fff;"><?= htmlspecialchars($textoPeriodo) ?></strong></small>
        </div>
        <form method="GET" action="loja.php" style="display:flex; align-items:center; gap:8px; margin:0; flex-wrap:wrap;">
            <input type="hidden" id="inputAbaAtual" name="aba" value="<?= htmlspecialchars($aba) ?>">

            <label style="margin:0; color:#fff; font-size:0.85em;">Mês:</label>
            <select name="mes_num" onchange="this.form.submit()" style="margin:0; padding:6px 10px; width:auto;">
                <option value="todos" <?= $mesNumFiltro==='todos'?'selected':'' ?>>Todos os Meses</option>
                <?php foreach ($nomesMeses as $num => $nome): ?>
                    <option value="<?= $num ?>" <?= $mesNumFiltro===$num?'selected':'' ?>><?= $nome ?></option>
                <?php endforeach; ?>
            </select>

            <label style="margin:0; color:#fff; font-size:0.85em;">Ano:</label>
            <select name="ano" onchange="this.form.submit()" style="margin:0; padding:6px 10px; width:auto;">
                <?php for ($y = 2024; $y <= 2030; $y++): ?>
                    <option value="<?= $y ?>" <?= (string)$anoFiltro===(string)$y?'selected':'' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </form>
    </div>

    <div id="areaDinamica" style="transition: opacity 0.25s ease;">
        <?php
        if ($aba === 'estoque') {
            include 'aba_estoque_motos.php';
        } elseif ($aba === 'adm') {
            include 'aba_adm_motos.php';
        } else {
            include 'aba_vendas_motos.php';
        }
        ?>
    </div>
</main>

<script>
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js');
}

document.querySelectorAll('.menu-link[data-aba]').forEach(link => {
    link.addEventListener('click', async function(e) {
        e.preventDefault();
        const url = this.getAttribute('href');
        const novaAba = this.getAttribute('data-aba');
        const area = document.getElementById('areaDinamica');

        document.querySelectorAll('.menu-link').forEach(l => l.classList.remove('ativo'));
        this.classList.add('ativo');
        document.getElementById('inputAbaAtual').value = novaAba;
        history.pushState(null, '', url);

        area.style.opacity = '0.35';

        try {
            const resp = await fetch(url + '&ajax=1');
            const html = await resp.text();
            area.innerHTML = html;

            area.querySelectorAll('script').forEach(oldScript => {
                const newScript = document.createElement('script');
                if (oldScript.src) {
                    newScript.src = oldScript.src;
                } else {
                    newScript.textContent = oldScript.textContent;
                }
                document.body.appendChild(newScript);
            });
        } catch (err) {
            window.location.href = url;
        } finally {
            area.style.opacity = '1';
        }
    });
});
</script>
    <?php include 'widget_gg.php'; ?>
</body>
</html>