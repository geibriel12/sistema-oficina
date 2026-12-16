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
<div class="card" style="max-width:400px; margin: 70px auto; text-align:center; border-top: 4px solid #d90429;">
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

// --- CONTROLE DE ABERTURA DAS SEÇÕES (TODAS OCULTAS POR PADRÃO) ---
$verFin = !empty($_GET['ver_fin']);
$verEst = !empty($_GET['ver_est']) || isset($_GET['editar_peca']) || isset($_POST['lancar_peca_adm']) || isset($_POST['editar_peca_adm']) || isset($_GET['remover_peca']);
$verVP  = !empty($_GET['ver_vp']);
$verOS  = !empty($_GET['ver_os']) || isset($_GET['remover_servico']);

function linkAdm($fin, $est, $vp, $os, $extra = '') {
    return "?aba=adm&ver_fin=" . ($fin ? 1 : 0) . "&ver_est=" . ($est ? 1 : 0) . "&ver_vp=" . ($vp ? 1 : 0) . "&ver_os=" . ($os ? 1 : 0) . $extra;
}

// --- AÇÕES DENTRO DO ADM ---
$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lancar_peca_adm'])) {
    $cod  = trim($_POST['codigo']);
    $nome = trim($_POST['nome_peca']);
    $qtd  = (int)$_POST['quantidade'];
    $val  = (float)str_replace(',', '.', $_POST['valor_unitario']);

    $stmt = $conn->prepare("INSERT INTO estoque_pecas (codigo, nome_peca, quantidade, valor_unitario) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssid", $cod, $nome, $qtd, $val);
    $stmt->execute();
    $msg = "Produto/Peça lançado no estoque com custo unitário de " . formatarRS($val) . ".";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_peca_adm'])) {
    $idPeca  = (int)$_POST['peca_id'];
    $novaQtd = (int)$_POST['quantidade'];
    $novoVal = (float)str_replace(',', '.', $_POST['valor_unitario']);

    $stmt = $conn->prepare("UPDATE estoque_pecas SET quantidade = ?, valor_unitario = ? WHERE id = ?");
    $stmt->bind_param("idi", $novaQtd, $novoVal, $idPeca);
    $stmt->execute();

    $stmtRec = $conn->prepare("UPDATE vendas_produtos SET valor_custo_unit = ?, custo_total = quantidade * ?, lucro = valor_total - (quantidade * ?) WHERE peca_id = ?");
    $stmtRec->bind_param("dddi", $novoVal, $novoVal, $novoVal, $idPeca);
    $stmtRec->execute();

    $msg = "Estoque, valor unitário e cálculos atualizados com sucesso!";
}

if (isset($_GET['remover_peca'])) {
    $conn->query("DELETE FROM estoque_pecas WHERE id = " . (int)$_GET['remover_peca']);
    $msg = "Item removido do estoque.";
}

if (isset($_GET['remover_servico'])) {
    $idServ = (int)$_GET['remover_servico'];
    $conn->query("DELETE FROM os_pecas_usadas WHERE os_id = " . $idServ);
    $conn->query("DELETE FROM ordens_servico WHERE id = " . $idServ);
    $msg = "Ordem de serviço excluída com sucesso.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_logo'])) {
    if (!empty($_FILES['logo']['tmp_name'])) {
        $tipoLogo = $_FILES['logo']['type'] ?: 'image/png';
        $dadosLogo = base64_encode(file_get_contents($_FILES['logo']['tmp_name']));
        $logoBase64 = "data:$tipoLogo;base64,$dadosLogo";

        $stmt = $conn->prepare("UPDATE config_oficina SET logo_path=? WHERE id=1");
        $stmt->bind_param("s", $logoBase64);
        $stmt->execute();
        $msg = "Logomarca atualizada e salva permanentemente no banco!";
    }
}
// 1. Cálculos Financeiros — OFICINA
$qFin = $conn->query("SELECT 
    COALESCE(SUM(CASE WHEN status='Concluído' THEN valor_servico ELSE 0 END), 0) AS faturamento,
    COALESCE(SUM(custo_pecas_estoque + gasto_excedente), 0) AS despesas
    FROM ordens_servico")->fetch_assoc();

$faturamento  = (float)($qFin['faturamento'] ?? 0);
$despesas     = (float)($qFin['despesas'] ?? 0);
$lucroLiquido = $faturamento - $despesas;

// 2. Cálculos Financeiros Separados — VENDA DE PRODUTOS
$qProd = $conn->query("SELECT 
    COALESCE(SUM(valor_total), 0) AS faturamento_prod,
    COALESCE(SUM(custo_total), 0) AS custo_prod,
    COALESCE(SUM(lucro), 0) AS lucro_prod,
    COALESCE(SUM(CASE WHEN canal_venda='Mercado Livre' THEN lucro ELSE 0 END), 0) AS lucro_ml,
    COALESCE(SUM(CASE WHEN canal_venda='Loja' THEN lucro ELSE 0 END), 0) AS lucro_loja
    FROM vendas_produtos")->fetch_assoc();

$fatProd   = (float)($qProd['faturamento_prod'] ?? 0);
$custoProd = (float)($qProd['custo_prod'] ?? 0);
$lucroProd = (float)($qProd['lucro_prod'] ?? 0);
$lucroML   = (float)($qProd['lucro_ml'] ?? 0);
$lucroLoja = (float)($qProd['lucro_loja'] ?? 0);

$pecasLista = $conn->query("SELECT * FROM estoque_pecas ORDER BY id DESC");
$servicosLista = $conn->query("SELECT id, data_entrada, cliente, modelo_moto, chassi, valor_servico, custo_pecas_estoque, gasto_excedente, (LENGTH(comprovante_pagamento) > 0) AS tem_pagto, (LENGTH(comprovante_gasto) > 0) AS tem_gasto FROM ordens_servico ORDER BY id DESC");
$vendasProdLista = $conn->query("SELECT id, data_venda, canal_venda, nome_produto, quantidade, valor_total, custo_total, lucro, (LENGTH(comprovante) > 0) AS tem_comp FROM vendas_produtos ORDER BY data_venda DESC, id DESC");
?>

<div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; background: linear-gradient(135deg, #16171a 0%, #2b2d35 100%); color:#fff; border-top: 4px solid #d90429;">
    <div>
        <h2 style="margin:0; color:#fff;">Painel Administrativo — SISTEMA G3</h2>
        <small style="color:#d1d5db;">Clique em <strong>Visualizar</strong> na aba desejada para abrir os dados</small>
    </div>
    <a href="?aba=adm&bloquear_adm=1" class="btn" style="background:#ef4444; color:#fff;">Bloquear Aba Adm</a>
</div>

<?php if($msg): ?><div class="badge bg-concluido" style="padding:12px; margin-bottom:18px; display:block;"><?= $msg ?></div><?php endif; ?>

<!-- BLOCO RECOLHÍVEL 0: RESUMOS FINANCEIROS -->
<div class="card" style="border-top: 4px solid #10b981;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div>
            <h3 style="margin:0; color:#065f46;">Resumo Financeiro Geral (Oficina e Produtos)</h3>
            <small style="color:#6b7280;">Faturamento bruto, despesas e lucro líquido separado por setor</small>
        </div>
        <a href="<?= linkAdm(!$verFin, $verEst, $verVP, $verOS) ?>" class="btn" style="background:#10b981; color:#fff; font-weight:700;">
            <?= $verFin ? 'Ocultar' : 'Visualizar' ?>
        </a>
    </div>

    <?php if ($verFin): ?>
    <div class="grid-2" style="margin-top:18px; border-top:1px solid #e5e7eb; padding-top:16px;">
        <div class="card" style="margin-bottom:0; border-top: 4px solid #10b981; background: linear-gradient(180deg, #ecfdf5 0%, #ffffff 35%);">
            <h3 style="color:#065f46;">Serviços Oficina</h3>
            <div style="padding:12px; background:#d1fae5; border-left:4px solid #059669; border-radius:4px; margin-bottom:10px;">
                <span style="font-size:0.85em; color:#065f46; font-weight:600;">Faturamento Bruto (Serviços Concluídos)</span><br>
                <strong style="font-size:1.3em; color:#047857;"><?= formatarRS($faturamento) ?></strong>
            </div>
            <div style="padding:12px; background:#fee2e2; border-left:4px solid #dc2626; border-radius:4px; margin-bottom:10px;">
                <span style="font-size:0.85em; color:#991b1b; font-weight:600;">Total de Despesas (Peças OS e Gastos Extras)</span><br>
                <strong style="font-size:1.3em; color:#b91c1c;"><?= formatarRS($despesas) ?></strong>
            </div>
            <div style="padding:14px; background: linear-gradient(135deg, #064e3b 0%, #065f46 100%); color:#fff; border-radius:6px;">
                <span style="font-size:0.85em; color:#a7f3d0;">Lucro Líquido — Oficina</span><br>
                <strong style="font-size:1.4em; color:<?= $lucroLiquido>=0 ? '#6ee7b7' : '#fca5a5' ?>;"><?= formatarRS($lucroLiquido) ?></strong>
            </div>
        </div>

        <div class="card" style="margin-bottom:0; border-top: 4px solid #2563eb; background: linear-gradient(180deg, #eff6ff 0%, #ffffff 35%);">
            <h3 style="color:#1e40af;">Venda de Produtos</h3>
            <div style="padding:12px; background:#dbeafe; border-left:4px solid #2563eb; border-radius:4px; margin-bottom:10px;">
                <span style="font-size:0.85em; color:#1e40af; font-weight:600;">Faturamento Bruto (Vendas de Produtos)</span><br>
                <strong style="font-size:1.3em; color:#1d4ed8;"><?= formatarRS($fatProd) ?></strong>
            </div>
            <div style="padding:12px; background:#ffedd5; border-left:4px solid #ea580c; border-radius:4px; margin-bottom:10px;">
                <span style="font-size:0.85em; color:#9a3412; font-weight:600;">Custo dos Produtos Vendidos (Valor de Compra)</span><br>
                <strong style="font-size:1.3em; color:#c2410c;"><?= formatarRS($custoProd) ?></strong>
            </div>
            <div style="padding:14px; background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 100%); color:#fff; border-radius:6px;">
                <span style="font-size:0.85em; color:#bfdbfe;">Lucro Líquido — Venda de Produtos</span><br>
                <strong style="font-size:1.4em; color:<?= $lucroProd>=0 ? '#93c5fd' : '#fca5a5' ?>;"><?= formatarRS($lucroProd) ?></strong>
                <div style="font-size:0.82em; color:#e0e7ff; margin-top:4px;">
                    Loja: <strong><?= formatarRS($lucroLoja) ?></strong> &nbsp;|&nbsp; Mercado Livre: <strong><?= formatarRS($lucroML) ?></strong>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<!-- BLOCO RECOLHÍVEL 1: LANÇAR E EDITAR PEÇAS / PRODUTOS NO ESTOQUE -->
<div class="card" style="border-top: 4px solid #f59e0b; background: linear-gradient(180deg, #fffbeb 0%, #ffffff 25%);">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div>
            <h3 style="margin:0; color:#92400e;">Lançar Peças / Produtos no Estoque</h3>
            <small style="color:#78350f;">Cadastro de novos itens, valores de custo e edição de estoque</small>
        </div>
        <a href="<?= linkAdm($verFin, !$verEst, $verVP, $verOS) ?>" class="btn" style="background:#f59e0b; color:#fff; font-weight:700;">
            <?= $verEst ? 'Ocultar' : 'Visualizar' ?>
        </a>
    </div>

    <?php if ($verEst): ?>
    <div style="margin-top:18px; border-top:1px solid #fde68a; padding-top:16px;">
        <form method="POST" action="<?= linkAdm($verFin, true, $verVP, $verOS) ?>" class="grid-3">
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
                <label>Valor Pago na Compra Unitária (Custo R$)</label>
                <input type="number" step="0.01" name="valor_unitario" required placeholder="0.00">
            </div>
            <div style="display:flex; align-items:flex-end;">
                <button type="submit" class="btn-shineray" style="width:100%;">Adicionar ao Estoque</button>
            </div>
        </form>

        <div style="margin: 10px 0;">
            <input type="text" id="filtroPecasAdm" placeholder="Filtrar peça por código ou nome..." oninput="filtrarTabelaSimples('filtroPecasAdm', 'linha-peca-adm')" style="margin-bottom:0;">
        </div>

        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr><th>Código</th><th>Produto / Peça</th><th>Qtd. Disponível</th><th>Valor Compra (Custo)</th><th>Total em Estoque</th><th>Ações</th></tr>
                </thead>
                <tbody>
                    <?php 
                    $editandoId = isset($_GET['editar_peca']) ? (int)$_GET['editar_peca'] : 0;
                    while($p = $pecasLista->fetch_assoc()): 
                        $emEdicao = ($editandoId === (int)$p['id']);
                        $formId = "form_peca_" . $p['id'];
                        $buscaPeca = mb_strtolower($p['codigo'] . ' ' . $p['nome_peca']);
                    ?>
                    <tr class="linha-peca-adm" data-busca="<?= htmlspecialchars($buscaPeca) ?>">
                        <?php if ($emEdicao): ?>
                            <td>
                                <form id="<?= $formId ?>" method="POST" action="<?= linkAdm($verFin, true, $verVP, $verOS) ?>">
                                    <input type="hidden" name="editar_peca_adm" value="1">
                                    <input type="hidden" name="peca_id" value="<?= $p['id'] ?>">
                                </form>
                                <?= htmlspecialchars($p['codigo']) ?>
                            </td>
                            <td><strong><?= htmlspecialchars($p['nome_peca']) ?></strong></td>
                            <td>
                                <input form="<?= $formId ?>" type="number" name="quantidade" value="<?= $p['quantidade'] ?>" min="0" required style="width:75px; margin-bottom:0; padding:4px 6px; font-size:0.88em;">
                            </td>
                            <td>
                                <input form="<?= $formId ?>" type="number" step="0.01" name="valor_unitario" value="<?= number_format((float)$p['valor_unitario'], 2, '.', '') ?>" required style="width:95px; margin-bottom:0; padding:4px 6px; font-size:0.88em;">
                            </td>
                            <td><?= formatarRS($p['quantidade'] * $p['valor_unitario']) ?></td>
                            <td style="white-space:nowrap;">
                                <button form="<?= $formId ?>" type="submit" class="btn btn-verde" style="padding:3px 7px; font-size:0.72em;">Salvar</button>
                                <a href="<?= linkAdm($verFin, true, $verVP, $verOS) ?>" class="btn" style="background:#e5e7eb; color:#111; padding:3px 7px; font-size:0.72em;">Cancelar</a>
                            </td>
                        <?php else: ?>
                            <td><?= htmlspecialchars($p['codigo']) ?></td>
                            <td><strong><?= htmlspecialchars($p['nome_peca']) ?></strong></td>
                            <td><?= $p['quantidade'] ?> un.</td>
                            <td><?= formatarRS($p['valor_unitario']) ?></td>
                            <td><?= formatarRS($p['quantidade'] * $p['valor_unitario']) ?></td>
                            <td style="white-space:nowrap;">
                                <a href="<?= linkAdm($verFin, true, $verVP, $verOS, '&editar_peca=' . $p['id']) ?>" class="btn" style="background:#374151; color:#fff; padding:2px 6px; font-size:0.68em; border-radius:3px;">Editar</a>
                                <a href="<?= linkAdm($verFin, true, $verVP, $verOS, '&remover_peca=' . $p['id']) ?>" class="btn btn-vermelho" style="padding:4px 8px; font-size:0.78em;" onclick="return confirm('Remover este item?')">Excluir</a>
                            </td>
                        <?php endif; ?>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>
<!-- BLOCO RECOLHÍVEL 2: HISTÓRICO SEPARADO DE VENDA DE PRODUTOS -->
<div class="card" style="border-top: 4px solid #7c3aed; background: linear-gradient(180deg, #f5f3ff 0%, #ffffff 25%);">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div>
            <h3 style="margin:0; color:#5b21b6;">Histórico Financeiro — Venda de Produtos (Loja / Mercado Livre)</h3>
            <small style="color:#6d28d9;">Detalhamento de vendas avulsas, custos, lucros e comprovantes</small>
        </div>
        <a href="<?= linkAdm($verFin, $verEst, !$verVP, $verOS) ?>" class="btn" style="background:#7c3aed; color:#fff; font-weight:700;">
            <?= $verVP ? 'Ocultar' : 'Visualizar' ?>
        </a>
    </div>

    <?php if ($verVP): ?>
    <div style="margin-top:18px; border-top:1px solid #ddd6fe; padding-top:12px; overflow-x:auto;">
        <div class="grid-2" style="margin-bottom:10px;">
            <input type="text" id="filtroVPTexto" placeholder="Filtrar produto..." oninput="filtrarVPAdm()" style="margin-bottom:0;">
            <select id="filtroVPCanal" onchange="filtrarVPAdm()" style="margin-bottom:0;">
                <option value="">Todos os Canais</option>
                <option value="Loja">Loja</option>
                <option value="Mercado Livre">Mercado Livre</option>
            </select>
        </div>
        <table>
            <thead>
                <tr><th>Data</th><th>Canal</th><th>Produto</th><th>Qtd</th><th>Vendido</th><th>Custo</th><th>Lucro</th><th>Anexo</th></tr>
            </thead>
            <tbody>
                <?php while($vp = $vendasProdLista->fetch_assoc()): ?>
                <tr class="linha-vp-adm" data-busca="<?= htmlspecialchars(mb_strtolower($vp['nome_produto'])) ?>" data-canal="<?= htmlspecialchars($vp['canal_venda']) ?>">
                    <td><?= date('d/m/Y', strtotime($vp['data_venda'])) ?></td>
                    <td><strong><?= htmlspecialchars($vp['canal_venda']) ?></strong></td>
                    <td><?= htmlspecialchars($vp['nome_produto']) ?></td>
                    <td><?= $vp['quantidade'] ?> un.</td>
                    <td><?= formatarRS($vp['valor_total']) ?></td>
                    <td style="color:#d90429;"><?= formatarRS($vp['custo_total']) ?></td>
                    <td style="color:#198754;"><strong><?= formatarRS($vp['lucro']) ?></strong></td>
                    <td>
                        <?php if(!empty($vp['tem_comp'])): ?>
                            <a href="ver_anexo.php?id=<?= $vp['id'] ?>&tipo=venda_produto" target="_blank" class="btn btn-azul" style="padding:4px 8px; font-size:0.8em;">Comprovante</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<!-- BLOCO RECOLHÍVEL 3: HISTÓRICO OFICINA -->
<div class="card" style="border-top: 4px solid #0d9488; background: linear-gradient(180deg, #f0fdfa 0%, #ffffff 25%);">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div>
            <h3 style="margin:0; color:#115e59;">Histórico Financeiro — Serviços da Oficina e Comprovantes</h3>
            <small style="color:#0f766e;">Ordens de serviço, despesas com peças, anexos e exclusão</small>
        </div>
        <a href="<?= linkAdm($verFin, $verEst, $verVP, !$verOS) ?>" class="btn" style="background:#0d9488; color:#fff; font-weight:700;">
            <?= $verOS ? 'Ocultar' : 'Visualizar' ?>
        </a>
    </div>

    <?php if ($verOS): ?>
    <div style="margin-top:18px; border-top:1px solid #99f6e4; padding-top:12px; overflow-x:auto;">
        <div style="margin-bottom:10px;">
            <input type="text" id="filtroOSAdm" placeholder="Filtrar por cliente, moto ou placa..." oninput="filtrarTabelaSimples('filtroOSAdm', 'linha-os-adm')" style="margin-bottom:0;">
        </div>
        <table>
            <thead>
                <tr><th>Data</th><th>Cliente / Moto</th><th>Cobrado</th><th>Despesas</th><th>Lucro</th><th>Anexos</th><th>Ação</th></tr>
            </thead>
            <tbody>
                <?php while($s = $servicosLista->fetch_assoc()): 
                    $custo = $s['custo_pecas_estoque'] + $s['gasto_excedente'];
                    $lucro = $s['valor_servico'] - $custo;
                    $buscaOS = mb_strtolower($s['cliente'] . ' ' . $s['modelo_moto'] . ' ' . $s['chassi']);
                ?>
                <tr class="linha-os-adm" data-busca="<?= htmlspecialchars($buscaOS) ?>">
                    <td><?= date('d/m/Y', strtotime($s['data_entrada'])) ?></td>
                    <td><strong><?= htmlspecialchars($s['cliente']) ?></strong><br><small><?= htmlspecialchars($s['modelo_moto']) ?> (<?= htmlspecialchars($s['chassi']) ?>)</small></td>
                    <td><?= formatarRS($s['valor_servico']) ?></td>
                    <td style="color:#d90429;"><?= formatarRS($custo) ?></td>
                    <td style="color:#198754;"><strong><?= formatarRS($lucro) ?></strong></td>
                    <td>
                        <?php if(!empty($s['tem_pagto'])): ?>
                            <a href="ver_anexo.php?id=<?= $s['id'] ?>&tipo=pagto" target="_blank" class="btn btn-verde" style="padding:4px 8px; font-size:0.8em;">Pagamento</a>
                        <?php endif; ?>
                        <?php if(!empty($s['tem_gasto'])): ?>
                            <a href="ver_anexo.php?id=<?= $s['id'] ?>&tipo=gasto" target="_blank" class="btn btn-laranja" style="padding:4px 8px; font-size:0.8em;">Nota Gasto</a>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="<?= linkAdm($verFin, $verEst, $verVP, true, '&remover_servico=' . $s['id']) ?>" class="btn btn-vermelho" style="padding:5px 10px; font-size:0.8em;" onclick="return confirm('Tem certeza que deseja excluir esta ordem de serviço?')">Excluir</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<script>
function filtrarTabelaSimples(idInput, classeLinha) {
    const termo = document.getElementById(idInput).value.toLowerCase().trim();
    document.querySelectorAll('.' + classeLinha).forEach(tr => {
        const texto = tr.getAttribute('data-busca') || '';
        tr.style.display = (!termo || texto.includes(termo)) ? '' : 'none';
    });
}

function filtrarVPAdm() {
    const termo = document.getElementById('filtroVPTexto').value.toLowerCase().trim();
    const canal = document.getElementById('filtroVPCanal').value;
    document.querySelectorAll('.linha-vp-adm').forEach(tr => {
        const okTexto = !termo || (tr.getAttribute('data-busca') || '').includes(termo);
        const okCanal = !canal || (tr.getAttribute('data-canal') || '') === canal;
        tr.style.display = (okTexto && okCanal) ? '' : 'none';
    });
}
</script>