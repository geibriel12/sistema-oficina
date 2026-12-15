<?php
// Garante coluna para cor individual do vendedor
$conn->query("ALTER TABLE vendas_motos ADD COLUMN IF NOT EXISTS cor_vendedor VARCHAR(20) DEFAULT 'cinza'");

// Atualização rápida apenas das cores (linha ou vendedor)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['atualizar_cores_venda'])) {
    $id          = (int)$_POST['id_venda'];
    $corLinha    = $_POST['cor_linha'] ?? 'branco';
    $corVendedor = $_POST['cor_vendedor'] ?? 'cinza';

    $stmt = $conn->prepare("UPDATE vendas_motos SET cor_linha = ?, cor_vendedor = ? WHERE id = ?");
    $stmt->bind_param("ssi", $corLinha, $corVendedor, $id);
    $stmt->execute();
}

// Indicadores do período selecionado
$resTot = $conn->query("SELECT COUNT(*) AS qtd FROM vendas_motos WHERE $condicaoPeriodo")->fetch_assoc();
$qtdEstoqueDisp = $conn->query("SELECT COUNT(*) AS c FROM estoque_motos WHERE status_estoque = 'Disponível'")->fetch_assoc()['c'] ?? 0;

// Condição acumulada (todos os meses anteriores até o período selecionado)
$condicaoAcumulada = ($mesNumFiltro === 'todos')
    ? "mes_referencia <= '" . $conn->real_escape_string($anoFiltro) . "-12'"
    : "mes_referencia <= '" . $conn->real_escape_string($anoFiltro . '-' . str_pad($mesNumFiltro, 2, '0', STR_PAD_LEFT)) . "'";

// Top 4 Regiões (Soma acumulada)
$resReg = $conn->query("SELECT regiao, COUNT(*) AS qtd FROM vendas_motos WHERE $condicaoAcumulada AND regiao != '' GROUP BY regiao ORDER BY qtd DESC LIMIT 4");
$dadosReg = [];
$maxReg = 1;
if ($resReg) {
    while ($r = $resReg->fetch_assoc()) {
        $q = (int)$r['qtd'];
        if ($q > $maxReg) $maxReg = $q;
        $dadosReg[] = ['nome' => $r['regiao'], 'qtd' => $q];
    }
}

// Top 4 Modelos (Soma acumulada)
$resMod = $conn->query("SELECT modelo_moto, COUNT(*) AS qtd FROM vendas_motos WHERE $condicaoAcumulada AND modelo_moto != '' GROUP BY modelo_moto ORDER BY qtd DESC LIMIT 4");
$dadosMod = [];
$maxMod = 1;
if ($resMod) {
    while ($m = $resMod->fetch_assoc()) {
        $q = (int)$m['qtd'];
        if ($q > $maxMod) $maxMod = $q;
        $dadosMod[] = ['nome' => $m['modelo_moto'], 'qtd' => $q];
    }
}

// Lista da planilha (somente leitura + cores + comprovante)
$vendasLista = $conn->query("SELECT id, data_venda, vendedor, modo_venda, chassi, modelo_moto, cliente, regiao, valor, valor_financiado, banco, forma_pagamento, moto_entrada, custo_emplacamento, custo_capacete, total, observacoes, cor_linha, cor_vendedor, comprovante FROM vendas_motos WHERE $condicaoPeriodo ORDER BY data_venda DESC, id DESC");

$coresBadgeVendedor = [
    'cinza'    => 'background:#e2e8f0; color:#1e293b;',
    'azul'     => 'background:#dbeafe; color:#1e40af;',
    'verde'    => 'background:#dcfce7; color:#166534;',
    'vermelho' => 'background:#fee2e2; color:#991b1b;',
    'roxo'     => 'background:#f3e8ff; color:#6b21a8;',
    'laranja'  => 'background:#ffedd5; color:#9a3412;',
    'rosa'     => 'background:#fce7f3; color:#9d174d;'
];
?>

<style>
.kpi-barra-fina {
    display: flex;
    gap: 10px;
    margin-bottom: 10px;
    flex-wrap: wrap;
}
.kpi-pilula {
    background: rgba(255, 255, 255, 0.96);
    border-radius: 6px;
    padding: 5px 12px;
    display: flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.15);
    border-left: 4px solid #10b981;
}
.kpi-pilula.azul { border-left-color: #2563eb; }
.kpi-pilula span { font-size: 0.75em; color: #475569; font-weight: 700; text-transform: uppercase; }
.kpi-pilula strong { font-size: 1em; color: #0f172a; }

.graficos-flutuantes {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 14px;
    margin-bottom: 12px;
}
.grafico-box {
    background: rgba(15, 23, 42, 0.45);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 10px;
    padding: 8px 14px;
}
.grafico-box h4 {
    margin: 0 0 6px;
    color: #f8fafc;
    font-size: 0.82em;
    font-weight: 600;
    display: flex;
    justify-content: space-between;
}
.grafico-box h4 span { color: #94a3b8; font-weight: 400; font-size: 0.9em; }
.chart-colunas {
    display: flex;
    align-items: flex-end;
    justify-content: space-around;
    height: 82px;
    padding-top: 16px;
    gap: 8px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.15);
}
.chart-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    flex: 1;
    max-width: 85px;
    height: 100%;
    justify-content: flex-end;
}
.chart-valor { color: #ffffff; font-size: 0.76em; font-weight: 700; margin-bottom: 2px; }
.chart-barra { width: 60%; min-height: 6px; border-radius: 5px 5px 0 0; transition: height 0.6s ease; }
.chart-rotulo {
    color: #cbd5e1;
    font-size: 0.68em;
    font-weight: 600;
    text-align: center;
    margin-top: 4px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 85px;
}

.card-planilha-destaque {
    background: #ffffff;
    border-radius: 10px;
    padding: 12px;
    box-shadow: 0 14px 36px rgba(0, 0, 0, 0.35);
    border-top: 4px solid #d90429;
}
table.tabela-leitura td {
    padding: 7px 10px;
    font-size: 0.9em;
    color: #1e293b;
}
.tag-vendedor {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 12px;
    font-weight: 700;
    font-size: 0.85em;
}
.select-cor-mini {
    padding: 2px 4px !important;
    min-width: 48px !important;
    font-size: 0.85em !important;
    border: 1px solid #cbd5e1 !important;
    border-radius: 4px;
    background: #fff !important;
    cursor: pointer;
}
@media (max-width: 850px) { .graficos-flutuantes { grid-template-columns: 1fr; } }
</style>

<!-- 1. CONTÊINERES SUPER COMPACTOS -->
<div class="kpi-barra-fina">
    <div class="kpi-pilula">
        <span>Motos Vendidas (<?= htmlspecialchars($textoPeriodo) ?>):</span>
        <strong style="color:#059669;"><?= (int)$resTot['qtd'] ?> unid.</strong>
    </div>

    <div class="kpi-pilula azul">
        <span>Estoque Disponível:</span>
        <strong style="color:#2563eb;"><?= (int)$qtdEstoqueDisp ?> motos</strong>
        <a href="loja.php?aba=estoque<?= $queryPeriodoUrl ?>" style="font-size:0.78em; color:#2563eb; font-weight:700; text-decoration:none; margin-left:4px;">Ver →</a>
    </div>
</div>

<!-- 2. GRÁFICOS FLUTUANTES (TOP 4 ACUMULADO DE TODOS OS MESES) -->
<?php
$coresReg = ['#3b82f6', '#06b6d4', '#6366f1', '#8b5cf6'];
$coresMod = ['#ef4444', '#f97316', '#f59e0b', '#10b981'];
?>
<div class="graficos-flutuantes">
    <div class="grafico-box">
        <h4>Top 4 Regiões <span>Soma acumulada</span></h4>
        <?php if (empty($dadosReg)): ?>
            <p style="color:#94a3b8; font-size:0.8em; text-align:center; padding:15px 0; margin:0;">Sem dados acumulados.</p>
        <?php else: ?>
            <div class="chart-colunas">
                <?php foreach ($dadosReg as $i => $item): 
                    $altura = round(($item['qtd'] / $maxReg) * 100);
                    $cor = $coresReg[$i % count($coresReg)];
                ?>
                <div class="chart-item" title="<?= htmlspecialchars($item['nome']) ?>: <?= $item['qtd'] ?>">
                    <span class="chart-valor"><?= $item['qtd'] ?></span>
                    <div class="chart-barra" style="height: <?= $altura ?>%; background: <?= $cor ?>;"></div>
                </div>
                <?php endforeach; ?>
            </div>
            <div style="display:flex; justify-content:space-around; gap:8px;">
                <?php foreach ($dadosReg as $item): ?>
                    <span class="chart-rotulo" title="<?= htmlspecialchars($item['nome']) ?>"><?= htmlspecialchars($item['nome']) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="grafico-box">
        <h4>Top 4 Modelos Mais Vendidos <span>Soma acumulada</span></h4>
        <?php if (empty($dadosMod)): ?>
            <p style="color:#94a3b8; font-size:0.8em; text-align:center; padding:15px 0; margin:0;">Sem dados acumulados.</p>
        <?php else: ?>
            <div class="chart-colunas">
                <?php foreach ($dadosMod as $i => $item): 
                    $altura = round(($item['qtd'] / $maxMod) * 100);
                    $cor = $coresMod[$i % count($coresMod)];
                ?>
                <div class="chart-item" title="<?= htmlspecialchars($item['nome']) ?>: <?= $item['qtd'] ?>">
                    <span class="chart-valor"><?= $item['qtd'] ?></span>
                    <div class="chart-barra" style="height: <?= $altura ?>%; background: <?= $cor ?>;"></div>
                </div>
                <?php endforeach; ?>
            </div>
            <div style="display:flex; justify-content:space-around; gap:8px;">
                <?php foreach ($dadosMod as $item): ?>
                    <span class="chart-rotulo" title="<?= htmlspecialchars($item['nome']) ?>"><?= htmlspecialchars($item['nome']) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<!-- 3. PLANILHA DE VENDAS (SOMENTE LEITURA + CORES + COMPROVANTES) -->
<div class="card-planilha-destaque">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:8px;">
        <div>
            <h3 style="margin:0; font-size:1.15em; color:#0f172a;">Planilha de Vendas (<?= htmlspecialchars($textoPeriodo) ?>)</h3>
            <small style="color:#64748b;">Visualização oficial. Para lançar ou alterar dados, acesse <strong>Administração</strong>.</small>
        </div>
        <div style="font-size:0.75em; display:flex; gap:6px; flex-wrap:wrap;">
            <span class="badge" style="background:#dcfce7; color:#166534;">Conferido</span>
            <span class="badge" style="background:#fef9c3; color:#854d0e;">Pendente</span>
            <span class="badge" style="background:#dbeafe; color:#1e40af;">Documentação</span>
            <span class="badge" style="background:#fee2e2; color:#991b1b;">Atenção</span>
        </div>
    </div>

    <div class="excel-wrap" style="max-height: 80vh; overflow-y: auto;">
        <table class="excel-table tabela-leitura">
            <thead style="position: sticky; top: 0; z-index: 5;">
                <tr>
                    <th>Linha</th>
                    <th>Data</th>
                    <th>Vendedor (Cor)</th>
                    <th>Modo</th>
                    <th>Chassi</th>
                    <th>Modelo</th>
                    <th>Cliente</th>
                    <th>Região</th>
                    <th>Valor</th>
                    <th>Financ.</th>
                    <th>Banco</th>
                    <th>Pagto</th>
                    <th>Moto Entrada</th>
                    <th>Emplac.</th>
                    <th>Capacete</th>
                    <th>Total</th>
                    <th>Observação</th>
                    <th>Comprovante</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$vendasLista || $vendasLista->num_rows === 0): ?>
                    <tr><td colspan="18" style="text-align:center; padding:24px; color:#6b7280;">Nenhuma venda registrada neste período.</td></tr>
                <?php else: ?>
                    <?php while ($v = $vendasLista->fetch_assoc()): 
                        $fid = "form_cor_" . $v['id'];
                        $classeCor = "cor-" . ($v['cor_linha'] ?: 'branco');
                        $corVendAtual = $v['cor_vendedor'] ?: 'cinza';
                        $estiloVend = $coresBadgeVendedor[$corVendAtual] ?? $coresBadgeVendedor['cinza'];
                        $comp = trim($v['comprovante'] ?? '');
                    ?>
                    <tr class="<?= $classeCor ?>">
                        <td>
                            <form id="<?= $fid ?>" method="POST" action="loja.php?aba=vendas<?= $queryPeriodoUrl ?>">
                                <input type="hidden" name="atualizar_cores_venda" value="1">
                                <input type="hidden" name="id_venda" value="<?= $v['id'] ?>">
                            </form>
                            <select form="<?= $fid ?>" name="cor_linha" class="select-cor-mini" onchange="this.form.submit()" title="Cor da linha">
                                <option value="branco" <?= $v['cor_linha']==='branco'?'selected':'' ?>>⬜</option>
                                <option value="verde" <?= $v['cor_linha']==='verde'?'selected':'' ?>>🟩</option>
                                <option value="amarelo" <?= $v['cor_linha']==='amarelo'?'selected':'' ?>>🟨</option>
                                <option value="azul" <?= $v['cor_linha']==='azul'?'selected':'' ?>>🟦</option>
                                <option value="vermelho" <?= $v['cor_linha']==='vermelho'?'selected':'' ?>>🟥</option>
                            </select>
                        </td>
                        <td><?= date('d/m/Y', strtotime($v['data_venda'])) ?></td>
                        <td>
                            <div style="display:flex; align-items:center; gap:6px;">
                                <span class="tag-vendedor" style="<?= $estiloVend ?>"><?= htmlspecialchars($v['vendedor']) ?></span>
                                <select form="<?= $fid ?>" name="cor_vendedor" class="select-cor-mini" onchange="this.form.submit()" title="Cor do vendedor">
                                    <option value="cinza" <?= $corVendAtual==='cinza'?'selected':'' ?>>⚪</option>
                                    <option value="azul" <?= $corVendAtual==='azul'?'selected':'' ?>>🔵</option>
                                    <option value="verde" <?= $corVendAtual==='verde'?'selected':'' ?>>🟢</option>
                                    <option value="vermelho" <?= $corVendAtual==='vermelho'?'selected':'' ?>>🔴</option>
                                    <option value="roxo" <?= $corVendAtual==='roxo'?'selected':'' ?>>🟣</option>
                                    <option value="laranja" <?= $corVendAtual==='laranja'?'selected':'' ?>>🟠</option>
                                    <option value="rosa" <?= $corVendAtual==='rosa'?'selected':'' ?>>🩷</option>
                                </select>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($v['modo_venda']) ?></td>
                        <td style="font-family:monospace; font-weight:600;"><?= htmlspecialchars($v['chassi']) ?></td>
                        <td><strong><?= htmlspecialchars($v['modelo_moto']) ?></strong></td>
                        <td><?= htmlspecialchars($v['cliente']) ?></td>
                        <td><?= htmlspecialchars($v['regiao']) ?></td>
                        <td><?= formatarRS($v['valor']) ?></td>
                        <td><?= formatarRS($v['valor_financiado']) ?></td>
                        <td><?= htmlspecialchars($v['banco']) ?></td>
                        <td><?= htmlspecialchars($v['forma_pagamento']) ?></td>
                        <td><?= htmlspecialchars($v['moto_entrada']) ?></td>
                        <td><?= formatarRS($v['custo_emplacamento']) ?></td>
                        <td><?= formatarRS($v['custo_capacete']) ?></td>
                        <td><strong><?= formatarRS($v['total']) ?></strong></td>
                        <td style="max-width:220px; overflow:hidden; text-overflow:ellipsis;" title="<?= htmlspecialchars($v['observacoes']) ?>"><?= htmlspecialchars($v['observacoes']) ?></td>
                        <td>
                            <?php if (!empty($comp) && strpos($comp, 'http') === 0): ?>
                                <a href="<?= htmlspecialchars($comp) ?>" target="_blank" class="btn btn-azul" style="padding:3px 8px; font-size:0.8em;">Ver Anexo</a>
                            <?php elseif (!empty($comp)): ?>
                                <a href="ver_anexo_moto.php?id=<?= $v['id'] ?>&tipo=comp" target="_blank" class="btn btn-azul" style="padding:3px 8px; font-size:0.8em;">Ver Anexo</a>
                            <?php else: ?>
                                <span style="color:#94a3b8; font-size:0.85em;">Sem anexo</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
