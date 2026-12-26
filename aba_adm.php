<?php
// Trava de senha Hadade
if (isset($_POST['senha_adm'])) {
    if ($_POST['senha_adm'] === 'Hadade') {
        $_SESSION['adm_liberado'] = true;
    } else {
        $erroSenha = "Senha incorreta.";
    }
}

if (isset($_GET['bloquear_adm'])) {
    unset($_SESSION['adm_liberado']);
    echo "<script>location.href='?aba=adm';</script>";
    exit;
}

if (empty($_SESSION['adm_liberado'])):
?>
<div class="card" style="max-width:400px; margin: 70px auto; text-align:center;">
    <h2>Acesso Restrito — Adm</h2>
    <p style="color:#6b7280; font-size:0.9em;">Informe a senha administrativa para acessar o painel financeiro e o lançamento de estoque.</p>
    <?php if(!empty($erroSenha)): ?><div class="alerta-erro"><?= $erroSenha ?></div><?php endif; ?>
    <form method="POST">
        <input type="password" name="senha_adm" placeholder="Senha" required autofocus>
        <button type="submit" class="btn-shineray" style="width:100%;">ACESSAR PAINEL ADM</button>
    </form>
</div>
<?php
return;
endif;

// Garante que a coluna 'observacao' exista em ordens_servico e vendas_produtos
$chkObsOS = $conn->query("SHOW COLUMNS FROM ordens_servico LIKE 'observacao'");
if ($chkObsOS && $chkObsOS->num_rows === 0) {
    $conn->query("ALTER TABLE ordens_servico ADD COLUMN observacao TEXT NULL");
}
$chkObsVP = $conn->query("SHOW COLUMNS FROM vendas_produtos LIKE 'observacao'");
if ($chkObsVP && $chkObsVP->num_rows === 0) {
    $conn->query("ALTER TABLE vendas_produtos ADD COLUMN observacao TEXT NULL");
}

// Filtro Global de Mês e Ano (padrão: mês e ano atuais; '0' exibe todos)
$filtroMes = isset($_GET['f_mes']) ? (int)$_GET['f_mes'] : (int)date('m');
$filtroAno = isset($_GET['f_ano']) ? (int)$_GET['f_ano'] : (int)date('Y');

// Controle de exibição das seções
$ver_fin = isset($_GET['ver_fin']) ? (int)$_GET['ver_fin'] : 1;
$ver_est = isset($_GET['ver_est']) ? (int)$_GET['ver_est'] : 0;
$ver_vp  = isset($_GET['ver_vp'])  ? (int)$_GET['ver_vp']  : 0;
$ver_os  = isset($_GET['ver_os'])  ? (int)$_GET['ver_os']  : 0;

function urlAdm($extras = []) {
    global $ver_fin, $ver_est, $ver_vp, $ver_os, $filtroMes, $filtroAno;
    $base = [
        'aba'     => 'adm',
        'f_mes'   => $filtroMes,
        'f_ano'   => $filtroAno,
        'ver_fin' => $ver_fin,
        'ver_est' => $ver_est,
        'ver_vp'  => $ver_vp,
        'ver_os'  => $ver_os,
    ];
    return '?' . http_build_query(array_merge($base, $extras));
}

function linkToggleAdm($campo, $valorAtual) {
    return urlAdm([$campo => $valorAtual ? 0 : 1]);
}

$msg = "";

// 1. LANÇAR PEÇA NO ESTOQUE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lancar_peca_adm'])) {
    $cod      = trim($_POST['codigo'] ?? '');
    $nome     = trim($_POST['nome_peca'] ?? '');
    $qtd      = (int)($_POST['quantidade'] ?? 1);
    $valCusto = (float)str_replace(',', '.', $_POST['valor_unitario'] ?? '0');
    $valVenda = (float)str_replace(',', '.', $_POST['valor_venda'] ?? '0');

    if ($valVenda <= 0 && $valCusto > 0) {
        $valVenda = round($valCusto * 2.30, 2);
    }

    $stmt = $conn->prepare("INSERT INTO estoque_pecas (codigo, nome_peca, quantidade, valor_unitario, valor_venda) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssidd", $cod, $nome, $qtd, $valCusto, $valVenda);
    $stmt->execute();
    $msg = "Peça lançada e já disponível na aba Estoque.";
}

// 2. EDIÇÃO RÁPIDA — ESTOQUE DE PEÇAS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_peca_rapido'])) {
    $id       = (int)$_POST['id'];
    $cod      = trim($_POST['codigo'] ?? '');
    $nome     = trim($_POST['nome_peca'] ?? '');
    $qtd      = (int)($_POST['quantidade'] ?? 0);
    $valCusto = (float)str_replace(',', '.', $_POST['valor_unitario'] ?? '0');
    $valVenda = (float)str_replace(',', '.', $_POST['valor_venda'] ?? '0');

    $stmt = $conn->prepare("UPDATE estoque_pecas SET codigo=?, nome_peca=?, quantidade=?, valor_unitario=?, valor_venda=? WHERE id=?");
    $stmt->bind_param("ssiddi", $cod, $nome, $qtd, $valCusto, $valVenda, $id);
    $stmt->execute();
    $msg = "Peça do estoque atualizada.";
}

if (isset($_GET['remover_peca'])) {
    $conn->query("DELETE FROM estoque_pecas WHERE id = " . (int)$_GET['remover_peca']);
    $msg = "Peça removida do estoque.";
}
// 3A. SALVAR OBSERVAÇÃO RÁPIDA — VENDA DIRETA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_obs_vp'])) {
    $id  = (int)$_POST['id'];
    $obs = trim($_POST['observacao'] ?? '');
    $stmt = $conn->prepare("UPDATE vendas_produtos SET observacao=? WHERE id=?");
    $stmt->bind_param("si", $obs, $id);
    $stmt->execute();
    $msg = "Observação da venda salva com sucesso.";
}

// 3B. EDIÇÃO RÁPIDA COMPLETA — VENDA DIRETA DE PRODUTO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_vp_rapido'])) {
    $id         = (int)$_POST['id'];
    $dataVenda  = $_POST['data_venda'];
    $canal      = trim($_POST['canal_venda']);
    $produto    = trim($_POST['nome_produto']);
    $qtd        = (int)$_POST['quantidade'];
    $valTotal   = (float)str_replace(',', '.', $_POST['valor_total']);
    $custoTotal = (float)str_replace(',', '.', $_POST['custo_total']);
    $obs        = trim($_POST['observacao'] ?? '');
    $lucro      = $valTotal - $custoTotal;

    $stmt = $conn->prepare("UPDATE vendas_produtos SET data_venda=?, canal_venda=?, nome_produto=?, quantidade=?, valor_total=?, custo_total=?, lucro=?, observacao=? WHERE id=?");
    $stmt->bind_param("sssidddsi", $dataVenda, $canal, $produto, $qtd, $valTotal, $custoTotal, $lucro, $obs, $id);
    $stmt->execute();
    $msg = "Venda direta atualizada com sucesso.";
}

// 4. EDIÇÃO RÁPIDA — PEÇA LANÇADA EM OS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_po_rapido'])) {
    $id         = (int)$_POST['id'];
    $osId       = (int)$_POST['os_id'];
    $nomePeca   = trim($_POST['nome_peca']);
    $qtd        = (int)$_POST['quantidade'];
    $vendaTotal = (float)str_replace(',', '.', $_POST['valor_venda_total']);
    $custoTotal = (float)str_replace(',', '.', $_POST['valor_total']);

    $stmt = $conn->prepare("UPDATE os_pecas_usadas SET nome_peca=?, quantidade=?, valor_venda_total=?, valor_total=? WHERE id=?");
    $stmt->bind_param("siddi", $nomePeca, $qtd, $vendaTotal, $custoTotal, $id);
    $stmt->execute();

    $conn->query("UPDATE ordens_servico SET custo_pecas_estoque = (SELECT COALESCE(SUM(valor_total),0) FROM os_pecas_usadas WHERE os_id = $osId) WHERE id = $osId");
    $msg = "Peça da OS #$osId atualizada.";
}

// 5A. SALVAR OBSERVAÇÃO RÁPIDA — ORDEM DE SERVIÇO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_obs_os'])) {
    $id  = (int)$_POST['id'];
    $obs = trim($_POST['observacao'] ?? '');
    $stmt = $conn->prepare("UPDATE ordens_servico SET observacao=? WHERE id=?");
    $stmt->bind_param("si", $obs, $id);
    $stmt->execute();
    $msg = "Observação da OS #$id salva com sucesso.";
}

// 5B. EDIÇÃO RÁPIDA COMPLETA — ORDEM DE SERVIÇO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_os_rapido'])) {
    $id         = (int)$_POST['id'];
    $dataEnt    = $_POST['data_entrada'];
    $cliente    = trim($_POST['cliente']);
    $modelo     = trim($_POST['modelo_moto']);
    $status     = trim($_POST['status']);
    $valServico = (float)str_replace(',', '.', $_POST['valor_servico']);
    $gastoExc   = (float)str_replace(',', '.', $_POST['gasto_excedente']);
    $obs        = trim($_POST['observacao'] ?? '');

    $stmt = $conn->prepare("UPDATE ordens_servico SET data_entrada=?, cliente=?, modelo_moto=?, status=?, valor_servico=?, gasto_excedente=?, observacao=? WHERE id=?");
    $stmt->bind_param("ssssddsi", $dataEnt, $cliente, $modelo, $status, $valServico, $gastoExc, $obs, $id);
    $stmt->execute();
    $msg = "Ordem de serviço #$id atualizada.";
}

// 6. SALVAR LOGOMARCA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_logo'])) {
    if (!empty($_FILES['logo']['tmp_name'])) {
        $tipo = $_FILES['logo']['type'] ?: 'image/png';
        $dados = base64_encode(file_get_contents($_FILES['logo']['tmp_name']));
        $logoBase64 = "data:$tipo;base64,$dados";
        $stmt = $conn->prepare("UPDATE config_oficina SET logo_path=? WHERE id=1");
        $stmt->bind_param("s", $logoBase64);
        $stmt->execute();
        $msg = "Logomarca atualizada com sucesso.";
    }
}
// Cláusulas WHERE do filtro de Mês/Ano
$whereOS = "1=1";
$whereVP = "1=1";
if ($filtroAno > 0) {
    $whereOS .= " AND YEAR(data_entrada) = $filtroAno";
    $whereVP .= " AND YEAR(data_venda) = $filtroAno";
}
if ($filtroMes > 0) {
    $whereOS .= " AND MONTH(data_entrada) = $filtroMes";
    $whereVP .= " AND MONTH(data_venda) = $filtroMes";
}

// Expressão SQL para calcular o VALOR DE VENDA das peças lançadas na OS
$sqlExprVendaPecaOS = "COALESCE(SUM(
    CASE 
        WHEN u.valor_venda_total > 0 THEN u.valor_venda_total
        WHEN e.valor_venda > 0 THEN (e.valor_venda * u.quantidade)
        ELSE ROUND(u.valor_total * 2.30, 2)
    END
), 0)";

// 1. SERVIÇOS OFICINA (Despesas debitam o VALOR DE VENDA das peças da OS + Gastos Excedentes)
$qFin = $conn->query("SELECT 
    COALESCE(SUM(CASE WHEN status='Concluído' THEN valor_servico ELSE 0 END), 0) AS faturamento,
    COALESCE(SUM(gasto_excedente), 0) AS gastos_extras
    FROM ordens_servico WHERE $whereOS")->fetch_assoc();

$whereOSJoin = str_replace("data_entrada", "o.data_entrada", $whereOS);
$qPecasVendaOS = $conn->query("SELECT 
    $sqlExprVendaPecaOS AS total_venda_pecas_os,
    COALESCE(SUM(u.valor_total), 0) AS total_custo_pecas_os
    FROM os_pecas_usadas u
    LEFT JOIN estoque_pecas e ON e.id = u.peca_id
    LEFT JOIN ordens_servico o ON o.id = u.os_id
    WHERE $whereOSJoin")->fetch_assoc();

// Verifica coluna de data em pos_venda_gastos
$colDataPV = 'data_gasto';
$chkCol = $conn->query("SHOW COLUMNS FROM pos_venda_gastos LIKE 'data_gasto'");
if (!$chkCol || $chkCol->num_rows === 0) {
    $chkCol2 = $conn->query("SHOW COLUMNS FROM pos_venda_gastos LIKE 'data'");
    $colDataPV = ($chkCol2 && $chkCol2->num_rows > 0) ? 'data' : '';
}
$wherePVFinal = "1=1";
if ($colDataPV !== '') {
    if ($filtroAno > 0) $wherePVFinal .= " AND YEAR($colDataPV) = $filtroAno";
    if ($filtroMes > 0) $wherePVFinal .= " AND MONTH($colDataPV) = $filtroMes";
}
$qPV = $conn->query("SELECT COALESCE(SUM(valor), 0) AS total_pv FROM pos_venda_gastos WHERE $wherePVFinal")->fetch_assoc();

$faturamentoOficina = (float)$qFin['faturamento'];
$vendaPecasNaOS     = (float)$qPecasVendaOS['total_venda_pecas_os'];
$gastosExtrasOS     = (float)$qFin['gastos_extras'];
$despesasOficina    = $vendaPecasNaOS + $gastosExtrasOS;
$custoPosVenda      = (float)$qPV['total_pv'];
$lucroOficina       = $faturamentoOficina - ($despesasOficina + $custoPosVenda);

// 2. PRODUTOS UNIFICADOS (Vendas Diretas + Peças Lançadas nos Serviços)
$qProdDireto = $conn->query("SELECT 
    COALESCE(SUM(valor_total), 0) AS fat_direto,
    COALESCE(SUM(custo_total), 0) AS custo_direto
    FROM vendas_produtos WHERE $whereVP")->fetch_assoc();

$fatProdDireto   = (float)$qProdDireto['fat_direto'];
$custoProdDireto = (float)$qProdDireto['custo_direto'];

$fatProdOS       = $vendaPecasNaOS;
$custoProdOS     = (float)$qPecasVendaOS['total_custo_pecas_os'];

$faturamentoProdutos = $fatProdDireto + $fatProdOS;
$despesasProdutos    = $custoProdDireto + $custoProdOS;
$lucroProdutos       = $faturamentoProdutos - $despesasProdutos;

// Consultas das listagens
$pecasLista = $conn->query("SELECT * FROM estoque_pecas ORDER BY id DESC");

$servicosLista = $conn->query("SELECT 
    o.id, o.data_entrada, o.cliente, o.modelo_moto, o.chassi, o.valor_servico, o.gasto_excedente, o.status, o.observacao,
    (LENGTH(o.comprovante_pagamento) > 0) AS tem_pagto,
    (LENGTH(o.comprovante_gasto) > 0) AS tem_gasto,
    (SELECT $sqlExprVendaPecaOS FROM os_pecas_usadas u LEFT JOIN estoque_pecas e ON e.id = u.peca_id WHERE u.os_id = o.id) AS valor_venda_pecas
    FROM ordens_servico o WHERE $whereOSJoin ORDER BY o.id DESC");

$vendasProdLista = $conn->query("SELECT id, data_venda, canal_venda, nome_produto, quantidade, valor_total, custo_total, lucro, observacao, (LENGTH(comprovante) > 0) AS tem_comp FROM vendas_produtos WHERE $whereVP ORDER BY data_venda DESC, id DESC");

$pecasOsLista = $conn->query("SELECT u.*, e.valor_venda AS estoque_venda, o.cliente, o.modelo_moto, o.data_entrada FROM os_pecas_usadas u LEFT JOIN estoque_pecas e ON e.id = u.peca_id LEFT JOIN ordens_servico o ON o.id = u.os_id WHERE $whereOSJoin ORDER BY u.id DESC");

$mesesNomes = [
    0 => 'Todos os Meses',
    1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
    5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
    9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
];
$editEstId = isset($_GET['edit_est']) ? (int)$_GET['edit_est'] : 0;
$editVpId  = isset($_GET['edit_vp'])  ? (int)$_GET['edit_vp']  : 0;
$editPoId  = isset($_GET['edit_po'])  ? (int)$_GET['edit_po']  : 0;
$editOsId  = isset($_GET['edit_os'])  ? (int)$_GET['edit_os']  : 0;
?>
<div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
    <div>
        <h2 style="margin:0;">Painel Administrativo — SISTEMA G3</h2>
        <small style="color:#6b7280;">Exibindo dados de: <strong><?= $mesesNomes[$filtroMes] ?> / <?= $filtroAno > 0 ? $filtroAno : 'Todos os Anos' ?></strong></small>
    </div>

    <form method="GET" style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin:0;">
        <input type="hidden" name="aba" value="adm">
        <input type="hidden" name="ver_fin" value="<?= $ver_fin ?>">
        <input type="hidden" name="ver_est" value="<?= $ver_est ?>">
        <input type="hidden" name="ver_vp" value="<?= $ver_vp ?>">
        <input type="hidden" name="ver_os" value="<?= $ver_os ?>">

        <select name="f_mes" style="margin:0; padding:8px 10px; min-width:140px;">
            <?php foreach($mesesNomes as $numM => $nomeM): ?>
                <option value="<?= $numM ?>" <?= $filtroMes === $numM ? 'selected' : '' ?>><?= $nomeM ?></option>
            <?php endforeach; ?>
        </select>

        <select name="f_ano" style="margin:0; padding:8px 10px; min-width:110px;">
            <option value="0" <?= $filtroAno === 0 ? 'selected' : '' ?>>Todos Anos</option>
            <?php for($a = (int)date('Y') + 1; $a >= 2023; $a--): ?>
                <option value="<?= $a ?>" <?= $filtroAno === $a ? 'selected' : '' ?>><?= $a ?></option>
            <?php endfor; ?>
        </select>

        <button type="submit" class="btn-shineray" style="padding:8px 14px;">Filtrar Período</button>
        <a href="?aba=adm&bloquear_adm=1" class="btn" style="background:#e5e7eb; color:#111; padding:8px 12px;">Bloquear Adm</a>
    </form>
</div>

<?php if($msg): ?><div class="badge bg-concluido" style="padding:12px; margin-bottom:18px; display:block;"><?= $msg ?></div><?php endif; ?>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
        <div>
            <h3 style="margin:0;">Resumo Financeiro Geral (Oficina e Produtos)</h3>
            <small style="color:#64748b;">Faturamento bruto, despesas debitadas e lucro líquido do período</small>
        </div>
        <a href="<?= linkToggleAdm('ver_fin', $ver_fin) ?>" class="btn <?= $ver_fin ? 'btn-laranja' : 'btn-shineray' ?>">
            <?= $ver_fin ? 'Ocultar' : 'Visualizar' ?>
        </a>
    </div>

    <?php if ($ver_fin): ?>
    <div class="grid-2">
        <div style="background:#f8fafc; padding:16px; border-radius:8px; border:1px solid #e2e8f0;">
            <h4 style="margin-top:0; color:#0f172a; border-bottom:2px solid #cbd5e1; padding-bottom:8px;">Serviços Oficina</h4>

            <div style="padding:14px; background:#e0f2fe; border-left:4px solid #0284c7; margin-bottom:10px; border-radius:4px;">
                <span style="font-size:0.85em; color:#334155;">Faturamento Bruto (Serviços Concluídos)</span><br>
                <strong style="font-size:1.35em; color:#0369a1;"><?= formatarRS($faturamentoOficina) ?></strong>
            </div>

            <div style="padding:14px; background:#fee2e2; border-left:4px solid #dc2626; margin-bottom:10px; border-radius:4px;">
                <span style="font-size:0.85em; color:#334155;">Total de Despesas (Peças pelo Valor de Venda + Gastos Extras)</span><br>
                <strong style="font-size:1.35em; color:#dc2626;">- <?= formatarRS($despesasOficina) ?></strong>
                <div style="font-size:0.78em; color:#475569; margin-top:4px;">
                    Peças (Valor Venda): <strong><?= formatarRS($vendaPecasNaOS) ?></strong> | Gastos Extras: <strong><?= formatarRS($gastosExtrasOS) ?></strong>
                </div>
            </div>

            <div style="padding:14px; background:#ffedd5; border-left:4px solid #ea580c; margin-bottom:10px; border-radius:4px;">
                <span style="font-size:0.85em; color:#334155;">Custos Pós-Venda (Garantia / Cortesia)</span><br>
                <strong style="font-size:1.35em; color:#ea580c;">- <?= formatarRS($custoPosVenda) ?></strong>
            </div>

            <div style="padding:14px; background:#0f766e; color:#fff; border-radius:6px;">
                <span style="font-size:0.85em; color:#ccfbf1;">Lucro Líquido — Oficina</span><br>
                <strong style="font-size:1.45em; color:<?= $lucroOficina >= 0 ? '#ffffff' : '#fecaca' ?>;"><?= formatarRS($lucroOficina) ?></strong>
            </div>
        </div>

        <div style="background:#f8fafc; padding:16px; border-radius:8px; border:1px solid #e2e8f0;">
            <h4 style="margin-top:0; color:#0f172a; border-bottom:2px solid #cbd5e1; padding-bottom:8px;">Produtos (Vendas + Serviços)</h4>

            <div style="padding:14px; background:#dcfce7; border-left:4px solid #16a34a; margin-bottom:10px; border-radius:4px;">
                <span style="font-size:0.85em; color:#334155;">Faturamento Bruto Total (Vendas + Peças em OS)</span><br>
                <strong style="font-size:1.35em; color:#15803d;"><?= formatarRS($faturamentoProdutos) ?></strong>
                <div style="font-size:0.78em; color:#475569; margin-top:4px;">
                    Vendas Diretas: <strong><?= formatarRS($fatProdDireto) ?></strong> | Peças em Serviços: <strong><?= formatarRS($fatProdOS) ?></strong>
                </div>
            </div>

            <div style="padding:14px; background:#fee2e2; border-left:4px solid #dc2626; margin-bottom:10px; border-radius:4px;">
                <span style="font-size:0.85em; color:#334155;">Total de Despesas (Custo de Compra das Peças)</span><br>
                <strong style="font-size:1.35em; color:#dc2626;">- <?= formatarRS($despesasProdutos) ?></strong>
                <div style="font-size:0.78em; color:#475569; margin-top:4px;">
                    Custo Vendas: <strong><?= formatarRS($custoProdDireto) ?></strong> | Custo Peças OS: <strong><?= formatarRS($custoProdOS) ?></strong>
                </div>
            </div>

            <div style="padding:14px; background:#16171a; color:#fff; border-radius:6px;">
                <span style="font-size:0.85em; color:#9ca3af;">Lucro Líquido — Produtos (Geral)</span><br>
                <strong style="font-size:1.45em; color:<?= $lucroProdutos >= 0 ? '#4ade80' : '#f87171' ?>;"><?= formatarRS($lucroProdutos) ?></strong>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
        <div>
            <h3 style="margin:0;">Cadastro e Controle de Estoque de Produtos</h3>
            <small style="color:#64748b;">Abastecimento e edição rápida de peças para loja, Mercado Livre e oficina</small>
        </div>
        <a href="<?= linkToggleAdm('ver_est', $ver_est) ?>" class="btn <?= $ver_est ? 'btn-laranja' : 'btn-shineray' ?>">
            <?= $ver_est ? 'Ocultar' : 'Visualizar' ?>
        </a>
    </div>

    <?php if ($ver_est): ?>
    <form method="POST" action="<?= urlAdm(['ver_est' => 1]) ?>" class="grid-3">
        <input type="hidden" name="lancar_peca_adm" value="1">
        <div>
            <label>Código / Referência</label>
            <input type="text" name="codigo" placeholder="Ex: SH-102">
        </div>
        <div>
            <label>Nome da Peça / Produto</label>
            <input type="text" name="nome_peca" required placeholder="Ex: Kit Relação Completo">
        </div>
        <div>
            <label>Quantidade</label>
            <input type="number" name="quantidade" min="1" value="1" required>
        </div>
        <div>
            <label>Valor de Custo Unitário (R$)</label>
            <input type="number" step="0.01" name="valor_unitario" required placeholder="0.00">
        </div>
        <div>
            <label>Valor de Venda Unitário (R$)</label>
            <input type="number" step="0.01" name="valor_venda" placeholder="Automático (+130%) se vazio">
        </div>
        <div style="display:flex; align-items:flex-end;">
            <button type="submit" class="btn-shineray" style="width:100%;">Adicionar ao Estoque</button>
        </div>
    </form>

    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr><th>Código</th><th>Peça</th><th>Qtd. Disp.</th><th>Custo Unit.</th><th>Venda Unit.</th><th>Ações</th></tr>
            </thead>
            <tbody>
                <?php while($p = $pecasLista->fetch_assoc()): 
                    $vVenda = (float)$p['valor_venda'] > 0 ? (float)$p['valor_venda'] : round((float)$p['valor_unitario'] * 2.30, 2);
                    $formEstId = "form_est_" . $p['id'];
                ?>
                <?php if ($editEstId === (int)$p['id']): ?>
                <tr style="background:#fef9c3;">
                    <td>
                        <form id="<?= $formEstId ?>" method="POST" action="<?= urlAdm(['ver_est' => 1]) ?>" style="margin:0;">
                            <input type="hidden" name="editar_peca_rapido" value="1">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                        </form>
                        <input form="<?= $formEstId ?>" type="text" name="codigo" value="<?= htmlspecialchars($p['codigo']) ?>" style="margin:0; padding:6px; width:80px;">
                    </td>
                    <td><input form="<?= $formEstId ?>" type="text" name="nome_peca" value="<?= htmlspecialchars($p['nome_peca']) ?>" required style="margin:0; padding:6px;"></td>
                    <td><input form="<?= $formEstId ?>" type="number" name="quantidade" value="<?= $p['quantidade'] ?>" required style="margin:0; padding:6px; width:65px;"></td>
                    <td><input form="<?= $formEstId ?>" type="number" step="0.01" name="valor_unitario" value="<?= $p['valor_unitario'] ?>" required style="margin:0; padding:6px; width:85px;"></td>
                    <td><input form="<?= $formEstId ?>" type="number" step="0.01" name="valor_venda" value="<?= $vVenda ?>" required style="margin:0; padding:6px; width:85px;"></td>
                    <td style="white-space:nowrap;">
                        <button form="<?= $formEstId ?>" type="submit" class="btn btn-verde" style="padding:5px 10px; font-size:0.8em;">Salvar</button>
                        <a href="<?= urlAdm(['ver_est' => 1]) ?>" class="btn" style="background:#e5e7eb; color:#111; padding:5px 8px; font-size:0.8em;">Cancelar</a>
                    </td>
                </tr>
                <?php else: ?>
                <tr>
                    <td><?= htmlspecialchars($p['codigo']) ?></td>
                    <td><strong><?= htmlspecialchars($p['nome_peca']) ?></strong></td>
                    <td><?= $p['quantidade'] ?> un.</td>
                    <td><?= formatarRS($p['valor_unitario']) ?></td>
                    <td style="color:#15803d;"><strong><?= formatarRS($vVenda) ?></strong></td>
                    <td style="white-space:nowrap;">
                        <a href="<?= urlAdm(['ver_est' => 1, 'edit_est' => $p['id']]) ?>" class="btn btn-azul" style="padding:5px 10px; font-size:0.8em;">Editar</a>
                        <a href="<?= urlAdm(['ver_est' => 1, 'remover_peca' => $p['id']]) ?>" class="btn btn-vermelho" style="padding:5px 10px; font-size:0.8em;" onclick="return confirm('Remover esta peça?')">Excluir</a>
                    </td>
                </tr>
                <?php endif; ?>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
        <div>
            <h3 style="margin:0;">Movimentação Completa de Produtos (Vendas + Serviços)</h3>
            <small style="color:#64748b;">Edição rápida, observações e despesas debitadas nas vendas diretas e peças de OS</small>
        </div>
        <a href="<?= linkToggleAdm('ver_vp', $ver_vp) ?>" class="btn <?= $ver_vp ? 'btn-laranja' : 'btn-shineray' ?>">
            <?= $ver_vp ? 'Ocultar' : 'Visualizar' ?>
        </a>
    </div>

    <?php if ($ver_vp): ?>
    <h4 style="margin-bottom:6px; color:#1e293b;">Vendas Diretas (Loja Física e Mercado Livre)</h4>
    <div style="overflow-x:auto; margin-bottom:20px;">
        <table>
            <thead>
                <tr><th>Data</th><th>Canal</th><th>Produto</th><th>Qtd.</th><th>Total Venda</th><th>Custo</th><th>Lucro</th><th>Observação</th><th>Anexo</th><th>Ação</th></tr>
            </thead>
            <tbody>
                <?php if (!$vendasProdLista || $vendasProdLista->num_rows === 0): ?>
                    <tr><td colspan="10" style="text-align:center; color:#6b7280;">Nenhuma venda direta registrada neste período.</td></tr>
                <?php endif; ?>
                <?php while($vp = $vendasProdLista->fetch_assoc()): 
                    $formVpId = "form_vp_" . $vp['id'];
                ?>
                <?php if ($editVpId === (int)$vp['id']): ?>
                <tr style="background:#fef9c3;">
                    <td>
                        <form id="<?= $formVpId ?>" method="POST" action="<?= urlAdm(['ver_vp' => 1]) ?>" style="margin:0;">
                            <input type="hidden" name="editar_vp_rapido" value="1">
                            <input type="hidden" name="id" value="<?= $vp['id'] ?>">
                        </form>
                        <input form="<?= $formVpId ?>" type="date" name="data_venda" value="<?= $vp['data_venda'] ?>" required style="margin:0; padding:6px;">
                    </td>
                    <td>
                        <select form="<?= $formVpId ?>" name="canal_venda" style="margin:0; padding:6px;">
                            <option value="Loja Física" <?= $vp['canal_venda']==='Loja Física'?'selected':'' ?>>Loja Física</option>
                            <option value="Mercado Livre" <?= $vp['canal_venda']==='Mercado Livre'?'selected':'' ?>>Mercado Livre</option>
                        </select>
                    </td>
                    <td><input form="<?= $formVpId ?>" type="text" name="nome_produto" value="<?= htmlspecialchars($vp['nome_produto']) ?>" required style="margin:0; padding:6px;"></td>
                    <td><input form="<?= $formVpId ?>" type="number" name="quantidade" value="<?= $vp['quantidade'] ?>" required style="margin:0; padding:6px; width:65px;"></td>
                    <td><input form="<?= $formVpId ?>" type="number" step="0.01" name="valor_total" value="<?= $vp['valor_total'] ?>" required style="margin:0; padding:6px; width:85px;"></td>
                    <td><input form="<?= $formVpId ?>" type="number" step="0.01" name="custo_total" value="<?= $vp['custo_total'] ?>" required style="margin:0; padding:6px; width:85px;"></td>
                    <td><em>Auto</em></td>
                    <td><input form="<?= $formVpId ?>" type="text" name="observacao" value="<?= htmlspecialchars($vp['observacao'] ?? '') ?>" placeholder="Digite..." style="margin:0; padding:6px; min-width:140px;"></td>
                    <td>—</td>
                    <td style="white-space:nowrap;">
                        <button form="<?= $formVpId ?>" type="submit" class="btn btn-verde" style="padding:5px 10px; font-size:0.8em;">Salvar</button>
                        <a href="<?= urlAdm(['ver_vp' => 1]) ?>" class="btn" style="background:#e5e7eb; color:#111; padding:5px 8px; font-size:0.8em;">Cancelar</a>
                    </td>
                </tr>
                <?php else: ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($vp['data_venda'])) ?></td>
                    <td><span class="badge" style="background:<?= $vp['canal_venda']==='Mercado Livre' ? '#eab308; color:#111' : '#0984e3' ?>;"><?= htmlspecialchars($vp['canal_venda']) ?></span></td>
                    <td><strong><?= htmlspecialchars($vp['nome_produto']) ?></strong></td>
                    <td><?= $vp['quantidade'] ?> un.</td>
                    <td><strong><?= formatarRS($vp['valor_total']) ?></strong></td>
                    <td style="color:#d90429;">- <?= formatarRS($vp['custo_total']) ?></td>
                    <td style="color:#198754;"><strong><?= formatarRS($vp['lucro']) ?></strong></td>
                    <td>
                        <form id="<?= $formVpId ?>" method="POST" action="<?= urlAdm(['ver_vp' => 1]) ?>" style="margin:0;">
                            <input type="hidden" name="salvar_obs_vp" value="1">
                            <input type="hidden" name="id" value="<?= $vp['id'] ?>">
                        </form>
                        <input form="<?= $formVpId ?>" type="text" name="observacao" value="<?= htmlspecialchars($vp['observacao'] ?? '') ?>" placeholder="Adicionar obs..." style="margin:0; padding:5px 8px; min-width:150px; font-size:0.85em;">
                    </td>
                    <td>
                        <?php if(!empty($vp['tem_comp'])): ?>
                            <a href="ver_anexo.php?id=<?= $vp['id'] ?>&tipo=venda_produto" target="_blank" class="btn btn-azul" style="padding:4px 8px; font-size:0.8em;">Ver Anexo</a>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td style="white-space:nowrap;">
                        <button form="<?= $formVpId ?>" type="submit" class="btn btn-verde" style="padding:4px 8px; font-size:0.8em;">Salvar</button>
                        <a href="<?= urlAdm(['ver_vp' => 1, 'edit_vp' => $vp['id']]) ?>" class="btn btn-azul" style="padding:4px 8px; font-size:0.8em;">Editar</a>
                    </td>
                </tr>
                <?php endif; ?>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <h4 style="margin-bottom:6px; color:#1e293b;">Peças Lançadas nos Serviços da Oficina (OS)</h4>
    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr><th>Data OS</th><th>OS / Cliente / Moto</th><th>Peça</th><th>Qtd.</th><th>Valor de Venda</th><th>Custo Pago</th><th>Lucro Peça</th><th>Ação</th></tr>
            </thead>
            <tbody>
                <?php if (!$pecasOsLista || $pecasOsLista->num_rows === 0): ?>
                    <tr><td colspan="8" style="text-align:center; color:#6b7280;">Nenhuma peça utilizada em ordens de serviço neste período.</td></tr>
                <?php endif; ?>
                <?php while($po = $pecasOsLista->fetch_assoc()): 
                    $vVendaItem = (float)$po['valor_venda_total'] > 0
                        ? (float)$po['valor_venda_total']
                        : (((float)$po['estoque_venda'] > 0 ? (float)$po['estoque_venda'] : round((float)$po['valor_total'] * 2.30, 2)) * (int)$po['quantidade']);
                    $vCustoItem = (float)$po['valor_total'];
                    $vLucroItem = $vVendaItem - $vCustoItem;
                    $formPoId = "form_po_" . $po['id'];
                ?>
                <?php if ($editPoId === (int)$po['id']): ?>
                <tr style="background:#fef9c3;">
                    <td>
                        <form id="<?= $formPoId ?>" method="POST" action="<?= urlAdm(['ver_vp' => 1]) ?>" style="margin:0;">
                            <input type="hidden" name="editar_po_rapido" value="1">
                            <input type="hidden" name="id" value="<?= $po['id'] ?>">
                            <input type="hidden" name="os_id" value="<?= $po['os_id'] ?>">
                        </form>
                        <?= $po['data_entrada'] ? date('d/m/Y', strtotime($po['data_entrada'])) : '-' ?>
                    </td>
                    <td><strong>OS #<?= $po['os_id'] ?></strong> — <?= htmlspecialchars($po['cliente'] ?? '') ?></td>
                    <td><input form="<?= $formPoId ?>" type="text" name="nome_peca" value="<?= htmlspecialchars($po['nome_peca']) ?>" required style="margin:0; padding:6px;"></td>
                    <td><input form="<?= $formPoId ?>" type="number" name="quantidade" value="<?= $po['quantidade'] ?>" required style="margin:0; padding:6px; width:65px;"></td>
                    <td><input form="<?= $formPoId ?>" type="number" step="0.01" name="valor_venda_total" value="<?= $vVendaItem ?>" required style="margin:0; padding:6px; width:90px;"></td>
                    <td><input form="<?= $formPoId ?>" type="number" step="0.01" name="valor_total" value="<?= $vCustoItem ?>" required style="margin:0; padding:6px; width:90px;"></td>
                    <td><em>Auto</em></td>
                    <td style="white-space:nowrap;">
                        <button form="<?= $formPoId ?>" type="submit" class="btn btn-verde" style="padding:5px 10px; font-size:0.8em;">Salvar</button>
                        <a href="<?= urlAdm(['ver_vp' => 1]) ?>" class="btn" style="background:#e5e7eb; color:#111; padding:5px 8px; font-size:0.8em;">Cancelar</a>
                    </td>
                </tr>
                <?php else: ?>
                <tr>
                    <td><?= $po['data_entrada'] ? date('d/m/Y', strtotime($po['data_entrada'])) : '-' ?></td>
                    <td><strong>OS #<?= $po['os_id'] ?></strong> — <?= htmlspecialchars($po['cliente'] ?? '') ?> <small>(<?= htmlspecialchars($po['modelo_moto'] ?? '') ?>)</small></td>
                    <td><strong><?= htmlspecialchars($po['nome_peca']) ?></strong></td>
                    <td><?= $po['quantidade'] ?> un.</td>
                    <td><strong><?= formatarRS($vVendaItem) ?></strong></td>
                    <td style="color:#d90429;">- <?= formatarRS($vCustoItem) ?></td>
                    <td style="color:#198754;"><strong><?= formatarRS($vLucroItem) ?></strong></td>
                    <td>
                        <a href="<?= urlAdm(['ver_vp' => 1, 'edit_po' => $po['id']]) ?>" class="btn btn-azul" style="padding:4px 8px; font-size:0.8em;">Editar</a>
                    </td>
                </tr>
                <?php endif; ?>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
        <div>
            <h3 style="margin:0;">Histórico Financeiro por Serviço e Comprovantes</h3>
            <small style="color:#64748b;">Despesas debitam o valor de venda das peças utilizadas + gastos extras</small>
        </div>
        <a href="<?= linkToggleAdm('ver_os', $ver_os) ?>" class="btn <?= $ver_os ? 'btn-laranja' : 'btn-shineray' ?>">
            <?= $ver_os ? 'Ocultar' : 'Visualizar' ?>
        </a>
    </div>

    <?php if ($ver_os): ?>
    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Cliente / Moto</th>
                    <th>Status</th>
                    <th>Cobrado</th>
                    <th>Despesas</th>
                    <th>Lucro</th>
                    <th>Observação</th>
                    <th>Anexos</th>
                    <th>Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$servicosLista || $servicosLista->num_rows === 0): ?>
                    <tr><td colspan="9" style="text-align:center; color:#6b7280;">Nenhuma ordem de serviço registrada neste período.</td></tr>
                <?php endif; ?>
                <?php while($s = $servicosLista->fetch_assoc()): 
                    $despesaOS = (float)$s['valor_venda_pecas'] + (float)$s['gasto_excedente'];
                    $lucroOS   = (float)$s['valor_servico'] - $despesaOS;
                    $formOsId  = "form_os_" . $s['id'];
                ?>
                <?php if ($editOsId === (int)$s['id']): ?>
                <tr style="background:#fef9c3;">
                    <td>
                        <form id="<?= $formOsId ?>" method="POST" action="<?= urlAdm(['ver_os' => 1]) ?>" style="margin:0;">
                            <input type="hidden" name="editar_os_rapido" value="1">
                            <input type="hidden" name="id" value="<?= $s['id'] ?>">
                        </form>
                        <input form="<?= $formOsId ?>" type="date" name="data_entrada" value="<?= $s['data_entrada'] ?>" required style="margin:0; padding:6px;">
                    </td>
                    <td>
                        <input form="<?= $formOsId ?>" type="text" name="cliente" value="<?= htmlspecialchars($s['cliente']) ?>" required style="margin:0 0 4px 0; padding:5px;">
                        <input form="<?= $formOsId ?>" type="text" name="modelo_moto" value="<?= htmlspecialchars($s['modelo_moto']) ?>" required style="margin:0; padding:5px;">
                    </td>
                    <td>
                        <select form="<?= $formOsId ?>" name="status" style="margin:0; padding:6px;">
                            <option value="Na Fila" <?= $s['status']==='Na Fila'?'selected':'' ?>>Na Fila</option>
                            <option value="Em Andamento" <?= $s['status']==='Em Andamento'?'selected':'' ?>>Em Andamento</option>
                            <option value="Concluído" <?= $s['status']==='Concluído'?'selected':'' ?>>Concluído</option>
                        </select>
                    </td>
                    <td><input form="<?= $formOsId ?>" type="number" step="0.01" name="valor_servico" value="<?= $s['valor_servico'] ?>" required style="margin:0; padding:6px; width:90px;"></td>
                    <td>
                        <small style="display:block; color:#64748b;">Peças: <?= formatarRS($s['valor_venda_pecas']) ?></small>
                        <input form="<?= $formOsId ?>" type="number" step="0.01" name="gasto_excedente" value="<?= $s['gasto_excedente'] ?>" placeholder="Gasto extra" style="margin:2px 0 0 0; padding:5px; width:90px;">
                    </td>
                    <td><em>Auto</em></td>
                    <td><input form="<?= $formOsId ?>" type="text" name="observacao" value="<?= htmlspecialchars($s['observacao'] ?? '') ?>" placeholder="Digite..." style="margin:0; padding:6px; min-width:160px;"></td>
                    <td>—</td>
                    <td style="white-space:nowrap;">
                        <button form="<?= $formOsId ?>" type="submit" class="btn btn-verde" style="padding:5px 10px; font-size:0.8em;">Salvar</button>
                        <a href="<?= urlAdm(['ver_os' => 1]) ?>" class="btn" style="background:#e5e7eb; color:#111; padding:5px 8px; font-size:0.8em;">Cancelar</a>
                    </td>
                </tr>
                <?php else: ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($s['data_entrada'])) ?></td>
                    <td><strong><?= htmlspecialchars($s['cliente']) ?></strong><br><small><?= htmlspecialchars($s['modelo_moto']) ?> (<?= htmlspecialchars($s['chassi']) ?>)</small></td>
                    <td><span class="badge <?= $s['status']==='Concluído'?'bg-concluido':'bg-fila' ?>"><?= $s['status'] ?></span></td>
                    <td><?= formatarRS($s['valor_servico']) ?></td>
                    <td style="color:#d90429;">
                        - <?= formatarRS($despesaOS) ?>
                        <?php if((float)$s['valor_venda_pecas'] > 0 || (float)$s['gasto_excedente'] > 0): ?>
                            <br><small style="color:#64748b;">(Peças: <?= formatarRS($s['valor_venda_pecas']) ?> | Extra: <?= formatarRS($s['gasto_excedente']) ?>)</small>
                        <?php endif; ?>
                    </td>
                    <td style="color:#198754;"><strong><?= formatarRS($lucroOS) ?></strong></td>
                    <td>
                        <form id="<?= $formOsId ?>" method="POST" action="<?= urlAdm(['ver_os' => 1]) ?>" style="margin:0;">
                            <input type="hidden" name="salvar_obs_os" value="1">
                            <input type="hidden" name="id" value="<?= $s['id'] ?>">
                        </form>
                        <input form="<?= $formOsId ?>" type="text" name="observacao" value="<?= htmlspecialchars($s['observacao'] ?? '') ?>" placeholder="Digitar observação..." style="margin:0; padding:6px 8px; min-width:160px; font-size:0.85em;">
                    </td>
                    <td style="white-space:nowrap;">
                        <?php if(!empty($s['tem_pagto'])): ?><a href="ver_anexo.php?id=<?= $s['id'] ?>&tipo=pagto" target="_blank" class="btn btn-verde" style="padding:4px 8px; font-size:0.8em;">Pagamento</a><?php endif; ?>
                        <?php if(!empty($s['tem_gasto'])): ?><a href="ver_anexo.php?id=<?= $s['id'] ?>&tipo=gasto" target="_blank" class="btn btn-laranja" style="padding:4px 8px; font-size:0.8em;">Nota Gasto</a><?php endif; ?>
                    </td>
                    <td style="white-space:nowrap;">
                        <button form="<?= $formOsId ?>" type="submit" class="btn btn-verde" style="padding:4px 8px; font-size:0.8em;">Salvar</button>
                        <a href="<?= urlAdm(['ver_os' => 1, 'edit_os' => $s['id']]) ?>" class="btn btn-azul" style="padding:4px 8px; font-size:0.8em;">Editar</a>
                    </td>
                </tr>
                <?php endif; ?>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Logomarca (Laudo PDF)</h3>
    <form method="POST" action="<?= urlAdm() ?>" enctype="multipart/form-data" class="grid-2">
        <input type="hidden" name="salvar_logo" value="1">
        <div>
            <label>Arquivo da Logomarca (PNG ou JPG)</label>
            <input type="file" name="logo" accept="image/*" required>
        </div>
        <div style="display:flex; align-items:flex-end;">
            <button type="submit" class="btn-verde">Salvar Logomarca</button>
        </div>
    </form>
</div>