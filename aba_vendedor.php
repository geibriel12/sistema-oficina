<?php
$msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nova_os'])) {
    $cliente  = trim($_POST['cliente']);
    $telefone = trim($_POST['telefone']);
    $modelo   = trim($_POST['modelo_moto']);
    $placa    = strtoupper(trim($_POST['placa']));
    $km       = trim($_POST['km_chegada']);
    $demanda  = trim($_POST['demanda_vendedor']);
    $valor    = (float)str_replace(',', '.', $_POST['valor_servico']);
    $mes      = date('Y-m');

    $stmt = $conn->prepare("INSERT INTO ordens_servico (cliente, telefone, modelo_moto, chassi, km_chegada, demanda_vendedor, valor_servico, mes_referencia) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssds", $cliente, $telefone, $modelo, $placa, $km, $demanda, $valor, $mes);
    if ($stmt->execute()) {
        $msg = "Ordem de Serviço aberta e enviada para a Fila Técnica!";
    }
}

$ultimasOS = $conn->query("SELECT id, data_entrada, cliente, modelo_moto, chassi, valor_servico, status FROM ordens_servico ORDER BY id DESC LIMIT 15");
?>

<div class="card">
    <h2>🏍️ Recepção — Lançar Cliente / Ordem de Serviço</h2>
    <?php if($msg): ?><div class="badge bg-concluido" style="padding:10px; margin-bottom:15px; display:block;"><?= $msg ?></div><?php endif; ?>

    <form method="POST">
        <input type="hidden" name="nova_os" value="1">
        <div class="grid-3">
            <div>
                <label>Nome do Cliente</label>
                <input type="text" name="cliente" required placeholder="Nome completo">
            </div>
            <div>
                <label>Telefone / WhatsApp</label>
                <input type="text" name="telefone" placeholder="(00) 00000-0000">
            </div>
            <div>
                <label>Modelo da Moto</label>
                <input type="text" name="modelo_moto" required placeholder="Ex: Jet 125 / Phoenix">
            </div>
        </div>

        <div class="grid-3">
            <div>
                <label>Placa da Moto</label>
                <input type="text" name="placa" required placeholder="Ex: ABC-1234 ou ABC1D23">
            </div>
            <div>
                <label>KM na Chegada</label>
                <input type="text" name="km_chegada" placeholder="Ex: 12.500">
            </div>
            <div>
                <label>Valor Combinado do Serviço (R$)</label>
                <input type="number" step="0.01" name="valor_servico" value="0.00" required>
            </div>
        </div>

        <label>Relato do Cliente / Serviço Solicitado</label>
        <textarea name="demanda_vendedor" rows="3" required placeholder="Descreva o problema relatado ou revisão solicitada..."></textarea>

        <button type="submit" class="btn-shineray">Enviar para Fila Técnica</button>
    </form>
</div>

<div class="card">
    <h3>Últimas Ordens de Serviço Lançadas</h3>
    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr><th>OS</th><th>Data</th><th>Cliente</th><th>Moto / Placa</th><th>Valor</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php while($os = $ultimasOS->fetch_assoc()): ?>
                <tr>
                    <td><strong>#<?= $os['id'] ?></strong></td>
                    <td><?= date('d/m H:i', strtotime($os['data_entrada'])) ?></td>
                    <td><?= htmlspecialchars($os['cliente']) ?></td>
                    <td><?= htmlspecialchars($os['modelo_moto']) ?><br><small>Placa: <strong><?= htmlspecialchars($os['chassi']) ?></strong></small></td>
                    <td><?= formatarRS($os['valor_servico']) ?></td>
                    <td><span class="badge <?= $os['status']==='Concluído'?'bg-concluido':'bg-fila' ?>"><?= $os['status'] ?></span></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
