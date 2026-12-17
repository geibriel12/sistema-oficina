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

// Controle de exibição das seções
$ver_fin = isset($_GET['ver_fin']) ? (int)$_GET['ver_fin'] : 1;
$ver_est = isset($_GET['ver_est']) ? (int)$_GET['ver_est'] : 0;
$ver_vp  = isset($_GET['ver_vp'])  ? (int)$_GET['ver_vp']  : 0;
$ver_os  = isset($_GET['ver_os'])  ? (int)$_GET['ver_os']  : 0;

function linkToggleAdm($campo, $valorAtual, $fin, $est, $vp, $os) {
    $params = [
        'aba'     => 'adm',
        'ver_fin' => $campo === 'ver_fin' ? ($valorAtual ? 0 : 1) : $fin,
        'ver_est' => $campo === 'ver_est' ? ($valorAtual ? 0 : 1) : $est,
        'ver_vp'  => $campo === 'ver_vp'  ? ($valorAtual ? 0 : 1) : $vp,
        'ver_os'  => $campo === 'ver_os'  ? ($valorAtual ? 0 : 1) : $os,
    ];
    return '?' . http_build_query($params);
}

$msg = "";

// Lançar peça no estoque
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

if (isset($_GET['remover_peca'])) {
    $conn->query("DELETE FROM estoque_pecas WHERE id = " . (int)$_GET['remover_peca']);
    $msg = "Peça removida do estoque.";
}

// Salvar Logomarca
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
// 1. SERVIÇOS OFICINA (Faturamento - Despesas OS - Custos Pós-Venda)
$qFin = $conn->query("SELECT 
    COALESCE(SUM(CASE WHEN status='Concluído' THEN valor_servico ELSE 0 END), 0) AS faturamento,
    COALESCE(SUM(custo_pecas_estoque + gasto_excedente), 0) AS despesas
    FROM ordens_servico")->fetch_assoc();

$qPV = $conn->query("SELECT COALESCE(SUM(valor), 0) AS total_pv FROM pos_venda_gastos")->fetch_assoc();

$faturamentoOficina = (float)$qFin['faturamento'];
$despesasOficina    = (float)$qFin['despesas'];
$custoPosVenda      = (float)$qPV['total_pv'];
$lucroOficina       = $faturamentoOficina - ($despesasOficina + $custoPosVenda);

// 2. PRODUTOS UNIFICADOS (Vendas Diretas + Peças Lançadas nos Serviços pelo VALOR DE VENDA)
$qProdDireto = $conn->query("SELECT 
    COALESCE(SUM(valor_total), 0) AS fat_direto,
    COALESCE(SUM(custo_total), 0) AS custo_direto
    FROM vendas_produtos")->fetch_assoc();

$qProdOS = $conn->query("SELECT 
    COALESCE(SUM(
        CASE 
            WHEN u.valor_venda_total > 0 THEN u.valor_venda_total
            WHEN e.valor_venda > 0 THEN (e.valor_venda * u.quantidade)
            ELSE ROUND(u.valor_total * 2.30, 2)
        END
    ), 0) AS fat_os,
    COALESCE(SUM(u.valor_total), 0) AS custo_os
    FROM os_pecas_usadas u
    LEFT JOIN estoque_pecas e ON e.id = u.peca_id")->fetch_assoc();

$fatProdDireto   = (float)$qProdDireto['fat_direto'];
$custoProdDireto = (float)$qProdDireto['custo_direto'];

$fatProdOS       = (float)$qProdOS['fat_os'];
$custoProdOS     = (float)$qProdOS['custo_os'];

$faturamentoProdutos = $fatProdDireto + $fatProdOS;
$despesasProdutos    = $custoProdDireto + $custoProdOS;
$lucroProdutos       = $faturamentoProdutos - $despesasProdutos;

// Consultas das listagens
$pecasLista      = $conn->query("SELECT * FROM estoque_pecas ORDER BY id DESC");
$servicosLista   = $conn->query("SELECT id, data_entrada, cliente, modelo_moto, chassi, valor_servico, custo_pecas_estoque, gasto_excedente, status, (LENGTH(comprovante_pagamento) > 0) AS tem_pagto, (LENGTH(comprovante_gasto) > 0) AS tem_gasto FROM ordens_servico ORDER BY id DESC");
$vendasProdLista = $conn->query("SELECT id, data_venda, canal_venda, nome_produto, quantidade, valor_total, custo_total, lucro, observacao, (LENGTH(comprovante) > 0) AS tem_comp FROM vendas_produtos ORDER BY data_venda DESC, id DESC");
$pecasOsLista    = $conn->query("SELECT u.*, e.valor_venda AS estoque_venda, o.cliente, o.modelo_moto, o.data_entrada FROM os_pecas_usadas u LEFT JOIN estoque_pecas e ON e.id = u.peca_id LEFT JOIN ordens_servico o ON o.id = u.os_id ORDER BY u.id DESC");
?>

<div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
    <div>
        <h2 style="margin:0;">Painel Administrativo — SISTEMA G3</h2>
        <small style="color:#6b7280;">Clique em Visualizar na aba desejada para abrir os dados</small>
    </div>
    <a href="?aba=adm&bloquear_adm=1" class="btn" style="background:#e5e7eb; color:#111;">Bloquear Aba Adm</a>
</div>

<?php if($msg): ?><div class="badge bg-concluido" style="padding:12px; margin-bottom:18px; display:block;"><?= $msg ?></div><?php endif; ?>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
        <div>
            <h3 style="margin:0;">Resumo Financeiro Geral (Oficina e Produtos)</h3>
            <small style="color:#64748b;">Faturamento bruto, despesas e lucro líquido separado por setor</small>
        </div>
        <a href="<?= linkToggleAdm('ver_fin', $ver_fin, $ver_fin, $ver_est, $ver_vp, $ver_os) ?>" class="btn <?= $ver_fin ? 'btn-laranja' : 'btn-shineray' ?>">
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
                <span style="font-size:0.85em; color:#334155;">Total de Despesas (Peças OS e Gastos Extras)</span><br>
                <strong style="font-size:1.35em; color:#dc2626;"><?= formatarRS($despesasOficina) ?></strong>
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
                <strong style="font-size:1.35em; color:#dc2626;"><?= formatarRS($despesasProdutos) ?></strong>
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
            <small style="color:#64748b;">Abastecimento de peças para venda na loja, Mercado Livre e uso na oficina</small>
        </div>
        <a href="<?= linkToggleAdm('ver_est', $ver_est, $ver_fin, $ver_est, $ver_vp, $ver_os) ?>" class="btn <?= $ver_est ? 'btn-laranja' : 'btn-shineray' ?>">
            <?= $ver_est ? 'Ocultar' : 'Visualizar' ?>
        </a>
    </div>

    <?php if ($ver_est): ?>
    <form method="POST" action="?aba=adm&ver_fin=<?= $ver_fin ?>&ver_est=1&ver_vp=<?= $ver_vp ?>&ver_os=<?= $ver_os ?>" class="grid-3">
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
                <tr><th>Código</th><th>Peça</th><th>Qtd. Disp.</th><th>Custo Unit.</th><th>Venda Unit.</th><th>Ação</th></tr>
            </thead>
            <tbody>
                <?php while($p = $pecasLista->fetch_assoc()): 
                    $vVenda = (float)$p['valor_venda'] > 0 ? (float)$p['valor_venda'] : round((float)$p['valor_unitario'] * 2.30, 2);
                ?>
                <tr>
                    <td><?= htmlspecialchars($p['codigo']) ?></td>
                    <td><strong><?= htmlspecialchars($p['nome_peca']) ?></strong></td>
                    <td><?= $p['quantidade'] ?> un.</td>
                    <td><?= formatarRS($p['valor_unitario']) ?></td>
                    <td style="color:#15803d;"><strong><?= formatarRS($vVenda) ?></strong></td>
                    <td><a href="?aba=adm&ver_fin=<?= $ver_fin ?>&ver_est=1&ver_vp=<?= $ver_vp ?>&ver_os=<?= $ver_os ?>&remover_peca=<?= $p['id'] ?>" class="btn btn-vermelho" style="padding:5px 10px; font-size:0.8em;" onclick="return confirm('Remover esta peça?')">Excluir</a></td>
                </tr>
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
            <small style="color:#64748b;">Detalhamento de todos os produtos vendidos na loja/ML e baixados nas OS da oficina</small>
        </div>
        <a href="<?= linkToggleAdm('ver_vp', $ver_vp, $ver_fin, $ver_est, $ver_vp, $ver_os) ?>" class="btn <?= $ver_vp ? 'btn-laranja' : 'btn-shineray' ?>">
            <?= $ver_vp ? 'Ocultar' : 'Visualizar' ?>
        </a>
    </div>

    <?php if ($ver_vp): ?>
    <h4 style="margin-bottom:6px; color:#1e293b;">Vendas Diretas (Loja Física e Mercado Livre)</h4>
    <div style="overflow-x:auto; margin-bottom:20px;">
        <table>
            <thead>
                <tr><th>Data</th><th>Canal</th><th>Produto</th><th>Qtd.</th><th>Total Venda</th><th>Custo</th><th>Lucro</th><th>Anexo</th></tr>
            </thead>
            <tbody>
                <?php if (!$vendasProdLista || $vendasProdLista->num_rows === 0): ?>
                    <tr><td colspan="8" style="text-align:center; color:#6b7280;">Nenhuma venda direta registrada.</td></tr>
                <?php endif; ?>
                <?php while($vp = $vendasProdLista->fetch_assoc()): ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($vp['data_venda'])) ?></td>
                    <td><span class="badge" style="background:<?= $vp['canal_venda']==='Mercado Livre' ? '#eab308; color:#111' : '#0984e3' ?>;"><?= htmlspecialchars($vp['canal_venda']) ?></span></td>
                    <td><strong><?= htmlspecialchars($vp['nome_produto']) ?></strong></td>
                    <td><?= $vp['quantidade'] ?> un.</td>
                    <td><strong><?= formatarRS($vp['valor_total']) ?></strong></td>
                    <td style="color:#d90429;"><?= formatarRS($vp['custo_total']) ?></td>
                    <td style="color:#198754;"><strong><?= formatarRS($vp['lucro']) ?></strong></td>
                    <td>
                        <?php if(!empty($vp['tem_comp'])): ?>
                            <a href="ver_anexo.php?id=<?= $vp['id'] ?>&tipo=venda_produto" target="_blank" class="btn btn-azul" style="padding:4px 8px; font-size:0.8em;">Ver Anexo</a>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <h4 style="margin-bottom:6px; color:#1e293b;">Peças Lançadas nos Serviços da Oficina (OS)</h4>
    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr><th>Data OS</th><th>OS / Cliente / Moto</th><th>Peça</th><th>Qtd.</th><th>Valor de Venda</th><th>Custo Pago</th><th>Lucro Peça</th></tr>
            </thead>
            <tbody>
                <?php if (!$pecasOsLista || $pecasOsLista->num_rows === 0): ?>
                    <tr><td colspan="7" style="text-align:center; color:#6b7280;">Nenhuma peça utilizada em ordens de serviço.</td></tr>
                <?php endif; ?>
                <?php while($po = $pecasOsLista->fetch_assoc()): 
                    $vVendaItem = (float)$po['valor_venda_total'] > 0
                        ? (float)$po['valor_venda_total']
                        : (((float)$po['estoque_venda'] > 0 ? (float)$po['estoque_venda'] : round((float)$po['valor_total'] * 2.30, 2)) * (int)$po['quantidade']);
                    $vCustoItem = (float)$po['valor_total'];
                    $vLucroItem = $vVendaItem - $vCustoItem;
                ?>
                <tr>
                    <td><?= $po['data_entrada'] ? date('d/m/Y', strtotime($po['data_entrada'])) : '-' ?></td>
                    <td><strong>OS #<?= $po['os_id'] ?></strong> — <?= htmlspecialchars($po['cliente'] ?? '') ?> <small>(<?= htmlspecialchars($po['modelo_moto'] ?? '') ?>)</small></td>
                    <td><strong><?= htmlspecialchars($po['nome_peca']) ?></strong></td>
                    <td><?= $po['quantidade'] ?> un.</td>
                    <td><strong><?= formatarRS($vVendaItem) ?></strong></td>
                    <td style="color:#d90429;"><?= formatarRS($vCustoItem) ?></td>
                    <td style="color:#198754;"><strong><?= formatarRS($vLucroItem) ?></strong></td>
                </tr>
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
            <small style="color:#64748b;">Ordens de serviço, despesas por moto e anexos de pagamento</small>
        </div>
        <a href="<?= linkToggleAdm('ver_os', $ver_os, $ver_fin, $ver_est, $ver_vp, $ver_os) ?>" class="btn <?= $ver_os ? 'btn-laranja' : 'btn-shineray' ?>">
            <?= $ver_os ? 'Ocultar' : 'Visualizar' ?>
        </a>
    </div>

    <?php if ($ver_os): ?>
    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr><th>Data</th><th>Cliente / Moto</th><th>Status</th><th>Cobrado</th><th>Despesas</th><th>Lucro</th><th>Anexos</th></tr>
            </thead>
            <tbody>
                <?php while($s = $servicosLista->fetch_assoc()): 
                    $custo = (float)$s['custo_pecas_estoque'] + (float)$s['gasto_excedente'];
                    $lucro = (float)$s['valor_servico'] - $custo;
                ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($s['data_entrada'])) ?></td>
                    <td><strong><?= htmlspecialchars($s['cliente']) ?></strong><br><small><?= htmlspecialchars($s['modelo_moto']) ?> (<?= htmlspecialchars($s['chassi']) ?>)</small></td>
                    <td><span class="badge <?= $s['status']==='Concluído'?'bg-concluido':'bg-fila' ?>"><?= $s['status'] ?></span></td>
                    <td><?= formatarRS($s['valor_servico']) ?></td>
                    <td style="color:#d90429;"><?= formatarRS($custo) ?></td>
                    <td style="color:#198754;"><strong><?= formatarRS($lucro) ?></strong></td>
                    <td>
                        <?php if(!empty($s['tem_pagto'])): ?><a href="ver_anexo.php?id=<?= $s['id'] ?>&tipo=pagto" target="_blank" class="btn btn-verde" style="padding:4px 8px; font-size:0.8em;">Pagamento</a><?php endif; ?>
                        <?php if(!empty($s['tem_gasto'])): ?><a href="ver_anexo.php?id=<?= $s['id'] ?>&tipo=gasto" target="_blank" class="btn btn-laranja" style="padding:4px 8px; font-size:0.8em;">Nota Gasto</a><?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Logomarca (Laudo PDF)</h3>
    <form method="POST" action="?aba=adm&ver_fin=<?= $ver_fin ?>&ver_est=<?= $ver_est ?>&ver_vp=<?= $ver_vp ?>&ver_os=<?= $ver_os ?>" enctype="multipart/form-data" class="grid-2">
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