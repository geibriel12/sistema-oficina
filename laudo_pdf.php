<?php
include 'conexao.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM ordens_servico WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$os = $stmt->get_result()->fetch_assoc();

if (!$os) {
    die("Ordem de serviço não encontrada.");
}

$cfg = $conn->query("SELECT * FROM config_oficina WHERE id = 1")->fetch_assoc();
$pecas = $conn->query("SELECT * FROM os_pecas_usadas WHERE os_id = $id");

$dataEntrada = date('d/m/Y', strtotime($os['data_entrada']));
$dataEntrega = date('d/m/Y');
$osNumero    = str_pad($os['id'], 6, '0', STR_PAD_LEFT);
$statusAtual = $os['status'] === 'Concluído' ? 'CONCLUÍDO / OK' : 'EM ATENDIMENTO';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Laudo Técnico - OS #<?= $osNumero ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #1f2937;
            background: #f3f4f6;
            padding: 20px;
            font-size: 12.5px;
            line-height: 1.45;
        }
        .folha {
            background: #ffffff;
            max-width: 820px;
            margin: 0 auto;
            padding: 36px 40px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        }
        .no-print {
            max-width: 820px;
            margin: 0 auto 14px auto;
            text-align: right;
        }
        .btn-print {
            background: #d90429;
            color: #fff;
            border: none;
            padding: 10px 18px;
            border-radius: 5px;
            font-weight: bold;
            cursor: pointer;
            font-size: 13px;
        }
        .cabecalho {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #d90429;
            padding-bottom: 14px;
            margin-bottom: 16px;
        }
        .logo-area {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .bloco-shineray {
            width: 155px;
            text-align: center;
        }
        .caixa-vermelha {
            background: #d90429;
            color: #fff;
            font-weight: 900;
            font-size: 18px;
            letter-spacing: 1px;
            padding: 10px 8px;
        }
        .sub-divinopolis {
            color: #374151;
            font-size: 11px;
            letter-spacing: 4px;
            font-weight: bold;
            margin-top: 4px;
        }
        .empresa-info h1 {
            color: #d90429;
            font-size: 14px;
            font-weight: 800;
            margin-bottom: 2px;
        }
        .empresa-info p {
            color: #4b5563;
            font-size: 11px;
            line-height: 1.4;
        }
        .laudo-meta {
            text-align: right;
        }
        .laudo-meta h2 {
            color: #d90429;
            font-size: 16px;
            font-weight: 800;
            margin-bottom: 3px;
        }
        .laudo-meta p {
            color: #4b5563;
            font-size: 11px;
            line-height: 1.45;
        }
        .faixa-titulo {
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
            text-align: center;
            font-weight: bold;
            font-size: 12px;
            color: #111827;
            padding: 8px;
            letter-spacing: 0.5px;
            margin-bottom: 16px;
            text-transform: uppercase;
        }
        .grid-dados {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 20px;
        }
        .box-dado {
            border: 1px solid #e5e7eb;
            border-left: 4px solid #d90429;
            padding: 10px 12px;
            background: #ffffff;
        }
        .box-dado.cinza {
            border-left-color: #6b7280;
        }
        .box-label {
            font-size: 10px;
            font-weight: bold;
            color: #6b7280;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .box-principal {
            font-size: 13px;
            font-weight: bold;
            color: #111827;
            margin-bottom: 2px;
        }
        .box-sub {
            font-size: 11.5px;
            color: #374151;
        }
        .secao-titulo {
            color: #d90429;
            font-size: 12.5px;
            font-weight: 800;
            text-transform: uppercase;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        .parecer-texto {
            color: #1f2937;
            font-size: 12px;
            line-height: 1.6;
            text-align: justify;
            margin-bottom: 18px;
        }
        .parecer-texto p {
            margin-bottom: 10px;
        }
        table.checklist {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
            font-size: 11.5px;
        }
        table.checklist th {
            background: #e5e7eb;
            color: #111827;
            text-align: left;
            padding: 8px 10px;
            font-size: 10.5px;
            text-transform: uppercase;
            border-bottom: 1px solid #d1d5db;
        }
        table.checklist td {
            padding: 8px 10px;
            border-bottom: 1px solid #e5e7eb;
            color: #1f2937;
        }
        .status-ok {
            color: #15803d;
            font-weight: bold;
            text-transform: uppercase;
        }
        .caixa-total {
            background: #f9fafb;
            border: 1px solid #d1d5db;
            border-right: 4px solid #d90429;
            padding: 10px 14px;
            text-align: right;
            margin-bottom: 18px;
        }
        .caixa-total span {
            font-size: 11.5px;
            color: #4b5563;
            text-transform: uppercase;
            font-weight: bold;
            margin-right: 10px;
        }
        .caixa-total strong {
            font-size: 15px;
            color: #111827;
        }
        .atestado-rodape {
            text-align: center;
            font-style: italic;
            color: #4b5563;
            font-size: 11.5px;
            margin: 18px 0 38px 0;
        }
        .assinaturas {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-top: 25px;
        }
        .assinatura-box {
            border-top: 1px solid #374151;
            padding-top: 6px;
            text-align: center;
            font-size: 11px;
            color: #374151;
        }
        .assinatura-box strong {
            display: block;
            color: #111827;
            font-size: 11.5px;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .folha { box-shadow: none; padding: 15px 20px; max-width: 100%; }
            .no-print { display: none; }
        }
    </style>
</head>
<body onload="window.print()">

<div class="no-print">
    <button class="btn-print" onclick="window.print()">🖨️ Salvar em PDF / Imprimir</button>
</div>

<div class="folha">
<!-- CABEÇALHO -->
    <div class="cabecalho">
        <div class="logo-area">
            <?php if (!empty($cfg['logo_path'])): ?>
                <img src="<?= $cfg['logo_path'] ?>" alt="Logo" style="max-height:68px;">
            <?php else: ?>
                <div class="bloco-shineray">
                    <div class="caixa-vermelha">SHINERAY</div>
                    <div class="sub-divinopolis">DIVINÓPOLIS</div>
                </div>
            <?php endif; ?>
            <div class="empresa-info">
                <h1>SHINERAY GRUPO LIMA MOTOS</h1>
                <p>
                    CNPJ: 53.197.043/0001-75<br>
                    Rua Espírito Santo, 307 - Centro - Divinópolis/MG
                </p>
            </div>
        </div>

        <div class="laudo-meta">
            <h2>LAUDO TÉCNICO</h2>
            <p>
                Entrada: <?= $dataEntrada ?> | Emissão: <?= $dataEntrega ?><br>
                Ref. OS: #<?= $osNumero ?>
            </p>
        </div>
    </div>

    <!-- TÍTULO CENTRAL -->
    <div class="faixa-titulo">
        LAUDO DE INSPEÇÃO, VERIFICAÇÃO TÉCNICA E MANUTENÇÃO
    </div>

    <!-- GRADE DE DADOS DO CLIENTE E MOTOCICLETA -->
    <div class="grid-dados">
        <div class="box-dado">
            <div class="box-label">Proprietário / Cliente</div>
            <div class="box-principal"><?= strtoupper(htmlspecialchars($os['cliente'])) ?></div>
            <div class="box-sub">Telefone: <?= !empty($os['telefone']) ? htmlspecialchars($os['telefone']) : 'Não informado' ?></div>
        </div>

        <div class="box-dado">
            <div class="box-label">Motocicleta</div>
            <div class="box-principal"><?= strtoupper(htmlspecialchars($os['modelo_moto'])) ?></div>
            <div class="box-sub">KM na Chegada: <?= !empty($os['km_chegada']) ? htmlspecialchars($os['km_chegada']) : 'Não informado' ?></div>
        </div>

        <div class="box-dado cinza">
            <div class="box-label">Identificação Técnica (Placa)</div>
            <div class="box-principal">Placa: <?= strtoupper(htmlspecialchars($os['chassi'])) ?></div>
            <div class="box-sub">Ordem de Serviço Nº #<?= $osNumero ?></div>
        </div>

        <div class="box-dado cinza">
            <div class="box-label">Controle de Atendimento</div>
            <div class="box-principal">Entrada na Oficina: <?= $dataEntrada ?></div>
            <div class="box-sub">Status Atual: <strong><?= htmlspecialchars($os['status']) ?></strong></div>
        </div>
    </div>

    <!-- PARECER TÉCNICO -->
    <div class="secao-titulo">Parecer Técnico da Oficina Autorizada</div>
    <div class="parecer-texto">
        <p>
            Declaramos, para os devidos fins, que a motocicleta <strong><?= strtoupper(htmlspecialchars($os['modelo_moto'])) ?></strong>
            (Placa <strong><?= strtoupper(htmlspecialchars($os['chassi'])) ?></strong>) deu entrada em nossa oficina técnica em Divinópolis/MG no dia
            <strong><?= $dataEntrada ?></strong> com a seguinte solicitação: <em>"<?= htmlspecialchars($os['demanda_vendedor']) ?>"</em>.
        </p>
        <?php if (!empty($os['laudo_mecanico'])): ?>
            <p><?= nl2br(htmlspecialchars($os['laudo_mecanico'])) ?></p>
        <?php else: ?>
            <p>A motocicleta encontra-se sob análise e execução técnica conforme protocolo padrão da oficina autorizada.</p>
        <?php endif; ?>
    </div>

    <!-- CHECKLIST DOS PROCEDIMENTOS -->
    <div class="secao-titulo">Checklist dos Procedimentos Executados</div>
    <table class="checklist">
        <thead>
            <tr>
                <th style="width:55%;">Descrição do Procedimento / Item</th>
                <th style="width:23%;">Tipo</th>
                <th style="width:22%;">Resultado / Status</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Recepção e diagnóstico inicial conforme solicitação (<?= htmlspecialchars($os['demanda_vendedor']) ?>)</td>
                <td>Diagnóstico Técnico</td>
                <td class="status-ok">REALIZADO / OK</td>
            </tr>
            <?php if (!empty($os['laudo_mecanico'])): ?>
            <tr>
                <td><?= htmlspecialchars($os['laudo_mecanico']) ?></td>
                <td>Serviço Técnico</td>
                <td class="status-ok"><?= $statusAtual ?></td>
            </tr>
            <?php endif; ?>

            <?php while ($p = $pecas->fetch_assoc()): ?>
            <tr>
                <td>Substituição / Aplicação: <?= $p['quantidade'] ?>x <?= htmlspecialchars($p['nome_peca']) ?></td>
                <td>Peça / Componente</td>
                <td class="status-ok">APLICADO / OK</td>
            </tr>
            <?php endwhile; ?>

            <tr>
                <td>Testes práticos e funcionais de partida, motor, elétrica e segurança</td>
                <td>Teste Final</td>
                <td class="status-ok"><?= $os['status'] === 'Concluído' ? 'PERFEITO ESTADO / OK' : 'PENDENTE' ?></td>
            </tr>
        </tbody>
    </table>

    <!-- VALOR TOTAL (SOMENTE TOTAL, SEM MOSTRAR MÃO DE OBRA) -->
    <div class="caixa-total">
        <span>Valor Total:</span>
        <strong><?= formatarRS($os['valor_servico']) ?></strong>
    </div>

    <div class="atestado-rodape">
        Atestamos que o veículo deu entrada em <?= $dataEntrada ?>, foi devidamente inspecionado e submetido aos procedimentos técnicos descritos acima.
    </div>

    <!-- ASSINATURAS -->
    <div class="assinaturas">
        <div class="assinatura-box">
            <strong>SHINERAY GRUPO LIMA MOTOS</strong>
            Responsável Técnico / Oficina Divinópolis
        </div>
        <div class="assinatura-box">
            <strong><?= strtoupper(htmlspecialchars($os['cliente'])) ?></strong>
            Assinatura do Cliente / Proprietário
        </div>
    </div>
</div>

</body>
</html>