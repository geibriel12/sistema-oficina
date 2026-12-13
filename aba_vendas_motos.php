<?php
$msg = "";

// Salvar edição direta da linha estilo Excel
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

// Indicadores do período (mês ou ano inteiro)
$resTot = $conn->query("SELECT COUNT(*) AS qtd, COALESCE(SUM(total), 0) AS fat FROM vendas_motos WHERE $condicaoPeriodo")->fetch_assoc();
$qtdEstoqueDisp = $conn->query("SELECT COUNT(*) AS c FROM estoque_motos WHERE status_estoque = 'Disponível'")->fetch_assoc()['c'] ?? 0;

// Ranking Top 2 Regiões que mais venderam
$resReg = $conn->query("SELECT regiao, COUNT(*) AS qtd FROM vendas_motos WHERE $condicaoPeriodo AND regiao != '' GROUP BY regiao ORDER BY qtd DESC LIMIT 2");
$labelsReg = array(); 
$dadosReg = array();
if ($resReg) {
    while ($r = $resReg->fetch_assoc()) {
        $labelsReg[] = $r['regiao'];
        $dadosReg[]  = (int)$r['qtd'];
    }
}

// Ranking Top 2 Motos que mais venderam
$resMod = $conn->query("SELECT modelo_moto, COUNT(*) AS qtd FROM vendas_motos WHERE $condicaoPeriodo AND modelo_moto != '' GROUP BY modelo_moto ORDER BY qtd DESC LIMIT 2");
$labelsMod = array(); 
$dadosMod = array();
if ($resMod) {
    while ($m = $resMod->fetch_assoc()) {
        $labelsMod[] = $m['modelo_moto'];
        $dadosMod[]  = (int)$m['qtd'];
    }
}

// Lista da planilha editável
$vendasLista = $conn->query("SELECT id, data_venda, vendedor, modo_venda, chassi, modelo_moto, cliente, regiao, valor, valor_financiado, banco, forma_pagamento, moto_entrada, custo_emplacamento, custo_capacete, total, observacoes, cor_linha, (LENGTH(comprovante) > 0) AS tem_comp FROM vendas_motos WHERE $condicaoPeriodo ORDER BY data_venda DESC, id DESC");
?>

<?php if ($msg): ?><div class="badge bg-concluido" style="padding:12px; margin-bottom:15px; display:block;"><?= $msg ?></div><?php endif; ?>

<!-- INDICADORES PRINCIPAIS -->
<div class="grid-2" style="margin-bottom:18px;">
    <div class="card" style="border-top:4px solid #10b981; margin-bottom:0; background:linear-gradient(180deg, #ecfdf5 0%, #ffffff 40%);">
        <span style="font-size:0.85em; color:#065f46; font-weight:700;">💰 Total de Vendas (<?= htmlspecialchars($textoPeriodo) ?>)</span><br>
        <strong style="font-size:1.75em; color:#047857;"><?= (int)$resTot['qtd'] ?> motos vendidas</strong>
        <div style="font-size:0.95em; color:#059669; font-weight:bold; margin-top:2px;">Faturamento: <?= formatarRS($resTot['fat']) ?></div>
    </div>

    <div class="card" style="border-top:4px solid #2563eb; margin-bottom:0; background:linear-gradient(180deg, #eff6ff 0%, #ffffff 40%);">
        <span style="font-size:0.85em; color:#1e40af; font-weight:700;">🏍️ Motos Disponíveis em Estoque</span><br>
        <strong style="font-size:1.75em; color:#1d4ed8;"><?= (int)$qtdEstoqueDisp ?> unidades</strong>
        <div style="margin-top:4px;"><a href="?aba=estoque<?= $queryPeriodoUrl ?>" style="font-size:0.85em; color:#2563eb; font-weight:bold; text-decoration:none;">Ver Estoque Completo →</a></div>
    </div>
</div>

<!-- GRÁFICOS EM BARRAS SEPARADAS: TOP 2 REGIÕES E TOP 2 MOTOS -->
<div class="grid-2">
    <div class="card">
        <h3>📍 Top 2 Regiões que Mais Venderam</h3>
        <?php if (empty($labelsReg)): ?>
            <p style="color:#6b7280; text-align:center; padding:25px 0;">Sem vendas neste período.</p>
        <?php else: ?>
            <canvas id="grafTopRegioes" height="160"></canvas>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>🏆 Top 2 Motos Mais Vendidas</h3>
        <?php if (empty($labelsMod)): ?>
            <p style="color:#6b7280; text-align:center; padding:25px 0;">Sem vendas neste período.</p>
        <?php else: ?>
            <canvas id="grafTopMotos" height="160"></canvas>
        <?php endif; ?>
    </div>
</div>

<script>
<?php if (!empty($labelsReg)): ?>
new Chart(document.getElementById('grafTopRegioes'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($labelsReg) ?>,
        datasets: [{
            label: 'Motos Vendidas',
            data: <?= json_encode($dadosReg) ?>,
            backgroundColor: ['#d90429', '#f59e0b'],
            borderRadius: 6
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
});
<?php endif; ?>

<?php if (!empty($labelsMod)): ?>
new Chart(document.getElementById('grafTopMotos'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($labelsMod) ?>,
        datasets: [{
            label: 'Unidades Vendidas',
            data: <?= json_encode($dadosMod) ?>,
            backgroundColor: ['#2563eb', '#10b981'],
            borderRadius: 6
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
});
<?php endif; ?>
</script>
<!-- PLANILHA DE VENDAS EDITÁVEL DIRETA -->
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:10px;">
        <div>
            <h3 style="margin:0;">📊 Planilha de Vendas (<?= htmlspecialchars($textoPeriodo) ?>) — Edição Direta</h3>
            <small style="color:#64748b;">Altere qualquer célula ou mude a <strong>Cor de Conferência</strong> e clique em <strong>Salvar</strong> na linha.</small>
        </div>
        <div style="font-size:0.8em; display:flex; gap:8px; flex-wrap:wrap;">
            <span class="badge" style="background:#dcfce7; color:#166534;">🟩 Conferido</span>
            <span class="badge" style="background:#fef9c3; color:#854d0e;">🟨 Pendente</span>
            <span class="badge" style="background:#dbeafe; color:#1e40af;">🟦 Documentação</span>
            <span class="badge" style="background:#fee2e2; color:#991b1b;">🟥 Atenção</span>
        </div>
    </div>

    <div class="excel-wrap">
        <table class="excel-table">
            <thead>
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
                    <tr><td colspan="19" style="text-align:center; padding:18px; color:#6b7280;">Nenhuma venda lançada neste período. Para lançar vendas, acesse a aba <strong>Adm</strong>.</td></tr>
                <?php else: ?>
                    <?php while ($v = $vendasLista->fetch_assoc()): 
                        $fid = "form_v_" . $v['id'];
                        $classeCor = "cor-" . ($v['cor_linha'] ?: 'branco');
                    ?>
                    <tr class="<?= $classeCor ?>">
                        <td>
                            <form id="<?= $fid ?>" method="POST" action="?aba=vendas<?= $queryPeriodoUrl ?>">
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
                                <?php foreach(array('À Vista / Sem Banco', 'Pan', 'Motrix', 'BV', 'Santander', 'Bradesco') as $b): ?>
                                    <option value="<?= $b ?>" <?= $v['banco']===$b?'selected':'' ?>><?= $b ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <select form="<?= $fid ?>" name="forma_pagamento" style="min-width:105px;">
                                <?php foreach(array('Pix', 'Dinheiro', 'Cartão', 'Financiamento + Entrada') as $fp): ?>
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
                            <a href="?aba=vendas<?= $queryPeriodoUrl ?>&excluir_venda=<?= $v['id'] ?>" class="btn btn-vermelho" style="padding:4px 8px; font-size:0.78em;" onclick="return confirm('Excluir esta venda?')">X</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
