<?php
include 'conexao.php';
$id = (int)($_GET['id'] ?? 0);
$os = $conn->query("SELECT * FROM ordens_servico WHERE id = $id")->fetch_assoc();
$pecas = $conn->query("SELECT * FROM os_pecas_usadas WHERE os_id = $id");
if (!$os) die("Ordem de serviço não encontrada.");

$dataEntrada = date('d/m/Y', strtotime($os['data_entrada']));
$dataAtual   = date('d/m/Y');
$osNumero    = str_pad($os['id'], 6, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Laudo Técnico - OS #<?= $osNumero ?></title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Arial, Helvetica, sans-serif; }
        body {
            color: #1f2937;
            background: #f3f4f6;
            margin: 0;
            padding: 20px;
        }
        .folha-a4 {
            background: #ffffff;
            max-width: 820px;
            margin: 0 auto;
            padding: 36px 42px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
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
            padding: 10px 20px;
            border-radius: 4px;
            font-weight: 700;
            cursor: pointer;
            font-size: 0.9em;
        }
        .cabecalho {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2.5px solid #d90429;
            padding-bottom: 14px;
            margin-bottom: 14px;
        }
        .logo-esquerda {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .caixa-shineray {
            width: 155px;
            text-align: center;
        }
        .caixa-vermelha {
            background: #d90429;
            color: #ffffff;
            font-weight: 900;
            font-size: 1.25em;
            letter-spacing: 1px;
            padding: 10px 8px;
            border-radius: 3px;
        }
        .sub-cidade {
            font-size: 0.68em;
            font-weight: 800;
            color: #374151;
            letter-spacing: 3.5px;
            margin-top: 4px;
            border-bottom: 1.5px solid #d90429;
            padding-bottom: 2px;
        }
        .info-empresa {
            font-size: 0.78em;
            line-height: 1.45;
            color: #374151;
        }
        .info-empresa strong {
            font-size: 1.15em;
            color: #111827;
            display: block;
            margin-bottom: 2px;
        }
        .info-laudo-dir {
            text-align: right;
            font-size: 0.8em;
            line-height: 1.5;
            color: #374151;
        }
        .info-laudo-dir .titulo-vermelho {
            color: #d90429;
            font-weight: 900;
            font-size: 1.35em;
            letter-spacing: 0.5px;
        }
        .faixa-titulo {
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
            text-align: center;
            font-weight: 800;
            font-size: 0.82em;
            letter-spacing: 0.8px;
            color: #1f2937;
            padding: 7px 10px;
            margin-bottom: 16px;
            text-transform: uppercase;
        }
        .grade-dados {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 18px;
        }
        .box-dado {
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            padding: 9px 12px;
            font-size: 0.8em;
            line-height: 1.5;
        }
        .box-dado .label-box {
            font-size: 0.78em;
            font-weight: 700;
            color: #6b7280;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .box-dado .valor-destaque {
            font-weight: 800;
            font-size: 1.05em;
            color: #111827;
        }
        .secao-titulo {
            color: #d90429;
            font-weight: 800;
            font-size: 0.85em;
            text-transform: uppercase;
            border-bottom: 1.5px solid #e5e7eb;
            padding-bottom: 4px;
            margin: 16px 0 10px 0;
            letter-spacing: 0.4px;
        }
        .caixa-parecer {
            background: #f9fafb;
            border-left: 3.5px solid #d90429;
            padding: 14px 16px;
            font-size: 0.84em;
            line-height: 1.65;
            color: #1f2937;
            text-align: justify;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            font-size: 0.8em;
        }
        th {
            background: #f3f4f6;
            color: #374151;
            font-weight: 800;
            text-transform: uppercase;
            font-size: 0.85em;
            padding: 8px 10px;
            border-top: 1px solid #d1d5db;
            border-bottom: 1px solid #d1d5db;
            text-align: left;
        }
        td {
            padding: 8px 10px;
            border-bottom: 1px solid #e5e7eb;
            color: #1f2937;
        }
        .status-ok {
            font-weight: 800;
            color: #111827;
        }
        .atestado-rodape {
            text-align: center;
            font-style: italic;
            font-size: 0.8em;
            color: #4b5563;
            margin: 22px 0 42px 0;
        }
        .assinaturas {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
            margin-top: 30px;
            text-align: center;
            font-size: 0.78em;
        }
        .linha-assinatura {
            border-top: 1px solid #374151;
            padding-top: 6px;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .folha-a4 { box-shadow: none; padding: 15px 20px; max-width: 100%; }
            .no-print { display: none; }
        }
    </style>
</head><body onload="window.print()">

<div class="no-print">
    <button onclick="window.print()" class="btn-print">🖨️ Imprimir / Salvar PDF</button>
</div>

<div class="folha-a4">
    <div class="cabecalho">
        <div class="logo-esquerda">
            <div class="caixa-shineray">
                <div class="caixa-vermelha">SHINERAY</div>
                <div class="sub-cidade">DIVINÓPOLIS</div>
            </div>
            <div class="info-empresa">
                <strong>SHINERAY GRUPO LIMA MOTOS</strong>
                CNPJ: 53.197.043/0001-75<br>
                Rua Espírito Santo, 307 - Centro - Divinópolis/MG
            </div>
        </div>
        <div class="info-laudo-dir">
            <div class="titulo-vermelho">LAUDO TÉCNICO</div>
            Entrada: <?= $dataEntrada ?> | Emissão: <?= $dataAtual ?><br>
            Ref. OS Nº: <strong>#<?= $osNumero ?></strong>
        </div>
    </div>

    <div class="faixa-titulo">
        LAUDO DE INSPEÇÃO, VERIFICAÇÃO ELÉTRICA E MANUTENÇÃO TÉCNICA
    </div>

    <div class="grade-dados">
        <div class="box-dado">
            <div class="label-box">Proprietário / Cliente</div>
            <div class="valor-destaque"><?= mb_strtoupper(htmlspecialchars($os['cliente']), 'UTF-8') ?></div>
            Telefone: <?= htmlspecialchars($os['telefone'] ?: 'Não informado') ?>
        </div>

        <div class="box-dado">
            <div class="label-box">Motocicleta</div>
            <div class="valor-destaque"><?= mb_strtoupper(htmlspecialchars($os['modelo_moto']), 'UTF-8') ?></div>
            Quilometragem (KM): <?= htmlspecialchars($os['km_chegada'] ?: 'Não informada') ?>
        </div>

        <div class="box-dado">
            <div class="label-box">Identificação Técnica (Chassi)</div>
            Chassi: <strong><?= mb_strtoupper(htmlspecialchars($os['chassi']), 'UTF-8') ?></strong><br>
            Solicitação Inicial: <?= htmlspecialchars($os['demanda_vendedor'] ?: 'Não informada') ?>
        </div>

        <div class="box-dado">
            <div class="label-box">Controle de Atendimento e Valores</div>
            Entrada na Oficina: <strong><?= $dataEntrada ?></strong> | Status: <strong><?= htmlspecialchars($os['status']) ?></strong><br>
            Valor Total do Serviço: <strong><?= formatarRS($os['valor_servico']) ?></strong>
        </div>
    </div>

    <div class="secao-titulo">Parecer Técnico da Oficina Autorizada</div>
    <div class="caixa-parecer">
        <p style="margin-top:0;">
            Declaramos, para os devidos fins, que a motocicleta <strong><?= mb_strtoupper(htmlspecialchars($os['modelo_moto']), 'UTF-8') ?></strong>
            (Chassi <strong><?= mb_strtoupper(htmlspecialchars($os['chassi']), 'UTF-8') ?></strong>) deu entrada em nossa oficina técnica em
            Divinópolis/MG no dia <strong><?= $dataEntrada ?></strong>.
        </p>

        <?php if (!empty(trim($os['laudo_mecanico']))): ?>
            <p style="margin-bottom:0;">
                <?= nl2br(htmlspecialchars($os['laudo_mecanico'])) ?>
            </p>
        <?php endif; ?>
    </div>

    <?php
    $temDemanda = !empty(trim($os['demanda_vendedor']));
    $temLaudo   = !empty(trim($os['laudo_mecanico']));
    $temPecas   = ($pecas && $pecas->num_rows > 0);
    $temExtra   = !empty(trim($os['desc_gasto_excedente']));
    $temAlgo    = ($temDemanda || $temLaudo || $temPecas || $temExtra);
    ?>

    <div class="secao-titulo">Checklist dos Procedimentos e Peças Aplicadas</div>
    <table>
        <thead>
            <tr>
                <th>Descrição do Procedimento / Peça</th>
                <th>Tipo</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$temAlgo): ?>
                <tr>
                    <td colspan="3" style="text-align:center; color:#6b7280;">Nenhum procedimento ou peça registrada na ficha até o momento.</td>
                </tr>
            <?php else: ?>
                <?php if ($temDemanda): ?>
                <tr>
                    <td><?= htmlspecialchars($os['demanda_vendedor']) ?></td>
                    <td>Solicitação Inicial</td>
                    <td class="status-ok"><?= $os['status'] === 'Concluído' ? 'CONCLUÍDO / OK' : 'EM ANDAMENTO' ?></td>
                </tr>
                <?php endif; ?>

                <?php if ($temLaudo): ?>
                <tr>
                    <td><?= htmlspecialchars($os['laudo_mecanico']) ?></td>
                    <td>Serviço Técnico Executado</td>
                    <td class="status-ok"><?= $os['status'] === 'Concluído' ? 'CONCLUÍDO / OK' : 'EM ANDAMENTO' ?></td>
                </tr>
                <?php endif; ?>

                <?php if ($temPecas): while ($p = $pecas->fetch_assoc()): ?>
                <tr>
                    <td><?= $p['quantidade'] ?>x <?= htmlspecialchars($p['nome_peca']) ?></td>
                    <td>Peça Aplicada</td>
                    <td class="status-ok">APLICADO / OK</td>
                </tr>
                <?php endwhile; endif; ?>

                <?php if ($temExtra): ?>
                <tr>
                    <td><?= htmlspecialchars($os['desc_gasto_excedente']) ?></td>
                    <td>Serviço / Item Extra</td>
                    <td class="status-ok">REGULARIZADO / OK</td>
                </tr>
                <?php endif; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="atestado-rodape">
        Atestamos que o veículo deu entrada em <?= $dataEntrada ?>, foi devidamente avaliado e encontra-se registrado sob a Ordem de Serviço #<?= $osNumero ?>.
    </div>

    <div class="assinaturas">
        <div class="linha-assinatura">
            <strong>SHINERAY GRUPO LIMA MOTOS</strong><br>
            Responsável Técnico / Oficina Divinópolis
        </div>
        <div class="linha-assinatura">
            <strong><?= mb_strtoupper(htmlspecialchars($os['cliente']), 'UTF-8') ?></strong><br>
            Assinatura do Cliente
        </div>
    </div>
</div>

</body>
</html>