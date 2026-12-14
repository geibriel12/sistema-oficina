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

// Indicadores do período
$resTot = $conn->query("SELECT COUNT(*) AS qtd, COALESCE(SUM(total), 0) AS fat FROM vendas_motos WHERE $condicaoPeriodo")->fetch_assoc();
$qtdEstoqueDisp = $conn->query("SELECT COUNT(*) AS c FROM estoque_motos WHERE status_estoque = 'Disponível'")->fetch_assoc()['c'] ?? 0;

// Ranking Regiões (Top 5 para gráfico estilo barra moderna)
$resReg = $conn->query("SELECT regiao, COUNT(*) AS qtd FROM vendas_motos WHERE $condicaoPeriodo AND regiao != '' GROUP BY regiao ORDER BY qtd DESC LIMIT 5");
$labelsReg = []; 
$dadosReg = [];
if ($resReg) {
    while ($r = $resReg->fetch_assoc()) {
        $labelsReg[] = $r['regiao'];
        $dadosReg[]  = (int)$r['qtd'];
    }
}

// Ranking Motos (Top 5 para gráfico estilo barra moderna)
$resMod = $conn->query("SELECT modelo_moto, COUNT(*) AS qtd FROM vendas_motos WHERE $condicaoPeriodo AND modelo_moto != '' GROUP BY modelo_moto ORDER BY qtd DESC LIMIT 5");
$labelsMod = []; 
$dadosMod = [];
if ($resMod) {
    while ($m = $resMod->fetch_assoc()) {
        $labelsMod[] = $m['modelo_moto'];
        $dadosMod[]  = (int)$m['qtd'];
    }
}

// Lista da planilha editável
$vendasLista = $conn->query("SELECT id, data_venda, vendedor, modo_venda, chassi, modelo_moto, cliente, regiao, valor, valor_financiado, banco, forma_pagamento, moto_entrada, custo_emplacamento, custo_capacete, total, observacoes, cor_linha, (LENGTH(comprovante) > 0) AS tem_comp FROM vendas_motos WHERE $condicaoPeriodo ORDER BY data_venda DESC, id DESC");
?>

<style>
/* CONTÊINERES SUPER COMPACTOS */
.kpi-mini-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin-bottom: 14px;
}
.kpi-mini {
    background: rgba(255, 255, 255, 0.96);
    border-radius: 8px;
    padding: 10px 14px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    border-left: 4px solid #10b981;
}
.kpi-mini.azul { border-left-color: #2563eb; }
.kpi-mini.vermelho { border-left-color: #d90429; }
.kpi-mini-titulo { font-size: 0.78em; color: #64748b; font-weight: 700; text-transform: uppercase; }
.kpi-mini-valor { font-size: 1.25em; font-weight: 800; color: #0f172a; margin-top: 2px; }

/* GRÁFICOS FLUTUANTES MODERNOS (SEM CONTÊINER BRANCO) */
.graficos-flutuantes {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 18px;
    padding: 6px 4px;
}
.grafico-box {
    background: rgba(15, 23, 42, 0.45);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 12px;
    padding: 14px 18px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25);
}
.grafico-box h4 {
    margin: 0 0 10px;
    color: #f8fafc;
    font-size: 0.92em;
    font-weight: 600;
    letter-spacing: 0.4px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.grafico-box h4 span {
    font-size: 0.8em;
    color: #94a3b8;
    font-weight: 400;
}

/* DESTAQUE MÁXIMO PARA A PLANILHA */
.card-planilha-destaque {
    background: #ffffff;
    border-radius: 10px;
    padding: 16px;
    box-shadow: 0 14px 36px rgba(0, 0, 0, 0.35);
    border-top: 4px solid #d90429;
}

@media (max-width: 850px) {
    .kpi-mini-grid { grid-template-columns: 1fr; }
    .graficos-flutuantes { grid-template-columns: 1fr; }
}
</style>

<?php if ($msg): ?><div class="badge bg-concluido" style="padding:10px; margin-bottom:12px; display:block;"><?= $msg ?></div><?php endif; ?>

<!-- 1. CONTÊINERES COMPACTOS NO TOPO -->
<div class="kpi-mini-grid">
    <div class="kpi-mini">
        <div>
            <div class="kpi-mini-titulo">Motos Vendidas</div>
            <div class="kpi-mini-valor" style="color:#059669;"><?= (int)$resTot['qtd'] ?> unid.</div>
        </div>
        <span style="font-size:0.78em; color:#64748b;"><?= htmlspecialchars($textoPeriodo) ?></span>
    </div>

    <div class="kpi-mini vermelho">
        <div>
            <div class="kpi-mini-titulo">Faturamento</div>
            <div class="kpi-mini-valor" style="color:#d90429;"><?= formatarRS($resTot['fat']) ?></div>
        </div>
    </div>

    <div class="kpi-mini azul">
        <div>
            <div class="kpi-mini-titulo">Estoque Disponível</div>
            <div class="kpi-mini-valor" style="color:#2563eb;"><?= (int)$qtdEstoqueDisp ?> motos</div>
        </div>
        <a href="loja.php?aba=estoque<?= $queryPeriodoUrl ?>" style="font-size:0.8em; color:#2563eb; font-weight:700; text-decoration:none;">Ver →</a>
    </div>
</div>

<!-- 2. GRÁFICOS FLUTUANTES (ESTILO MODERNO SEM CAIXA BRANCA) -->
<div class="graficos-flutuantes">
    <div class="grafico-box">
        <h4>Regiões que Mais Venderam <span>Ranking por volume</span></h4>
        <?php if (empty($labelsReg)): ?>
            <p style="color:#94a3b8; font-size:0.85em; text-align:center; padding:25px 0;">Sem vendas registradas neste período.</p>
        <?php else: ?>
            <canvas id="grafTopRegioes" height="115"></canvas>
        <?php endif; ?>
    </div>

    <div class="grafico-box">
        <h4>Modelos Mais Vendidos <span>Ranking por modelo</span></h4>
        <?php if (empty($labelsMod)): ?>
            <p style="color:#94a3b8; font-size:0.85em; text-align:center; padding:25px 0;">Sem vendas registradas neste período.</p>
        <?php else: ?>
            <canvas id="grafTopMotos" height="115"></canvas>
        <?php endif; ?>
    </div>
</div>

<script>
// Plugin para exibir os valores flutuando no topo de cada barra
const pluginValoresTopo = {
    id: 'valoresTopo',
    afterDatasetsDraw(chart) {
        const { ctx } = chart;
        chart.data.datasets.forEach((dataset, i) => {
            const meta = chart.getDatasetMeta(i);
            meta.data.forEach((bar, index) => {
                const valor = dataset.data[index];
                ctx.save();
                ctx.fillStyle = '#ffffff';
                ctx.font = 'bold 12px Segoe UI, sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText(valor, bar.x, bar.y - 6);
                ctx.restore();
            });
        });
    }
};

const opcoesFlutuantes = {
    responsive: true,
    layout: { padding: { top: 20 } },
    plugins: {
        legend: { display: false },
        tooltip: {
            backgroundColor: 'rgba(15, 23, 42, 0.95)',
            titleColor: '#fff',
            bodyColor: '#38bdf8',
            padding: 10,
            cornerRadius: 8
        }
    },
    scales: {
        x: {
            grid: { display: false },
            ticks: { color: '#e2e8f0', font: { size: 11, weight: '600' } }
        },
        y: {
            beginAtZero: true,
            border: { display: false },
            grid: { color: 'rgba(255, 255, 255, 0.08)' },
            ticks: { display: false }
        }
    }
};

<?php if (!empty($labelsReg)): ?>
new Chart(document.getElementById('grafTopRegioes'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($labelsReg) ?>,
        datasets: [{
            label: 'Motos Vendidas',
            data: <?= json_encode($dadosReg) ?>,
            backgroundColor: ['#3b82f6', '#06b6d4', '#6366f1', '#8b5cf6', '#ec4899'],
            borderRadius: 6,
            barPercentage: 0.55
        }]
    },
    options: opcoesFlutuantes,
    plugins: [pluginValoresTopo]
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
            backgroundColor: ['#ef4444', '#f97316', '#f59e0b', '#10b981', '#14b8a6'],
            borderRadius: 6,
            barPercentage: 0.55
        }]
    },
    options: opcoesFlutuantes,
    plugins: [pluginValoresTopo]
});
<?php endif; ?>
</script>
<!-- 3. PLANILHA DE VENDAS COM DESTAQUE MÁXIMO -->
<div class="card-planilha-destaque">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
        <div>
            <h3 style="margin:0; font-size:1.2em; color:#0f172a;">Planilha de Vendas (<?= htmlspecialchars($textoPeriodo) ?>)</h3>
            <small style="color:#64748b;">Edite diretamente nas células, altere a cor de conferência e clique em <strong>Salvar</strong> na linha.</small>
        </div>
        <div style="font-size:0.78em; display:flex; gap:6px; flex-wrap:wrap;">
            <span class="badge" style="background:#dcfce7; color:#166534;">Conferido</span>
            <span class="badge" style="background:#fef9c3; color:#854d0e;">Pendente</span>
            <span class="badge" style="background:#dbeafe; color:#1e40af;">Documentação</span>
            <span class="badge" style="background:#fee2e2; color:#991b1b;">Atenção</span>
        </div>
    </div>

    <div class="excel-wrap" style="max-height: 68vh; overflow-y: auto;">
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