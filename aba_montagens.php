<?php
$msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nova_montagem'])) {
    $dataM = $_POST['data_montagem'];
    $chassi = strtoupper(trim($_POST['chassi']));
    $modelo = $_POST['modelo'];
    $estado = $_POST['estado_moto'];
    $obs = $_POST['observacao'];
    $mes = date('Y-m', strtotime($dataM));

    $stmt = $conn->prepare("INSERT INTO montagens (data_montagem, chassi, modelo, estado_moto, observacao, mes_referencia) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $dataM, $chassi, $modelo, $estado, $obs, $mes);
    $stmt->execute();
    $msg = "Montagem registrada no histórico!";
}

$mesAtual = date('Y-m');
$totalMes = $conn->query("SELECT COUNT(*) as qtd FROM montagens WHERE mes_referencia = '$mesAtual'")->fetch_assoc()['qtd'];
$totalGeral = $conn->query("SELECT COUNT(*) as qtd FROM montagens")->fetch_assoc()['qtd'];
$listaMontagens = $conn->query("SELECT * FROM montagens ORDER BY data_montagem DESC, id DESC");
?>

<div class="grid-2">
    <div class="card" style="text-align:center; border-left: 5px solid #0984e3;">
        <span style="color:#57606f;">Motos Montadas neste Mês (<?= date('m/Y') ?>)</span>
        <h1 style="margin:5px 0; color:#0984e3; font-size:2.2em;"><?= $totalMes ?> motos</h1>
    </div>
    <div class="card" style="text-align:center; border-left: 5px solid #20bf6b;">
        <span style="color:#57606f;">Total Histórico de Motos Montadas</span>
        <h1 style="margin:5px 0; color:#20bf6b; font-size:2.2em;"><?= $totalGeral ?> motos</h1>
    </div>
</div>

<div class="card">
    <h2>🏭 Registrar Montagem de Moto (Lotes)</h2>
    <?php if($msg): ?><div class="badge bg-concluido" style="padding:10px; margin-bottom:15px; display:block;"><?= $msg ?></div><?php endif; ?>

    <form method="POST">
        <input type="hidden" name="nova_montagem" value="1">
        <div class="grid-3">
            <div>
                <label>Data da Montagem</label>
                <input type="date" name="data_montagem" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div>
                <label>Número do Chassi</label>
                <input type="text" name="chassi" required placeholder="Ex: 9C2KC1670...">
            </div>
            <div>
                <label>Modelo da Moto</label>
                <input type="text" name="modelo" required placeholder="Ex: Pop 110i / Biz 125">
            </div>
        </div>

        <div class="grid-2">
            <div>
                <label>Estado da Moto após Montagem</label>
                <select name="estado_moto" required>
                    <option value="Em Perfeito Estado">✅ Em Perfeito Estado</option>
                    <option value="Com Avaria de Transporte / Risco">⚠️ Com Avaria de Transporte / Risco</option>
                    <option value="Faltando Peça do Lote">❌ Faltando Peça do Lote</option>
                </select>
            </div>
            <div>
                <label>Observações do Mecânico (Opcional)</label>
                <input type="text" name="observacao" placeholder="Ex: Lote 04 - Tudo conferido e testado">
            </div>
        </div>

        <button type="submit" class="btn-verde">💾 Salvar Montagem no Sistema</button>
    </form>
</div>

<div class="card">
    <h3>📋 Histórico Completo de Montagens</h3>
    <table>
        <thead>
            <tr>
                <th>Data</th>
                <th>Chassi</th>
                <th>Modelo</th>
                <th>Estado da Moto</th>
                <th>Observação</th>
            </tr>
        </thead>
        <tbody>
            <?php while($m = $listaMontagens->fetch_assoc()): ?>
            <tr>
                <td><?= date('d/m/Y', strtotime($m['data_montagem'])) ?></td>
                <td><strong><?= htmlspecialchars($m['chassi']) ?></strong></td>
                <td><?= htmlspecialchars($m['modelo']) ?></td>
                <td><span class="badge <?= strpos($m['estado_moto'], 'Perfeito')!==false ? 'bg-concluido' : 'bg-fila' ?>"><?= htmlspecialchars($m['estado_moto']) ?></span></td>
                <td><?= htmlspecialchars($m['observacao']) ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>