<?php
$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_linha_excel'])) {
    $id        = (int)$_POST['id_venda'];
    $dataVenda = $_POST['data_venda'];
    $vendedor  = trim($_POST['vendedor']);
    $modo      = $_POST['modo_venda'];
    $chassi    = strtoupper(trim($_POST['chassi']));
    $modelo    = strtoupper(trim($_POST['modelo_moto']));
    $cliente   = trim($_POST['cliente']);
    $regiao    = trim($_POST['regiao']);
    $valor     = (float)str_replace(',', '.', $_POST['valor']);
    $financ    = (float)str_replace(',', '.', $_POST['valor_financiado']);
    $banco     = $_POST['banco'];
    $pagto     = $_POST['forma_pagamento'];
    $entrada   = trim($_POST['moto_entrada']);
    $custoEmp  = (float)str_replace(',', '.', $_POST['custo_emplacamento']);
    $custoCap  = (float)str_replace(',', '.', $_POST['custo_capacete']);
    $total     = (float)str_replace(',', '.', $_POST['total']);
    $obs       = trim($_POST['observacoes']);
    $corLinha  = $_POST['cor_linha'];
    $mesRef    = date('Y-m', strtotime($dataVenda));

    $stmt = $conn->prepare("UPDATE vendas_motos SET 
        data_venda=?, vendedor=?, modo_venda=?, chassi=?, modelo_moto=?, cliente=?, regiao=?, 
        valor=?, valor_financiado=?, banco=?, forma_pagamento=?, moto_entrada=?, 
        custo_emplacamento=?, custo_capacete=?, total=?, observacoes=?, cor_linha=?, mes_referencia=? 
        WHERE id=?");
    $stmt->bind_param(
        "sssssssddsssdddsssi",
        $dataVenda, $vendedor, $modo, $chassi, $modelo, $cliente, $regiao,
        $valor, $financ, $banco, $pagto, $entrada, $custoEmp, $custoCap, $total, $obs, $corLinha, $mesRef, $id
    );
    $stmt->execute();
    $msg = "Linha atualizada na planilha!";
}

if (isset($_GET['excluir_venda'])) {
    $conn->query("DELETE FROM vendas_motos WHERE id = " . (int)$_GET['excluir_venda']);
    $msg = "Venda removida da planilha.";
}

$resTot = $conn->query("SELECT COUNT(*) AS qtd FROM vendas_motos WHERE $condicaoPeriodo")->fetch_assoc();
$qtdEstoqueDisp = $conn->query("SELECT COUNT(*) AS c FROM estoque_motos WHERE status_estoque = 'Disponível'")->fetch_assoc()['c'] ?? 0;

$resReg = $conn->query("SELECT regiao, COUNT(*) AS qtd FROM vendas_motos WHERE $condicaoPeriodo AND regiao != '' GROUP BY regiao ORDER BY qtd DESC LIMIT 5");
$dadosReg = [];
$maxReg = 1;
if ($resReg) {
    while ($r = $resReg->fetch_assoc()) {
        $q = (int)$r['qtd'];
        if ($q > $maxReg) $maxReg = $q;
        $dadosReg[] = ['nome' => $r['regiao'], 'qtd' => $q];
    }
}

$resMod = $conn->query("SELECT modelo_moto, COUNT(*) AS qtd FROM vendas_motos WHERE $condicaoPeriodo AND modelo_moto != '' GROUP BY modelo_moto ORDER BY qtd DESC LIMIT 5");
$dadosMod = [];
$maxMod = 1;
if ($resMod) {
    while ($m = $resMod->fetch_assoc()) {
        $q = (int)$m['qtd'];
        if ($q > $maxMod) $maxMod = $q;
        $dadosMod[] = ['nome' => $m['modelo_moto'], 'qtd' => $q];
    }
}

$vendasLista = $conn->query("SELECT id, data_venda, vendedor, modo_venda, chassi, modelo_moto, cliente, regiao, valor, valor_financiado, banco, forma_pagamento, moto_entrada, custo_emplacamento, custo_capacete, total, observacoes, cor_linha, (LENGTH(comprovante) > 0) AS tem_comp FROM vendas_motos WHERE $condicaoPeriodo ORDER BY data_venda DESC, id DESC");
?>

<style>
/* MINI PÍLULAS ULTRA-COMPACTAS NO TOPO */
.kpi-barra-fina {
    display: flex;
    gap: 12px;
    margin-bottom: 12px;
    flex-wrap: wrap;
}
.kpi-pilula {
    background: rgba(255, 255, 255, 0.96);
    border-radius: 6px;
    padding: 6px 14px;
    display: flex;
    align-items: center;
    gap: 10px;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.15);
    border-left: 4px solid #10b981;
}
.kpi-pilula.azul { border-left-color: #2563eb; }
.kpi-pilula span { font-size: 0.78em; color: #475569; font-weight: 700; text-transform: uppercase; }
.kpi-pilula strong { font-size: 1.05em; color: #0f172a; }

/* GRÁFICOS FLUTUANTES NATIVOS (SEM DEPENDÊNCIA EXTERNA) */
.graficos-flutuantes {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
    margin-bottom: 14px;
}
.grafico-box {
    background: rgba(15, 23, 42, 0.45);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 10px;
    padding: 10px 16px;
}
.grafico-box h4 {
    margin: 0 0 8px;
    color: #f8fafc;
    font-size: 0.85em;
    font-weight: 600;
    letter-spacing: 0.3px;
}
.chart-colunas {
    display: flex;
    align-items: flex-end;
    justify-content: space-around;
    height: 95px;
    padding-top: 18px;
    gap: 8px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.15);
}
.chart-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    flex: 1;
    max-width: 75px;
    height: 100%;
    justify-content: flex-end;
}
.chart-valor {
    color: #ffffff;
    font-size: 0.78em;
    font-weight: 700;
    margin-bottom: 3px;
}
.chart-barra {
    width: 65%;
    min-height: 6px;
    border-radius: 5px 5px 0 0;
    transition: height 0.6s ease;
}
.chart-rotulo {
    color: #cbd5e1;
    font-size: 0.68em;
    font-weight: 600;
    text-align: center;
    margin-top: 4px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 75px;
}

/* PLANILHA COM MÁXIMO ESPAÇO NA TELA */
.card-planilha-destaque {
    background: #ffffff;
    border-radius: 10px;
    padding: 14px;
    box-shadow: 0 14px 36px rgba(0, 0, 0, 0.35);
    border-top: 4px solid #d90429;
}

@media (max-width: 850px) {
    .graficos-flutuantes { grid-template-columns: 1fr; }
}
</style>

<?php if ($msg): ?><div class="badge bg-concluido" style="padding:8px 12px; margin-bottom:10px; display:block;"><?= $msg ?></div><?php endif; ?>

<!-- 1. CONTÊINERES SUPER COMPACTOS (SEM FATURAMENTO) -->
<div class="kpi-barra-fina">
    <div class="kpi-pilula">
        <span>Motos Vendidas:</span>
        <strong style="color:#059669;"><?= (int)$resTot['qtd'] ?> unid.</strong>
    </div>

    <div class="kpi-pilula azul">
        <span>Estoque Disponível:</span>
        <strong style="color:#2563eb;"><?= (int)$qtdEstoqueDisp ?> motos</strong>
        <a href="loja.php?aba=estoque<?= $queryPeriodoUrl ?>" style="font-size:0.78em; color:#2563eb; font-weight:700; text-decoration:none; margin-left:4px;">Ver →</a>
    </div>
</div>

<!-- 2. GRÁFICOS FLUTUANTES NATIVOS -->
<?php
$coresReg = ['#3b82f6', '#06b6d4', '#6366f1', '#8b5cf6', '#ec4899'];
$coresMod = ['#ef4444', '#f97316', '#f59e0b', '#10b981', '#14b8a6'];
?>
<div class="graficos-flutuantes">
    <div class="grafico-box">
        <h4>Regiões que Mais Venderam</h4>
        <?php if (empty($dadosReg)): ?>
            <p style="color:#94a3b8; font-size:0.8em; text-align:center; padding:18px 0; margin:0;">Sem vendas registradas neste período.</p>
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
        <h4>Modelos Mais Vendidos</h4>
        <?php if (empty($dadosMod)): ?>
            <p style="color:#94a3b8; font-size:0.8em; text-align:center; padding:18px 0; margin:0;">Sem vendas registradas neste período.</p>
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
<!-- 3. PLANILHA DE VENDAS AMPLIADA -->
<div class="card-planilha-destaque">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
        <div>
            <h3 style="margin:0; font-size:1.15em; color:#0f172a;">Planilha de Vendas (<?= htmlspecialchars($textoPeriodo) ?>)</h3>
        </div>
        <div style="font-size:0.75em; display:flex; gap:6px; flex-wrap:wrap;">
            <span class="badge" style="background:#dcfce7; color:#166534;">Conferido</span>
            <span class="badge" style="background:#fef9c3; color:#854d0e;">Pendente</span>
            <span class="badge" style="background:#dbeafe; color:#1e40af;">Documentação</span>
            <span class="badge" style="background:#fee2e2; color:#991b1b;">Atenção</span>
        </div>
    </div>

    <div class="excel-wrap" style="max-height: 75vh; overflow-y: auto;">
        <table class="excel-table">
            <thead style="position: sticky; top: 0; z-index: 5;">
                <tr>
                    <th>Cor</th>
                    <th>Data</th>
                    <th>Vendedor</th>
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
                    <th>Anexo</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$vendasLista || $vendasLista->num_rows === 0): ?>
                    <tr><td colspan="19" style="text-align:center; padding:24px; color:#6b7280;">Nenhuma venda lançada neste período.</td></tr>
                <?php else: ?>
                    <?php while ($v = $vendasLista->fetch_assoc()): 
                        $fid = "form_v_" . $v['id'];
                        $classeCor = "cor-" . ($v['cor_linha'] ?: 'branco');
                    ?>
                    <tr class="<?= $classeCor ?>">
                        <td>
                            <form id="<?= $fid ?>" method="POST" action="loja.php?aba=vendas<?= $queryPeriodoUrl ?>">
                                <input type="hidden" name="salvar_linha_excel" value="1">
                                <input type="hidden" name="id_venda" value="<?= $v['id'] ?>">
                            </form>
                            <select form="<?= $fid ?>" name="cor_linha" onchange="this.closest('tr').className='cor-'+this.value" style="min-width:65px;">
                                <option value="branco" <?= $v['cor_linha']==='branco'?'selected':'' ?>>⬜</option>
                                <option value="verde" <?= $v['cor_linha']==='verde'?'selected':'' ?>>🟩</option>
                                <option value="amarelo" <?= $v['cor_linha']==='amarelo'?'selected':'' ?>>🟨</option>
                                <option value="azul" <?= $v['cor_linha']==='azul'?'selected':'' ?>>🟦</option>
                                <option value="vermelho" <?= $v['cor_linha']==='vermelho'?'selected':'' ?>>🟥</option>
                            </select>
                        </td>
                        <td><input form="<?= $fid ?>" type="date" name="data_venda" value="<?= $v['data_venda'] ?>" style="min-width:120px;"></td>
                        <td><input form="<?= $fid ?>" type="text" name="vendedor" value="<?= htmlspecialchars($v['vendedor']) ?>"></td>
                        <td>
                            <select form="<?= $fid ?>" name="modo_venda">
                                <option value="Presencial" <?= $v['modo_venda']==='Presencial'?'selected':'' ?>>Presencial</option>
                                <option value="On-line" <?= $v['modo_venda']==='On-line'?'selected':'' ?>>On-line</option>
                            </select>
                        </td>
                        <td><input form="<?= $fid ?>" type="text" name="chassi" value="<?= htmlspecialchars($v['chassi']) ?>" style="min-width:140px;"></td>
                        <td><input form="<?= $fid ?>" type="text" name="modelo_moto" value="<?= htmlspecialchars($v['modelo_moto']) ?>"></td>
                        <td><input form="<?= $fid ?>" type="text" name="cliente" value="<?= htmlspecialchars($v['cliente']) ?>" style="min-width:130px;"></td>
                        <td><input form="<?= $fid ?>" type="text" name="regiao" value="<?= htmlspecialchars($v['regiao']) ?>"></td>
                        <td><input form="<?= $fid ?>" type="number" step="0.01" name="valor" value="<?= number_format((float)$v['valor'], 2, '.', '') ?>" style="min-width:85px;"></td>
                        <td><input form="<?= $fid ?>" type="number" step="0.01" name="valor_financiado" value="<?= number_format((float)$v['valor_financiado'], 2, '.', '') ?>" style="min-width:85px;"></td>
                        <td>
                            <select form="<?= $fid ?>" name="banco" style="min-width:105px;">
                                <?php foreach(['À Vista / Sem Banco', 'Pan', 'Motrix', 'BV', 'Santander', 'Bradesco', 'Altis', 'Fontecred', 'C6'] as $b): ?>
                                    <option value="<?= $b ?>" <?= $v['banco']===$b?'selected':'' ?>><?= $b ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <select form="<?= $fid ?>" name="forma_pagamento" style="min-width:105px;">
                                <?php foreach(['Pix', 'Dinheiro', 'Cartão', 'Carta de Crédito', 'Financiamento + Entrada'] as $fp): ?>
                                    <option value="<?= $fp ?>" <?= $v['forma_pagamento']===$fp?'selected':'' ?>><?= $fp ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input form="<?= $fid ?>" type="text" name="moto_entrada" value="<?= htmlspecialchars($v['moto_entrada']) ?>"></td>
                        <td><input form="<?= $fid ?>" type="number" step="0.01" name="custo_emplacamento" value="<?= number_format((float)$v['custo_emplacamento'], 2, '.', '') ?>" style="min-width:75px;"></td>
                        <td><input form="<?= $fid ?>" type="number" step="0.01" name="custo_capacete" value="<?= number_format((float)$v['custo_capacete'], 2, '.', '') ?>" style="min-width:75px;"></td>
                        <td><input form="<?= $fid ?>" type="number" step="0.01" name="total" value="<?= number_format((float)$v['total'], 2, '.', '') ?>" style="min-width:90px; font-weight:bold;"></td>
                        <td><input form="<?= $fid ?>" type="text" name="observacoes" value="<?= htmlspecialchars($v['observacoes']) ?>" style="min-width:140px;"></td>
                        <td>
                            <?php if ($v['tem_comp']): ?>
                                <a href="ver_anexo_moto.php?id=<?= $v['id'] ?>&tipo=comp" target="_blank" class="btn btn-azul" style="padding:3px 7px; font-size:0.78em;">Ver</a>
                            <?php else: ?>
                                <small style="color:#94a3b8;">—</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button form="<?= $fid ?>" type="submit" class="btn btn-verde" style="padding:4px 8px; font-size:0.78em;">Salvar</button>
                            <a href="loja.php?aba=vendas<?= $queryPeriodoUrl ?>&excluir_venda=<?= $v['id'] ?>" class="btn btn-vermelho" style="padding:4px 8px; font-size:0.78em;" onclick="return confirm('Excluir esta venda?')">X</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
