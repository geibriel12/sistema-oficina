<?php
// Trava de senha criptografada Adm da Loja
if (isset($_POST['senha_adm'])) {
    if (verificarSenhaAdm($conn, $_POST['senha_adm'])) {
        $_SESSION['adm_liberado'] = true;
    } else {
        $erroSenha = "Senha administrativa incorreta.";
    }
}

if (isset($_GET['bloquear_adm'])) {
    unset($_SESSION['adm_liberado']);
    echo "<script>location.href='loja.php?aba=adm" . $queryPeriodoUrl . "';</script>";
    exit;
}

if (empty($_SESSION['adm_liberado'])):
?>
<div class="card" style="max-width:400px; margin: 70px auto; text-align:center;">
    <h2>Acesso Restrito — Administração Loja</h2>
    <p style="color:#6b7280; font-size:0.9em;">Informe a senha administrativa para gerenciar vendas, estoque de motos e importações.</p>
    <?php if(!empty($erroSenha)): ?><div class="alerta-erro"><?= $erroSenha ?></div><?php endif; ?>
    <form method="POST">
        <input type="password" name="senha_adm" placeholder="Senha" required autofocus>
        <button type="submit" class="btn-shineray" style="width:100%;">ACESSAR ADMINISTRAÇÃO</button>
    </form>
</div>
<?php
return;
endif;

// Garante que a tabela estoque_motos e todas as colunas necessárias existam
$conn->query("CREATE TABLE IF NOT EXISTS estoque_motos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chassi VARCHAR(100) NOT NULL,
    modelo_moto VARCHAR(150) NOT NULL,
    ano VARCHAR(20) NULL,
    cor VARCHAR(50) NULL,
    status_estoque VARCHAR(30) DEFAULT 'Disponível'
)");

// Se a tabela antiga usava 'modelo' em vez de 'modelo_moto', renomeia para padronizar
$chkModAntigo = $conn->query("SHOW COLUMNS FROM estoque_motos LIKE 'modelo'");
$chkModNovo   = $conn->query("SHOW COLUMNS FROM estoque_motos LIKE 'modelo_moto'");
if ($chkModAntigo && $chkModAntigo->num_rows > 0 && (!$chkModNovo || $chkModNovo->num_rows === 0)) {
    $conn->query("ALTER TABLE estoque_motos CHANGE COLUMN modelo modelo_moto VARCHAR(150) NOT NULL");
} elseif (!$chkModNovo || $chkModNovo->num_rows === 0) {
    $conn->query("ALTER TABLE estoque_motos ADD COLUMN modelo_moto VARCHAR(150) NOT NULL");
}

$chkAno = $conn->query("SHOW COLUMNS FROM estoque_motos LIKE 'ano'");
if (!$chkAno || $chkAno->num_rows === 0) {
    $conn->query("ALTER TABLE estoque_motos ADD COLUMN ano VARCHAR(20) NULL");
}
$chkCor = $conn->query("SHOW COLUMNS FROM estoque_motos LIKE 'cor'");
if ($chkCor && $chkCor->num_rows === 0) {
    $conn->query("ALTER TABLE estoque_motos ADD COLUMN cor VARCHAR(50) NULL");
}
$chkStatus = $conn->query("SHOW COLUMNS FROM estoque_motos LIKE 'status_estoque'");
if (!$chkStatus || $chkStatus->num_rows === 0) {
    $conn->query("ALTER TABLE estoque_motos ADD COLUMN status_estoque VARCHAR(30) DEFAULT 'Disponível'");
}

// Sincronização automática: garante que qualquer chassi já vendido em vendas_motos conste como 'Vendida' no estoque
$conn->query("UPDATE estoque_motos e 
              INNER JOIN vendas_motos v ON TRIM(v.chassi) = TRIM(e.chassi) AND v.chassi <> '' 
              SET e.status_estoque = 'Vendida' 
              WHERE e.status_estoque <> 'Vendida'");

$msg = "";
$erro = "";
$coresMotosOpcoes = ['Cinza', 'Branco', 'Preto', 'Vermelho', 'Bege', 'Azul'];

function limparMoedaBR($v) {
    $v = trim((string)$v);
    if ($v === '') return 0.0;
    if (strpos($v, ',') !== false) {
        $v = str_replace('.', '', $v);
        $v = str_replace(',', '.', $v);
    } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $v)) {
        $v = str_replace('.', '', $v);
    }
    return (float)$v;
}

// A. Lançar Nova Moto no Estoque
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lancar_estoque_moto'])) {
    $chassiEst = strtoupper(trim($_POST['chassi_estoque'] ?? ''));
    $modeloEst = trim($_POST['modelo_estoque'] ?? '');
    $anoEst    = trim($_POST['ano_estoque'] ?? '');
    $corEst    = trim($_POST['cor_estoque'] ?? '');

    if (empty($chassiEst) || empty($modeloEst)) {
        $erro = "Informe o Chassi e o Modelo da moto para lançar no estoque.";
    } else {
        $stmtChk = $conn->prepare("SELECT id FROM estoque_motos WHERE chassi = ?");
        $stmtChk->bind_param("s", $chassiEst);
        $stmtChk->execute();
        $existe = $stmtChk->get_result()->fetch_assoc();

        if ($existe) {
            $erro = "O chassi $chassiEst já está cadastrado no estoque!";
        } else {
            $stmtV = $conn->prepare("SELECT id FROM vendas_motos WHERE chassi = ?");
            $stmtV->bind_param("s", $chassiEst);
            $stmtV->execute();
            $jaVendida = $stmtV->get_result()->num_rows > 0;
            $statusInicial = $jaVendida ? 'Vendida' : 'Disponível';

            $stmt = $conn->prepare("INSERT INTO estoque_motos (chassi, modelo_moto, ano, cor, status_estoque) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $chassiEst, $modeloEst, $anoEst, $corEst, $statusInicial);
            if ($stmt->execute()) {
                $msg = "Moto $modeloEst ($corEst - $anoEst) lançada no estoque com status: $statusInicial!";
            }
        }
    }
}
// B. Editar Moto já Lançada no Estoque (AJAX instantâneo)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_estoque_moto'])) {
    $idEst     = (int)$_POST['id_estoque'];
    $chassiEst = strtoupper(trim($_POST['chassi'] ?? ''));
    $modeloEst = trim($_POST['modelo_moto'] ?? '');
    $anoEst    = trim($_POST['ano'] ?? '');
    $corEst    = trim($_POST['cor'] ?? '');
    $statusEst = trim($_POST['status_estoque'] ?? 'Disponível');

    $stmt = $conn->prepare("UPDATE estoque_motos SET chassi=?, modelo_moto=?, ano=?, cor=?, status_estoque=? WHERE id=?");
    $stmt->bind_param("sssssi", $chassiEst, $modeloEst, $anoEst, $corEst, $statusEst, $idEst);
    $stmt->execute();

    if (isset($_POST['ajax_editar_estoque'])) {
        exit('OK');
    }
    $msg = "Moto do estoque atualizada!";
}

// C. Excluir Moto do Estoque (AJAX instantâneo)
if (isset($_REQUEST['excluir_estoque_moto'])) {
    $idDelEst = (int)$_REQUEST['excluir_estoque_moto'];
    $conn->query("DELETE FROM estoque_motos WHERE id = $idDelEst");

    if (isset($_POST['ajax_excluir_estoque'])) {
        exit('OK');
    }
    $msg = "Moto removida do estoque.";
}

// 1. Lançar Nova Venda de Moto (e dar baixa automática no estoque)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lancar_venda_moto'])) {
    $dataVenda   = $_POST['data_venda'] ?: date('Y-m-d');
    $vendedor    = trim($_POST['vendedor'] ?? '');
    $modoVenda   = trim($_POST['modo_venda'] ?? 'Presencial');
    $chassi      = strtoupper(trim($_POST['chassi'] ?? ''));
    $modelo      = trim($_POST['modelo_moto'] ?? '');
    $cliente     = trim($_POST['cliente'] ?? '');
    $regiao      = trim($_POST['regiao'] ?? '');
    $valor       = limparMoedaBR($_POST['valor'] ?? '0');
    $valorFinanc = limparMoedaBR($_POST['valor_financiado'] ?? '0');
    $banco       = trim($_POST['banco'] ?? '');
    $formaPagto  = trim($_POST['forma_pagamento'] ?? '');
    $motoEntrada = trim($_POST['moto_entrada'] ?? '');
    $custoEmp    = limparMoedaBR($_POST['custo_emplacamento'] ?? '0');
    $custoCap    = limparMoedaBR($_POST['custo_capacete'] ?? '0');
    $total       = limparMoedaBR($_POST['total'] ?? '0');
    if ($total <= 0) $total = $valor;
    $obs         = trim($_POST['observacoes'] ?? '');
    $corLinha    = $_POST['cor_linha'] ?? 'branco';
    $mesRef      = date('Y-m', strtotime($dataVenda));

    $compBase64 = "";
    if (!empty($_FILES['comprovante']['tmp_name']) && $_FILES['comprovante']['error'] === UPLOAD_ERR_OK) {
        $tipo = $_FILES['comprovante']['type'] ?: 'image/jpeg';
        $dados = base64_encode(file_get_contents($_FILES['comprovante']['tmp_name']));
        $compBase64 = "data:$tipo;base64,$dados";
    }

    $stmt = $conn->prepare("INSERT INTO vendas_motos 
        (data_venda, vendedor, modo_venda, chassi, modelo_moto, cliente, regiao, valor, valor_financiado, banco, forma_pagamento, moto_entrada, custo_emplacamento, custo_capacete, total, observacoes, cor_linha, comprovante, mes_referencia) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param(
        "sssssssddsssdddssss",
        $dataVenda, $vendedor, $modoVenda, $chassi, $modelo, $cliente, $regiao,
        $valor, $valorFinanc, $banco, $formaPagto, $motoEntrada,
        $custoEmp, $custoCap, $total, $obs, $corLinha, $compBase64, $mesRef
    );
    if ($stmt->execute()) {
        if (!empty($chassi)) {
            $stmtEst = $conn->prepare("UPDATE estoque_motos SET status_estoque = 'Vendida' WHERE chassi = ?");
            $stmtEst->bind_param("s", $chassi);
            $stmtEst->execute();
        }
        $msg = "Venda lançada e estoque atualizado automaticamente!";
    }
}
// 2. Editar Linha Existente na Planilha (Suporta AJAX instantâneo)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_venda_moto'])) {
    $id          = (int)$_POST['id_venda'];
    $dataVenda   = $_POST['data_venda'];
    $vendedor    = trim($_POST['vendedor'] ?? '');
    $modoVenda   = trim($_POST['modo_venda'] ?? '');
    $chassi      = strtoupper(trim($_POST['chassi'] ?? ''));
    $modelo      = trim($_POST['modelo_moto'] ?? '');
    $cliente     = trim($_POST['cliente'] ?? '');
    $regiao      = trim($_POST['regiao'] ?? '');
    $valor       = limparMoedaBR($_POST['valor'] ?? '0');
    $valorFinanc = limparMoedaBR($_POST['valor_financiado'] ?? '0');
    $banco       = trim($_POST['banco'] ?? '');
    $formaPagto  = trim($_POST['forma_pagamento'] ?? '');
    $motoEntrada = trim($_POST['moto_entrada'] ?? '');
    $custoEmp    = limparMoedaBR($_POST['custo_emplacamento'] ?? '0');
    $custoCap    = limparMoedaBR($_POST['custo_capacete'] ?? '0');
    $total       = limparMoedaBR($_POST['total'] ?? '0');
    $obs         = trim($_POST['observacoes'] ?? '');
    $corLinha    = $_POST['cor_linha'] ?? 'branco';
    $mesRef      = date('Y-m', strtotime($dataVenda));

    $stmt = $conn->prepare("UPDATE vendas_motos SET 
        data_venda=?, vendedor=?, modo_venda=?, chassi=?, modelo_moto=?, cliente=?, regiao=?, 
        valor=?, valor_financiado=?, banco=?, forma_pagamento=?, moto_entrada=?, 
        custo_emplacamento=?, custo_capacete=?, total=?, observacoes=?, cor_linha=?, mes_referencia=? 
        WHERE id=?");
    $stmt->bind_param(
        "sssssssddsssdddsssi",
        $dataVenda, $vendedor, $modoVenda, $chassi, $modelo, $cliente, $regiao,
        $valor, $valorFinanc, $banco, $formaPagto, $motoEntrada,
        $custoEmp, $custoCap, $total, $obs, $corLinha, $mesRef, $id
    );
    $stmt->execute();

    if (!empty($chassi)) {
        $stmtEst = $conn->prepare("UPDATE estoque_motos SET status_estoque = 'Vendida' WHERE chassi = ?");
        $stmtEst->bind_param("s", $chassi);
        $stmtEst->execute();
    }

    if (isset($_POST['ajax_editar'])) {
        exit('OK');
    }
    $msg = "Registro #$id atualizado!";
}

// 3. Excluir Venda (Devolve a moto para 'Disponível' no estoque automaticamente)
if (isset($_REQUEST['excluir_venda'])) {
    $idDel = (int)$_REQUEST['excluir_venda'];
    $qChassiDel = $conn->query("SELECT chassi FROM vendas_motos WHERE id = $idDel")->fetch_assoc();
    $chassiDevolver = trim($qChassiDel['chassi'] ?? '');

    $conn->query("DELETE FROM vendas_motos WHERE id = $idDel");

    if (!empty($chassiDevolver)) {
        $stmtDev = $conn->prepare("UPDATE estoque_motos SET status_estoque = 'Disponível' WHERE chassi = ?");
        $stmtDev->bind_param("s", $chassiDevolver);
        $stmtDev->execute();
    }

    if (isset($_POST['ajax_excluir'])) {
        exit('OK');
    }
    $msg = "Venda removida e moto devolvida ao estoque.";
}

// Contadores de Estoque
$qContEst = $conn->query("SELECT 
    COALESCE(SUM(CASE WHEN status_estoque='Disponível' THEN 1 ELSE 0 END), 0) AS disponiveis,
    COALESCE(SUM(CASE WHEN status_estoque='Vendida' THEN 1 ELSE 0 END), 0) AS vendidas
    FROM estoque_motos")->fetch_assoc();

// Lista completa do estoque (Disponíveis primeiro)
$listaEstoqueMotos = $conn->query("SELECT * FROM estoque_motos ORDER BY FIELD(status_estoque, 'Disponível', 'Vendida'), id DESC");

// Lista apenas das disponíveis para preenchimento rápido no formulário de venda
$motosDisponiveisSelect = $conn->query("SELECT chassi, modelo_moto, ano, cor FROM estoque_motos WHERE status_estoque = 'Disponível' ORDER BY modelo_moto ASC, id DESC");

// Indicadores Financeiros da Loja no Período
$qResumoLoja = $conn->query("SELECT 
    COUNT(*) AS qtd,
    COALESCE(SUM(total), 0) AS faturamento,
    COALESCE(SUM(custo_emplacamento + custo_capacete), 0) AS custos_extras
    FROM vendas_motos WHERE $condicaoPeriodo")->fetch_assoc();

$vendasEdit = $conn->query("SELECT id, data_venda, vendedor, modo_venda, chassi, modelo_moto, cliente, regiao, valor, valor_financiado, banco, forma_pagamento, moto_entrada, custo_emplacamento, custo_capacete, total, observacoes, cor_linha FROM vendas_motos WHERE $condicaoPeriodo ORDER BY data_venda DESC, id DESC");
$bancosOpcoes = ['Santander', 'Pan', 'Altis', 'Fontecred', 'C6', 'Motrix', 'Bradesco', 'BV', 'Cheque', 'À Vista / Sem Banco'];
?>
<style>
.aba-hover-card {
    border-radius: 10px;
    margin-bottom: 16px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    transition: all 0.25s ease;
    background: #fff;
    border: 2px solid transparent;
}
.aba-hover-header {
    padding: 15px 20px;
    color: #fff;
    display: flex;
    justify-content: space-between;
    align-items: center;
    cursor: pointer;
    user-select: none;
}
.aba-hover-header h3 {
    margin: 0;
    font-size: 1.08em;
    color: #fff;
}
.aba-hover-header small {
    color: rgba(255,255,255,0.88);
    display: block;
    margin-top: 2px;
}
.aba-hover-badge {
    background: rgba(255,255,255,0.22);
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 0.78em;
    font-weight: 700;
    white-space: nowrap;
}
.aba-hover-body {
    display: none;
    padding: 18px;
    background: #fff;
}
.aba-hover-card.aberta .aba-hover-body {
    display: block;
}

.tema-azul { border-color: #2563eb; }
.tema-azul .aba-hover-header { background: linear-gradient(135deg, #1d4ed8, #3b82f6); }

.tema-verde { border-color: #16a34a; }
.tema-verde .aba-hover-header { background: linear-gradient(135deg, #15803d, #22c55e); }

.tema-vermelho { border-color: #dc2626; }
.tema-vermelho .aba-hover-header { background: linear-gradient(135deg, #b91c1c, #ef4444); }

.tema-roxo { border-color: #7c3aed; }
.tema-roxo .aba-hover-header { background: linear-gradient(135deg, #5b21b6, #8b5cf6); }
</style>

<div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
    <div>
        <h2 style="margin:0;">Administração Comercial — Loja de Motos</h2>
        <small style="color:#64748b;">Passe o mouse sobre qualquer aba colorida abaixo para abrir (<?= htmlspecialchars($textoPeriodo) ?>)</small>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <a href="loja.php?aba=adm&bloquear_adm=1<?= $queryPeriodoUrl ?>" class="btn" style="background:#e5e7eb; color:#111;">Bloquear Adm</a>
    </div>
</div>

<?php if($msg): ?><div class="badge bg-concluido" style="padding:12px; margin-bottom:16px; display:block;"><?= $msg ?></div><?php endif; ?>
<?php if($erro): ?><div class="alerta-erro" style="margin-bottom:16px;"><?= $erro ?></div><?php endif; ?>

<div class="grid-4" style="margin-bottom:18px;">
    <div class="card" style="margin-bottom:0; border-top-color:#0284c7;">
        <span style="font-size:0.8em; color:#64748b; font-weight:700;">ESTOQUE DISPONÍVEL</span><br>
        <strong id="kpiEstDisp" style="font-size:1.45em; color:#0369a1;"><?= (int)$qContEst['disponiveis'] ?> motos</strong>
    </div>
    <div class="card" style="margin-bottom:0; border-top-color:#2563eb;">
        <span style="font-size:0.8em; color:#64748b; font-weight:700;">MOTOS VENDIDAS (PERÍODO)</span><br>
        <strong id="kpiQtdAdm" style="font-size:1.45em; color:#1e3a8a;"><?= (int)$qResumoLoja['qtd'] ?> unid.</strong>
    </div>
    <div class="card" style="margin-bottom:0; border-top-color:#16a34a;">
        <span style="font-size:0.8em; color:#64748b; font-weight:700;">FATURAMENTO TOTAL (PERÍODO)</span><br>
        <strong style="font-size:1.45em; color:#15803d;"><?= formatarRS($qResumoLoja['faturamento']) ?></strong>
    </div>
    <div class="card" style="margin-bottom:0; border-top-color:#dc2626;">
        <span style="font-size:0.8em; color:#64748b; font-weight:700;">EMPLACAMENTO + CAPACETES</span><br>
        <strong style="font-size:1.45em; color:#dc2626;"><?= formatarRS($qResumoLoja['custos_extras']) ?></strong>
    </div>
</div>

<!-- ABA 1 (AZUL): LANÇAR ESTOQUE DE MOTOS -->
<div class="aba-hover-card tema-azul" id="abaCardEstNovo">
    <div class="aba-hover-header">
        <div>
            <h3>+ Lançar Nova Moto no Estoque</h3>
            <small>Cadastre Chassi, Modelo, Ano e Cor — fica disponível na hora na aba Estoque</small>
        </div>
        <span class="aba-hover-badge">Passe o mouse para abrir</span>
    </div>
    <div class="aba-hover-body">
        <form method="POST" action="loja.php?aba=adm<?= $queryPeriodoUrl ?>">
            <input type="hidden" name="lancar_estoque_moto" value="1">
            <div class="grid-4">
                <div>
                    <label>Chassi da Moto *</label>
                    <input type="text" name="chassi_estoque" required placeholder="Ex: 99HSHF175..." style="text-transform:uppercase;">
                </div>
                <div>
                    <label>Modelo da Moto *</label>
                    <input type="text" name="modelo_estoque" required placeholder="Ex: SHI 175 EFI">
                </div>
                <div>
                    <label>Ano (Fab/Mod) *</label>
                    <input type="text" name="ano_estoque" required placeholder="Ex: 2026/2026">
                </div>
                <div>
                    <label>Cor da Moto *</label>
                    <select name="cor_estoque" required>
                        <option value="">-- Selecione a cor --</option>
                        <?php foreach ($coresMotosOpcoes as $corOpt): ?>
                            <option value="<?= $corOpt ?>"><?= $corOpt ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-azul" style="width:100%; padding:11px; font-weight:bold;">Cadastrar Moto no Estoque</button>
        </form>
    </div>
</div>
<!-- ABA 2 (VERDE): GERENCIAR E EDITAR ESTOQUE DE MOTOS -->
<div class="aba-hover-card tema-verde" id="abaCardEstLista">
    <div class="aba-hover-header">
        <div>
            <h3>Estoque de Motos Cadastradas (Editar / Conferir Baixas)</h3>
            <small><?= (int)$qContEst['disponiveis'] ?> disponível(is) | <?= (int)$qContEst['vendidas'] ?> vendida(s) automaticamente</small>
        </div>
        <span class="aba-hover-badge">Passe o mouse para abrir</span>
    </div>
    <div class="aba-hover-body">
        <div class="excel-wrap" style="max-height: 60vh; overflow-y: auto;">
            <table class="excel-table">
                <thead style="position: sticky; top: 0; z-index: 5;">
                    <tr>
                        <th>Chassi</th>
                        <th>Modelo</th>
                        <th>Ano</th>
                        <th>Cor da Moto</th>
                        <th>Status Estoque</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$listaEstoqueMotos || $listaEstoqueMotos->num_rows === 0): ?>
                        <tr><td colspan="6" style="text-align:center; padding:18px; color:#6b7280;">Nenhuma moto cadastrada no estoque ainda.</td></tr>
                    <?php else: ?>
                        <?php while($em = $listaEstoqueMotos->fetch_assoc()): 
                            $fidEst = "edit_est_m_" . $em['id'];
                            $isVendida = ($em['status_estoque'] === 'Vendida');
                            $corAtual = trim($em['cor'] ?? '');
                        ?>
                        <tr id="est-linha-<?= $em['id'] ?>" style="background:<?= $isVendida ? '#fef2f2' : '#f0fdf4' ?>;">
                            <td>
                                <form id="<?= $fidEst ?>" method="POST" action="loja.php?aba=adm<?= $queryPeriodoUrl ?>" onsubmit="return salvarLinhaEstoqueRapido(event, <?= $em['id'] ?>)">
                                    <input type="hidden" name="editar_estoque_moto" value="1">
                                    <input type="hidden" name="id_estoque" value="<?= $em['id'] ?>">
                                </form>
                                <input form="<?= $fidEst ?>" type="text" name="chassi" value="<?= htmlspecialchars($em['chassi']) ?>" style="text-transform:uppercase; font-weight:bold;">
                            </td>
                            <td><input form="<?= $fidEst ?>" type="text" name="modelo_moto" value="<?= htmlspecialchars($em['modelo_moto']) ?>"></td>
                            <td><input form="<?= $fidEst ?>" type="text" name="ano" value="<?= htmlspecialchars($em['ano'] ?? '') ?>" style="width:95px;"></td>
                            <td>
                                <select form="<?= $fidEst ?>" name="cor" style="width:120px;">
                                    <?php foreach ($coresMotosOpcoes as $corOpt): ?>
                                        <option value="<?= $corOpt ?>" <?= strcasecmp($corAtual, $corOpt) === 0 ? 'selected' : '' ?>><?= $corOpt ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <select form="<?= $fidEst ?>" name="status_estoque" style="font-weight:bold; color:<?= $isVendida ? '#dc2626' : '#15803d' ?>;">
                                    <option value="Disponível" <?= !$isVendida ? 'selected' : '' ?>>Disponível</option>
                                    <option value="Vendida" <?= $isVendida ? 'selected' : '' ?>>Vendida</option>
                                </select>
                            </td>
                            <td style="white-space:nowrap;">
                                <button id="btn-salvar-est-<?= $em['id'] ?>" form="<?= $fidEst ?>" type="submit" class="btn-verde" style="padding:4px 8px; font-size:0.8em;">Salvar</button>
                                <button type="button" class="btn btn-vermelho" style="padding:4px 8px; font-size:0.8em;" onclick="excluirEstoqueRapido(<?= $em['id'] ?>, '<?= $em['status_estoque'] ?>')">Excluir</button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<!-- ABA 3 (VERMELHA): LANÇAR NOVA VENDA NA PLANILHA -->
<div class="aba-hover-card tema-vermelho" id="abaCardVendaNova">
    <div class="aba-hover-header">
        <div>
            <h3>+ Lançar Nova Venda na Planilha</h3>
            <small>Ao selecionar ou informar o chassi, a moto é baixada automaticamente do estoque</small>
        </div>
        <span class="aba-hover-badge">Passe o mouse para abrir</span>
    </div>
    <div class="aba-hover-body">
        <form id="formNovaVendaMoto" method="POST" action="loja.php?aba=adm<?= $queryPeriodoUrl ?>" enctype="multipart/form-data">
            <input type="hidden" name="lancar_venda_moto" value="1">

            <div style="background:#f8fafc; padding:10px 12px; border-radius:6px; border:1px solid #cbd5e1; margin-bottom:14px;">
                <label style="color:#0369a1; font-weight:bold;">Selecionar Moto do Estoque Disponível (Preenchimento Automático)</label>
                <select id="selectMotoEstoqueVenda" onchange="preencherDadosMotoEstoque(this)" style="margin-bottom:0;">
                    <option value="">-- Selecione uma moto disponível ou digite manualmente abaixo --</option>
                    <?php if ($motosDisponiveisSelect): while($md = $motosDisponiveisSelect->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($md['chassi']) ?>" data-modelo="<?= htmlspecialchars($md['modelo_moto']) ?>" data-ano="<?= htmlspecialchars($md['ano'] ?? '') ?>" data-cor="<?= htmlspecialchars($md['cor'] ?? '') ?>">
                            <?= htmlspecialchars($md['modelo_moto']) ?> | Cor: <?= htmlspecialchars($md['cor'] ?: '-') ?> | Ano: <?= htmlspecialchars($md['ano'] ?: '-') ?> | Chassi: <?= htmlspecialchars($md['chassi']) ?>
                        </option>
                    <?php endwhile; endif; ?>
                </select>
            </div>

            <div class="grid-4">
                <div>
                    <label>Data da Venda</label>
                    <input type="date" name="data_venda" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div>
                    <label>Vendedor</label>
                    <input type="text" name="vendedor" required placeholder="Ex: Lilian / Daniel / GG">
                </div>
                <div>
                    <label>Modo de Venda</label>
                    <select name="modo_venda">
                        <option value="Presencial">Presencial</option>
                        <option value="On-line">On-line</option>
                    </select>
                </div>
                <div>
                    <label>Cor da Linha</label>
                    <select name="cor_linha">
                        <option value="branco">Branco (Padrão)</option>
                        <option value="verde">Verde (Conferido)</option>
                        <option value="amarelo">Amarelo (Pendente)</option>
                        <option value="azul">Azul (Documentação)</option>
                        <option value="vermelho">Vermelho (Atenção)</option>
                    </select>
                </div>
            </div>

            <div class="grid-4">
                <div>
                    <label>Chassi (Baixa Auto no Estoque)</label>
                    <input type="text" id="inputChassiVenda" name="chassi" placeholder="Ex: 99HSHF175..." style="text-transform:uppercase;">
                </div>
                <div>
                    <label>Modelo da Moto</label>
                    <input type="text" id="inputModeloVenda" name="modelo_moto" required placeholder="Ex: SHI 175 EFI">
                </div>
                <div>
                    <label>Cliente</label>
                    <input type="text" name="cliente" required placeholder="Nome completo">
                </div>
                <div>
                    <label>Região / Cidade</label>
                    <input type="text" name="regiao" placeholder="Ex: Divinópolis">
                </div>
            </div>

            <div class="grid-4">
                <div>
                    <label>Valor da Moto (R$)</label>
                    <input type="number" step="0.01" name="valor" required placeholder="0.00">
                </div>
                <div>
                    <label>Valor Financiado (R$)</label>
                    <input type="number" step="0.01" name="valor_financiado" value="0" placeholder="0.00">
                </div>
                <div>
                    <label>Banco</label>
                    <select name="banco">
                        <?php foreach ($bancosOpcoes as $b): ?>
                            <option value="<?= $b ?>"><?= $b ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Forma de Pagamento</label>
                    <input type="text" name="forma_pagamento" placeholder="Ex: Financiamento + Entrada / Pix">
                </div>
            </div>

            <div class="grid-4">
                <div>
                    <label>Moto na Entrada</label>
                    <input type="text" name="moto_entrada" placeholder="Ex: Titan 160 - 10k">
                </div>
                <div>
                    <label>Custo Emplacamento (R$)</label>
                    <input type="number" step="0.01" name="custo_emplacamento" value="0">
                </div>
                <div>
                    <label>Custo Capacete (R$)</label>
                    <input type="number" step="0.01" name="custo_capacete" value="0">
                </div>
                <div>
                    <label>Valor Total Recebido (R$)</label>
                    <input type="number" step="0.01" name="total" placeholder="Igual ao valor se vazio">
                </div>
            </div>

            <div class="grid-2">
                <div>
                    <label>Observações</label>
                    <input type="text" id="inputObsVenda" name="observacoes" placeholder="Detalhes da negociação, entrega ou brinde">
                </div>
                <div>
                    <label>Comprovante (Imagem ou PDF)</label>
                    <input type="file" name="comprovante" accept="image/*,.pdf">
                </div>
            </div>

            <button type="submit" class="btn-shineray">Salvar Venda na Planilha</button>
        </form>
    </div>
</div>
<!-- ABA 4 (ROXA): EDIÇÃO DIRETA DA PLANILHA DE VENDAS -->
<div class="aba-hover-card tema-roxo" id="abaCardPlanilhaVendas">
    <div class="aba-hover-header">
        <div>
            <h3>Edição Direta da Planilha de Vendas (<?= htmlspecialchars($textoPeriodo) ?>)</h3>
            <small>Altere qualquer célula e clique em Salvar na linha correspondente</small>
        </div>
        <span class="aba-hover-badge">Passe o mouse para abrir</span>
    </div>
    <div class="aba-hover-body">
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
                        <th>Entrada</th>
                        <th>Emplac.</th>
                        <th>Capac.</th>
                        <th>Total</th>
                        <th>Obs.</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$vendasEdit || $vendasEdit->num_rows === 0): ?>
                        <tr><td colspan="18" style="text-align:center; padding:20px; color:#6b7280;">Nenhuma venda neste período.</td></tr>
                    <?php else: ?>
                        <?php while($v = $vendasEdit->fetch_assoc()): 
                            $fid = "edit_vm_" . $v['id'];
                            $classeCor = "cor-" . ($v['cor_linha'] ?: 'branco');
                        ?>
                        <tr id="adm-linha-<?= $v['id'] ?>" class="<?= $classeCor ?>">
                            <td>
                                <form id="<?= $fid ?>" method="POST" action="loja.php?aba=adm<?= $queryPeriodoUrl ?>" onsubmit="return salvarLinhaAdmRapido(event, <?= $v['id'] ?>)">
                                    <input type="hidden" name="editar_venda_moto" value="1">
                                    <input type="hidden" name="id_venda" value="<?= $v['id'] ?>">
                                </form>
                                <select form="<?= $fid ?>" name="cor_linha" style="min-width:55px;" onchange="document.getElementById('adm-linha-<?= $v['id'] ?>').className='cor-'+this.value;">
                                    <option value="branco" <?= $v['cor_linha']==='branco'?'selected':'' ?>>⬜</option>
                                    <option value="verde" <?= $v['cor_linha']==='verde'?'selected':'' ?>>🟩</option>
                                    <option value="amarelo" <?= $v['cor_linha']==='amarelo'?'selected':'' ?>>🟨</option>
                                    <option value="azul" <?= $v['cor_linha']==='azul'?'selected':'' ?>>🟦</option>
                                    <option value="vermelho" <?= $v['cor_linha']==='vermelho'?'selected':'' ?>>🟥</option>
                                </select>
                            </td>
                            <td><input form="<?= $fid ?>" type="date" name="data_venda" value="<?= $v['data_venda'] ?>"></td>
                            <td><input form="<?= $fid ?>" type="text" name="vendedor" value="<?= htmlspecialchars($v['vendedor']) ?>"></td>
                            <td><input form="<?= $fid ?>" type="text" name="modo_venda" value="<?= htmlspecialchars($v['modo_venda']) ?>"></td>
                            <td><input form="<?= $fid ?>" type="text" name="chassi" value="<?= htmlspecialchars($v['chassi']) ?>"></td>
                            <td><input form="<?= $fid ?>" type="text" name="modelo_moto" value="<?= htmlspecialchars($v['modelo_moto']) ?>"></td>
                            <td><input form="<?= $fid ?>" type="text" name="cliente" value="<?= htmlspecialchars($v['cliente']) ?>"></td>
                            <td><input form="<?= $fid ?>" type="text" name="regiao" value="<?= htmlspecialchars($v['regiao']) ?>"></td>
                            <td><input form="<?= $fid ?>" type="number" step="0.01" name="valor" value="<?= $v['valor'] ?>"></td>
                            <td><input form="<?= $fid ?>" type="number" step="0.01" name="valor_financiado" value="<?= $v['valor_financiado'] ?>"></td>
                            <td>
                                <select form="<?= $fid ?>" name="banco">
                                    <?php foreach ($bancosOpcoes as $b): ?>
                                        <option value="<?= $b ?>" <?= $v['banco']===$b?'selected':'' ?>><?= $b ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input form="<?= $fid ?>" type="text" name="forma_pagamento" value="<?= htmlspecialchars($v['forma_pagamento']) ?>"></td>
                            <td><input form="<?= $fid ?>" type="text" name="moto_entrada" value="<?= htmlspecialchars($v['moto_entrada']) ?>"></td>
                            <td><input form="<?= $fid ?>" type="number" step="0.01" name="custo_emplacamento" value="<?= $v['custo_emplacamento'] ?>"></td>
                            <td><input form="<?= $fid ?>" type="number" step="0.01" name="custo_capacete" value="<?= $v['custo_capacete'] ?>"></td>
                            <td><input form="<?= $fid ?>" type="number" step="0.01" name="total" value="<?= $v['total'] ?>"></td>
                            <td><input form="<?= $fid ?>" type="text" name="observacoes" value="<?= htmlspecialchars($v['observacoes']) ?>"></td>
                            <td style="white-space:nowrap;">
                                <button id="btn-salvar-<?= $v['id'] ?>" form="<?= $fid ?>" type="submit" class="btn-verde" style="padding:4px 8px; font-size:0.8em;">Salvar</button>
                                <button type="button" class="btn btn-vermelho" style="padding:4px 8px; font-size:0.8em;" onclick="excluirVendaAdmRapido(<?= $v['id'] ?>, this)">Excluir</button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
document.querySelectorAll('.aba-hover-card').forEach(card => {
    const badge = card.querySelector('.aba-hover-badge');

    card.addEventListener('mouseenter', () => {
        card.classList.add('aberta');
        if (badge) badge.textContent = 'Aberta';
    });

    card.addEventListener('mouseleave', () => {
        if (card.contains(document.activeElement) && ['INPUT', 'SELECT', 'TEXTAREA'].includes(document.activeElement.tagName)) {
            return;
        }
        card.classList.remove('aberta');
        if (badge) badge.textContent = 'Passe o mouse para abrir';
    });

    const header = card.querySelector('.aba-hover-header');
    if (header) {
        header.addEventListener('click', () => {
            card.classList.toggle('aberta');
            if (badge) badge.textContent = card.classList.contains('aberta') ? 'Aberta' : 'Passe o mouse para abrir';
        });
    }
});

function preencherDadosMotoEstoque(sel) {
    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;
    const chassi = opt.value;
    const modelo = opt.getAttribute('data-modelo') || '';
    const ano    = opt.getAttribute('data-ano') || '';
    const cor    = opt.getAttribute('data-cor') || '';

    document.getElementById('inputChassiVenda').value = chassi;
    document.getElementById('inputModeloVenda').value = modelo + (ano ? ' (' + ano + ')' : '');
    const obsInput = document.getElementById('inputObsVenda');
    if (obsInput && cor && !obsInput.value) {
        obsInput.value = 'Cor: ' + cor;
    }
}

function salvarLinhaEstoqueRapido(e, idEst) {
    e.preventDefault();
    const form = document.getElementById('edit_est_m_' + idEst);
    const btn  = document.getElementById('btn-salvar-est-' + idEst);
    const dados = new FormData(form);
    dados.append('ajax_editar_estoque', '1');

    if (btn) { btn.textContent = '...'; btn.disabled = true; }

    fetch('loja.php?aba=adm<?= $queryPeriodoUrl ?>', { method: 'POST', body: dados })
        .then(r => r.text())
        .then(() => {
            if (btn) {
                btn.textContent = 'Salvo ✓';
                btn.disabled = false;
                setTimeout(() => { btn.textContent = 'Salvar'; }, 1800);
            }
        });
    return false;
}

function excluirEstoqueRapido(idEst, statusAtual) {
    if (!confirm('Remover esta moto do estoque permanentemente?')) return;

    const linha = document.getElementById('est-linha-' + idEst);
    if (linha) {
        linha.style.opacity = '0.35';
        linha.style.pointerEvents = 'none';
    }

    const dados = new FormData();
    dados.append('excluir_estoque_moto', idEst);
    dados.append('ajax_excluir_estoque', '1');

    fetch('loja.php?aba=adm<?= $queryPeriodoUrl ?>', { method: 'POST', body: dados })
        .then(r => r.text())
        .then(() => {
            if (linha) linha.remove();
            if (statusAtual === 'Disponível') {
                const kpiEst = document.getElementById('kpiEstDisp');
                if (kpiEst) {
                    const atual = parseInt(kpiEst.textContent) || 0;
                    if (atual > 0) kpiEst.textContent = (atual - 1) + ' motos';
                }
            }
        });
}

function salvarLinhaAdmRapido(e, idVenda) {
    e.preventDefault();
    const form = document.getElementById('edit_vm_' + idVenda);
    const btn  = document.getElementById('btn-salvar-' + idVenda);
    const dados = new FormData(form);
    dados.append('ajax_editar', '1');

    if (btn) { btn.textContent = '...'; btn.disabled = true; }

    fetch('loja.php?aba=adm<?= $queryPeriodoUrl ?>', { method: 'POST', body: dados })
        .then(r => r.text())
        .then(() => {
            if (btn) {
                btn.textContent = 'Salvo ✓';
                btn.disabled = false;
                setTimeout(() => { btn.textContent = 'Salvar'; }, 1800);
            }
        });
    return false;
}

function excluirVendaAdmRapido(idVenda, botao) {
    if (!confirm('Excluir esta venda permanentemente?')) return;

    const linha = document.getElementById('adm-linha-' + idVenda);
    if (linha) {
        linha.style.opacity = '0.35';
        linha.style.pointerEvents = 'none';
    }

    const dados = new FormData();
    dados.append('excluir_venda', idVenda);
    dados.append('ajax_excluir', '1');

    fetch('loja.php?aba=adm<?= $queryPeriodoUrl ?>', { method: 'POST', body: dados })
        .then(r => r.text())
        .then(() => {
            if (linha) linha.remove();
            const kpi = document.getElementById('kpiQtdAdm');
            if (kpi) {
                const atual = parseInt(kpi.textContent) || 0;
                if (atual > 0) kpi.textContent = (atual - 1) + ' unid.';
            }
        });
}
</script>
