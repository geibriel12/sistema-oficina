<?php
$msg = "";
$erro = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lancar_pos_venda'])) {
    $dataGasto   = $_POST['data_gasto'] ?: date('Y-m-d');
    $clienteMoto = trim($_POST['cliente_moto'] ?? '');
    $descricao   = trim($_POST['descricao'] ?? '');
    $valor       = (float)str_replace(',', '.', $_POST['valor'] ?? '0');
    $mes         = date('Y-m', strtotime($dataGasto));

    if ($valor <= 0 || empty($descricao)) {
        $erro = "Informe a descrição e um valor maior que zero.";
    } else {
        $compBase64 = "";
        if (!empty($_FILES['comprovante']['tmp_name']) && $_FILES['comprovante']['error'] === UPLOAD_ERR_OK) {
            $tipo = $_FILES['comprovante']['type'] ?: 'image/jpeg';
            $dados = base64_encode(file_get_contents($_FILES['comprovante']['tmp_name']));
            $compBase64 = "data:$tipo;base64,$dados";
        }

        $stmt = $conn->prepare("INSERT INTO pos_venda_gastos (data_gasto, cliente_moto, descricao, valor, comprovante, mes_referencia) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssdss", $dataGasto, $clienteMoto, $descricao, $valor, $compBase64, $mes);
        if ($stmt->execute()) {
            $msg = "Custo de Pós-Venda (" . formatarRS($valor) . ") lançado e contabilizado no resumo financeiro!";
        }
    }
}

if (isset($_GET['excluir_pv'])) {
    $conn->query("DELETE FROM pos_venda_gastos WHERE id = " . (int)$_GET['excluir_pv']);
    $msg = "Registro de Pós-Venda excluído.";
}

$totalPV = (float)($conn->query("SELECT COALESCE(SUM(valor), 0) AS tot FROM pos_venda_gastos")->fetch_assoc()['tot'] ?? 0);
$listaPV = $conn->query("SELECT id, data_gasto, cliente_moto, descricao, valor, mes_referencia, (LENGTH(comprovante) > 0) AS tem_comp FROM pos_venda_gastos ORDER BY data_gasto DESC, id DESC");

$registrosPV = [];
$mesesDisponiveis = [];
if ($listaPV) {
    while ($row = $listaPV->fetch_assoc()) {
        $registrosPV[] = $row;
        $mRef = $row['mes_referencia'] ?: date('Y-m', strtotime($row['data_gasto']));
        $mesesDisponiveis[$mRef] = true;
    }
}
krsort($mesesDisponiveis);
?>

<style>
.filtros-pv {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr auto;
    gap: 10px;
    background: #f8fafc;
    padding: 12px;
    border-radius: 6px;
    border: 1px solid #e2e8f0;
    margin-bottom: 14px;
    align-items: center;
}
.filtros-pv input,
.filtros-pv select {
    margin-bottom: 0 !important;
    padding: 8px 10px !important;
    font-size: 0.9em !important;
}
@media (max-width: 768px) {
    .filtros-pv { grid-template-columns: 1fr; }
}
</style>

<div class="card" style="border-top: 4px solid #dc2626;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
        <div>
            <h2 style="margin:0;">Custos com Pós-Venda (Garantia / Cortesia / Suporte)</h2>
            <small style="color:#6b7280;">Todo custo lançado aqui é subtraído automaticamente do Lucro Líquido dos Serviços da Oficina.</small>
        </div>
        <div style="padding:10px 16px; background:#fee2e2; border-left:4px solid #dc2626; border-radius:4px;">
            <span style="font-size:0.8em; color:#991b1b; font-weight:700; text-transform:uppercase;">Acumulado Pós-Venda</span><br>
            <strong style="font-size:1.25em; color:#b91c1c;"><?= formatarRS($totalPV) ?></strong>
        </div>
    </div>

    <?php if($msg): ?><div class="badge bg-concluido" style="padding:12px; margin-bottom:15px; display:block;"><?= $msg ?></div><?php endif; ?>
    <?php if($erro): ?><div class="alerta-erro"><?= $erro ?></div><?php endif; ?>

    <form method="POST" action="?aba=pos_venda" enctype="multipart/form-data">
        <input type="hidden" name="lancar_pos_venda" value="1">

        <div class="grid-3">
            <div>
                <label>Data do Custo</label>
                <input type="date" name="data_gasto" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div>
                <label>Cliente / Moto / Placa</label>
                <input type="text" name="cliente_moto" required placeholder="Ex: João Silva - SHI 175">
            </div>
            <div>
                <label>Valor do Gasto Pós-Venda (R$)</label>
                <input type="number" step="0.01" name="valor" required placeholder="0.00">
            </div>
        </div>

        <div class="grid-2">
            <div>
                <label>Descrição do Gasto / Motivo</label>
                <input type="text" name="descricao" required placeholder="Ex: Troca de peça em garantia / Revisão cortesia / Frete">
            </div>
            <div>
                <label>Comprovante / Nota (Opcional)</label>
                <input type="file" name="comprovante" accept="image/*,.pdf">
            </div>
        </div>

        <button type="submit" class="btn-shineray">Registrar Custo de Pós-Venda</button>
    </form>
</div>
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
        <h3 style="margin:0;">Histórico de Custos de Pós-Venda</h3>
        <div style="font-size:0.9em; color:#475569;">
            Exibindo <strong id="qtdFiltradaPV"><?= count($registrosPV) ?></strong> registro(s) | Total filtrado: <strong id="somaFiltradaPV" style="color:#dc2626;"><?= formatarRS($totalPV) ?></strong>
        </div>
    </div>

    <div class="filtros-pv">
        <input type="text" id="filtroBuscaPV" placeholder="Buscar por cliente, moto, placa ou descrição..." oninput="filtrarHistoricoPV()">

        <select id="filtroMesPV" onchange="filtrarHistoricoPV()">
            <option value="">Todos os Meses</option>
            <?php foreach ($mesesDisponiveis as $m => $_): 
                $partes = explode('-', $m);
                $labelMes = count($partes) === 2 ? $partes[1] . '/' . $partes[0] : $m;
            ?>
                <option value="<?= htmlspecialchars($m) ?>"><?= htmlspecialchars($labelMes) ?></option>
            <?php endforeach; ?>
        </select>

        <select id="filtroAnexoPV" onchange="filtrarHistoricoPV()">
            <option value="">Todos os Anexos</option>
            <option value="sim">Com Anexo</option>
            <option value="nao">Sem Anexo</option>
        </select>

        <button type="button" class="btn" style="background:#e2e8f0; color:#1e293b; padding:8px 14px;" onclick="limparFiltrosPV()">Limpar</button>
    </div>

    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Cliente / Moto</th>
                    <th>Descrição</th>
                    <th>Valor</th>
                    <th>Anexo</th>
                    <th>Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($registrosPV)): ?>
                    <tr><td colspan="6" style="text-align:center; color:#6b7280;">Nenhum gasto de pós-venda registrado.</td></tr>
                <?php else: ?>
                    <?php foreach ($registrosPV as $pv): 
                        $mRef = $pv['mes_referencia'] ?: date('Y-m', strtotime($pv['data_gasto']));
                        $temAnexo = !empty($pv['tem_comp']) ? 'sim' : 'nao';
                        $textoBusca = mb_strtolower($pv['cliente_moto'] . ' ' . $pv['descricao']);
                    ?>
                    <tr class="linha-pv-item"
                        data-busca="<?= htmlspecialchars($textoBusca) ?>"
                        data-mes="<?= htmlspecialchars($mRef) ?>"
                        data-anexo="<?= $temAnexo ?>"
                        data-valor="<?= (float)$pv['valor'] ?>">
                        <td><?= date('d/m/Y', strtotime($pv['data_gasto'])) ?></td>
                        <td><strong><?= htmlspecialchars($pv['cliente_moto']) ?></strong></td>
                        <td><?= htmlspecialchars($pv['descricao']) ?></td>
                        <td style="color:#dc2626;"><strong><?= formatarRS($pv['valor']) ?></strong></td>
                        <td>
                            <?php if ($temAnexo === 'sim'): ?>
                                <a href="ver_anexo.php?id=<?= $pv['id'] ?>&tipo=pos_venda" target="_blank" class="btn btn-azul" style="padding:4px 8px; font-size:0.78em;">Ver Anexo</a>
                            <?php else: ?>
                                <small style="color:#9ca3af;">—</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="?aba=pos_venda&excluir_pv=<?= $pv['id'] ?>" class="btn btn-vermelho" style="padding:4px 8px; font-size:0.78em;" onclick="return confirm('Excluir este gasto de pós-venda?')">Excluir</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function formatarMoedaBR(valor) {
    return valor.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

function filtrarHistoricoPV() {
    const busca = document.getElementById('filtroBuscaPV').value.toLowerCase().trim();
    const mes   = document.getElementById('filtroMesPV').value;
    const anexo = document.getElementById('filtroAnexoPV').value;

    const linhas = document.querySelectorAll('.linha-pv-item');
    let qtd = 0;
    let soma = 0;

    linhas.forEach(tr => {
        const dBusca = tr.getAttribute('data-busca') || '';
        const dMes   = tr.getAttribute('data-mes') || '';
        const dAnexo = tr.getAttribute('data-anexo') || '';
        const dValor = parseFloat(tr.getAttribute('data-valor') || '0');

        const okBusca = !busca || dBusca.includes(busca);
        const okMes   = !mes   || dMes === mes;
        const okAnexo = !anexo || dAnexo === anexo;

        if (okBusca && okMes && okAnexo) {
            tr.style.display = '';
            qtd++;
            soma += dValor;
        } else {
            tr.style.display = 'none';
        }
    });

    document.getElementById('qtdFiltradaPV').textContent = qtd;
    document.getElementById('somaFiltradaPV').textContent = formatarMoedaBR(soma);
}

function limparFiltrosPV() {
    document.getElementById('filtroBuscaPV').value = '';
    document.getElementById('filtroMesPV').value = '';
    document.getElementById('filtroAnexoPV').value = '';
    filtrarHistoricoPV();
}
</script>