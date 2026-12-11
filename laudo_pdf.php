 <?php
include 'conexao.php';
$id = (int)($_GET['id'] ?? 0);
$os = $conn->query("SELECT * FROM ordens_servico WHERE id = $id")->fetch_assoc();
$cfg = $conn->query("SELECT * FROM config_oficina WHERE id = 1")->fetch_assoc();
$pecas = $conn->query("SELECT * FROM os_pecas_usadas WHERE os_id = $id");
if (!$os) die("Ordem de serviço não encontrada.");

$valPecas = (float)$os['gasto_excedente'];
$valMaoObra = is_numeric($os['desc_gasto_excedente']) ? (float)$os['desc_gasto_excedente'] : max(0, (float)$os['valor_servico'] - $valPecas);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Laudo Técnico - OS #<?= $os['id'] ?></title>
    <style>
        body { font-family: Arial, sans-serif; color: #222; padding: 30px; max-width: 800px; margin: 0 auto; }
        .topo { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #000; padding-bottom: 15px; margin-bottom: 20px; }
        .topo img { max-height: 85px; }
        .bloco { border: 1px solid #ccc; padding: 15px; border-radius: 6px; margin-bottom: 15px; line-height: 1.6; }
        .titulo-bloco { font-weight: bold; background: #eee; padding: 6px 10px; margin: -15px -15px 10px -15px; border-bottom: 1px solid #ccc; }
        .total { text-align: right; font-size: 1.25em; font-weight: bold; margin-top: 20px; line-height: 1.6; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">

<div class="no-print" style="margin-bottom:15px; text-align:right;">
    <button onclick="window.print()" style="padding:10px 20px; background:#20bf6b; color:#fff; border:none; border-radius:5px; cursor:pointer; font-weight:bold;">🖨️ Salvar em PDF / Imprimir</button>
</div>

<div class="topo">
    <div>
        <?php if($cfg['logo_path']): ?>
            <img src="<?= $cfg['logo_path'] ?>" alt="Logo">
        <?php else: ?>
            <h2><?= htmlspecialchars($cfg['nome_oficina']) ?></h2>
        <?php endif; ?>
    </div>
    <div style="text-align:right;">
        <strong>LAUDO TÉCNICO E ORDEM DE SERVIÇO</strong><br>
        OS Nº: <strong>#<?= str_pad($os['id'], 4, '0', STR_PAD_LEFT) ?></strong><br>
        Data de Entrada: <?= date('d/m/Y H:i', strtotime($os['data_entrada'])) ?>
    </div>
</div>

<div class="bloco">
    <div class="titulo-bloco">DADOS DO CLIENTE E DA MOTOCICLETA</div>
    <strong>Cliente:</strong> <?= htmlspecialchars($os['cliente']) ?> &nbsp;|&nbsp; <strong>Telefone:</strong> <?= htmlspecialchars($os['telefone']) ?><br>
    <strong>Modelo da Moto:</strong> <?= htmlspecialchars($os['modelo_moto']) ?><br>
    <strong>Placa da Moto:</strong> <span style="font-size:1.15em; letter-spacing:1px;"><?= htmlspecialchars($os['chassi']) ?></span><br>
    <strong>Quilometragem na Chegada (KM):</strong> <?= htmlspecialchars($os['km_chegada']) ?>
</div>

<div class="bloco">
    <div class="titulo-bloco">RELATO INICIAL / SOLICITAÇÃO</div>
    <?= nl2br(htmlspecialchars($os['demanda_vendedor'])) ?>
</div>

<div class="bloco">
    <div class="titulo-bloco">LAUDO TÉCNICO E SERVIÇOS REALIZADOS</div>
    <?= $os['laudo_mecanico'] ? nl2br(htmlspecialchars($os['laudo_mecanico'])) : '<em>Serviço em andamento.</em>' ?>
    
    <?php if($pecas->num_rows > 0): ?>
        <p style="margin-top:15px;"><strong>Peças Utilizadas do Estoque:</strong></p>
        <ul>
            <?php while($p = $pecas->fetch_assoc()): ?>
                <li><?= $p['quantidade'] ?>x <?= htmlspecialchars($p['nome_peca']) ?></li>
            <?php endwhile; ?>
        </ul>
    <?php endif; ?>
</div>

<div class="total">
    Valor das Peças: <?= formatarRS($valPecas) ?> &nbsp;|&nbsp;
    Mão de Obra: <?= formatarRS($valMaoObra) ?><br>
    Valor Total do Serviço: <?= formatarRS($os['valor_servico']) ?>
</div>

<p style="margin-top:50px; text-align:center; font-size:0.85em; color:#555;">
    ___________________________________________________________<br>
    <?= htmlspecialchars($cfg['nome_oficina']) ?> — Assinatura do Responsável
</p>

</body>
</html>