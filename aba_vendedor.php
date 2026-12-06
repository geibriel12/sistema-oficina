<?php
$msg = "";

// Cadastrar nova Ordem de Serviço / Cliente na Fila
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nova_os'])) {
    $cliente = trim($_POST['cliente']);
    $telefone = trim($_POST['telefone']);
    $modelo = trim($_POST['modelo_moto']);
    $chassi = strtoupper(trim($_POST['chassi']));
    $km = trim($_POST['km_chegada']);
    $demanda = trim($_POST['demanda_vendedor']);
    $valor = (float)$_POST['valor_servico'];
    $mes = date('Y-m');

    $stmt = $conn->prepare("INSERT INTO ordens_servico (cliente, telefone, modelo_moto, chassi, km_chegada, demanda_vendedor, valor_servico, status, mes_referencia) VALUES (?, ?, ?, ?, ?, ?, ?, 'Na Fila', ?)");
    $stmt->bind_param("ssssssds", $cliente, $telefone, $modelo, $chassi, $km, $demanda, $valor, $mes);
    $stmt->execute();
    $msg = "Cliente cadastrado e moto enviada para a Fila Técnica!";
}

// Excluir OS
if (isset($_GET['del_os'])) {
    $idDel = (int)$_GET['del_os'];
    $conn->query("DELETE FROM ordens_servico WHERE id = $idDel");
    $msg = "Ordem de serviço removida!";
}

// --- FILTROS (NOME DO CLIENTE E MÊS) + PAGINAÇÃO ---
$fCliente = trim($_GET['f_cliente'] ?? '');
$fMes     = trim($_GET['f_mes'] ?? '');

$where = [];
if ($fCliente !== '') {
    $cEsc = $conn->real_escape_string($fCliente);
    $where[] = "cliente LIKE '%$cEsc%'";
}
if ($fMes !== '' && preg_match('/^\d{4}-\d{2}$/', $fMes)) {
    $where[] = "DATE_FORMAT(data_entrada, '%Y-%m') = '$fMes'";
}
$sqlWhere = count($where) ? "WHERE " . implode(" AND ", $where) : "";

$porPagina = 10;
$pagAtual  = max(1, (int)($_GET['pag'] ?? 1));
$offset    = ($pagAtual - 1) * $porPagina;

$totalReg  = $conn->query("SELECT COUNT(*) as total FROM ordens_servico $sqlWhere")->fetch_assoc()['total'];
$totalPags = max(1, ceil($totalReg / $porPagina));

$ultimasOS = $conn->query("SELECT * FROM ordens_servico $sqlWhere ORDER BY id DESC LIMIT $offset, $porPagina");
?>

<?php if($msg): ?>
    <div class="badge bg-concluido" style="padding:12px; margin-bottom:15px; display:block;"><?= $msg ?></div>
<?php endif; ?>

<div class="card">
    <h2>📋 Recepção / Cadastro de Cliente e Moto</h2>
    <form method="POST">
        <input type="hidden" name="nova_os" value="1">
        <div class="grid-2">
            <div>
                <label>Nome do Cliente *</label>
                <input type="text" name="cliente" required placeholder="Ex: João da Silva">
            </div>
            <div>
                <label>Telefone / WhatsApp</label>
                <input type="text" name="telefone" placeholder="Ex: (37) 99999-9999">
            </div>
        </div>
        <div class="grid-3">
            <div>
                <label>Modelo da Moto *</label>
                <input type="text" name="modelo_moto" required placeholder="Ex: Shineray Worker 125">
            </div>
            <div>
                <label>Número do Chassi *</label>
                <input type="text" name="chassi" required placeholder="Ex: 9C2KC1670...">
            </div>
            <div>
                <label>KM de Chegada</label>
                <input type="text" name="km_chegada" placeholder="Ex: 12.500 km">
            </div>
        </div>
        <div class="grid-2">
            <div>
                <label>Relato do Cliente / Serviço Solicitado *</label>
                <textarea name="demanda_vendedor" rows="3" required placeholder="Descreva o problema relatado pelo cliente..."></textarea>
            </div>
            <div>
                <label>Valor Combinado do Serviço (R$)</label>
                <input type="number" step="0.01" name="valor_servico" value="0.00" placeholder="0.00">
            </div>
        </div>
        <button type="submit" class="btn-shineray">➕ Abrir OS</button>
    </form>
</div>

<div class="card">
    <h3>🏍️ Ordens de Serviço Registradas (<?= $totalReg ?>)</h3>

    <!-- FILTRO POR CLIENTE E MÊS -->
    <form method="GET" class="grid-3" style="background:#f8fafc; padding:14px; border-radius:6px; margin-bottom:15px;">
        <input type="hidden" name="aba" value="vendedor">
        <div>
            <label>Nome do Cliente</label>
            <input type="text" name="f_cliente" value="<?= htmlspecialchars($fCliente) ?>" placeholder="Buscar por nome..." style="margin-bottom:0;">
        </div>
        <div>
            <label>Filtrar por Mês</label>
            <input type="month" name="f_mes" value="<?= htmlspecialchars($fMes) ?>" style="margin-bottom:0;">
        </div>
        <div style="display:flex; align-items:flex-end; gap:8px;">
            <button type="submit" class="btn-shineray" style="width:100%;">Filtrar</button>
            <a href="?aba=vendedor" class="btn" style="background:#e5e7eb; color:#111;">Limpar</a>
        </div>
    </form>

    <table>
        <thead>
            <tr>
                <th>OS</th>
                <th>Entrada</th>
                <th>Cliente / Telefone</th>
                <th>Moto / Chassi</th>
                <th>Valor</th>
                <th>Status</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($ultimasOS->num_rows === 0): ?>
                <tr><td colspan="7" style="text-align:center; color:#6b7280;">Nenhuma Ordem de Serviço encontrada.</td></tr>
            <?php endif; ?>
            <?php while($os = $ultimasOS->fetch_assoc()): ?>
            <tr>
                <td><strong>#<?= str_pad($os['id'], 4, '0', STR_PAD_LEFT) ?></strong></td>
                <td><?= date('d/m/Y H:i', strtotime($os['data_entrada'])) ?></td>
                <td>
                    <strong><?= htmlspecialchars($os['cliente']) ?></strong><br>
                    <small style="color:#6b7280;"><?= htmlspecialchars($os['telefone']) ?></small>
                </td>
                <td>
                    <?= htmlspecialchars($os['modelo_moto']) ?><br>
                    <small style="color:#6b7280;">Chassi: <?= htmlspecialchars($os['chassi']) ?></small>
                </td>
                <td><?= formatarRS($os['valor_servico']) ?></td>
                <td>
                    <span class="badge <?= $os['status']==='Concluído' ? 'bg-concluido' : 'bg-fila' ?>">
                        <?= htmlspecialchars($os['status']) ?>
                    </span>
                </td>
                <td>
                    <a href="laudo_pdf.php?id=<?= $os['id'] ?>" target="_blank" class="btn btn-azul" style="padding:5px 10px; font-size:0.8em;">PDF</a>
                    <a href="?aba=vendedor&del_os=<?= $os['id'] ?>" class="btn btn-vermelho" style="padding:5px 10px; font-size:0.8em;" onclick="return confirm('Deseja excluir esta Ordem de Serviço?')">🗑️</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <!-- PAGINAÇÃO 1, 2, 3... -->
    <?php if ($totalPags > 1): ?>
    <div style="margin-top:16px; display:flex; gap:6px; justify-content:center; flex-wrap:wrap;">
        <?php for ($i = 1; $i <= $totalPags; $i++): ?>
            <a href="?aba=vendedor&f_cliente=<?= urlencode($fCliente) ?>&f_mes=<?= urlencode($fMes) ?>&pag=<?= $i ?>" 
               class="btn" style="padding:6px 12px; <?= $i===$pagAtual ? 'background:#d90429; color:#fff;' : 'background:#e5e7eb; color:#111;' ?>">
               <?= $i ?>
            </a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>