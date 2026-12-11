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

// --- AÇÕES DENTRO DO ADM ---
$msg = "";

// Lançar peça/produto no estoque (contabilizando o valor de custo unitário pago)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lancar_peca_adm'])) {
    $cod = trim($_POST['codigo']);
    $nome = trim($_POST['nome_peca']);
    $qtd = (int)$_POST['quantidade'];
    $val = (float)$_POST['valor_unitario'];

    $stmt = $conn->prepare("INSERT INTO estoque_pecas (codigo, nome_peca, quantidade, valor_unitario) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssid", $cod, $nome, $qtd, $val);
    $stmt->execute();
    $msg = "Produto/Peça lançado no estoque com custo unitário de " . formatarRS($val) . ".";
}

if (isset($_GET['remover_peca'])) {
    $conn->query("DELETE FROM estoque_pecas WHERE id = " . (int)$_GET['remover_peca']);
    $msg = "Item removido do estoque.";
}

// Salvar Logomarca direto no TiDB Cloud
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

// 1. Cálculos Financeiros — OFICINA (Serviços Concluídos vs. Despesas de Peças/Extras)
$qFin = $conn->query("SELECT 
    COALESCE(SUM(CASE WHEN status='Concluído' THEN valor_servico ELSE 0 END), 0) AS faturamento,
    COALESCE(SUM(custo_pecas_estoque + gasto_excedente), 0) AS despesas
    FROM ordens_servico")->fetch_assoc();

$faturamento = (float)$qFin['faturamento'];
$despesas = (float)$qFin['despesas'];
$lucroLiquido = $faturamento - $despesas;

// 2. Cálculos Financeiros Separados — VENDA DE PRODUTOS (Loja / Mercado Livre)
$qProd = $conn->query("SELECT 
    COALESCE(SUM(valor_total), 0) AS faturamento_prod,
    COALESCE(SUM(custo_total), 0) AS custo_prod,
    COALESCE(SUM(lucro), 0) AS lucro_prod,
    COALESCE(SUM(CASE WHEN canal_venda='Mercado Livre' THEN lucro ELSE 0 END), 0) AS lucro_ml,
    COALESCE(SUM(CASE WHEN canal_venda='Loja' THEN lucro ELSE 0 END), 0) AS lucro_loja
    FROM vendas_produtos")->fetch_assoc();

$fatProd   = (float)$qProd['faturamento_prod'];
$custoProd = (float)$qProd['custo_prod'];
$lucroProd = (float)$qProd['lucro_prod'];
$lucroML   = (float)$qProd['lucro_ml'];
$lucroLoja = (float)$qProd['lucro_loja'];

$pecasLista = $conn->query("SELECT * FROM estoque_pecas ORDER BY id DESC");
$servicosLista = $conn->query("SELECT * FROM ordens_servico ORDER BY id DESC");
$vendasProdLista = $conn->query("SELECT * FROM vendas_produtos ORDER BY data_venda DESC, id DESC");
?>

<div class="card" style="display:flex; justify-content:space-between; align-items:center;">
    <div>
        <h2 style="margin:0;">Painel Administrativo — SISTEMA G3</h2>
        <small style="color:#6b7280;">Controle financeiro separado (Oficina vs. Venda de Produtos) e estoque</small>
    </div>
    <a href="?aba=adm&bloquear_adm=1" class="btn" style="background:#e5e7eb; color:#111;">Bloquear Aba Adm</a>
</div>

<?php if($msg): ?><div class="badge bg-concluido" style="padding:12px; margin-bottom:18px; display:block;"><?= $msg ?></div><?php endif; ?>

<script src="https://jsdelivr.net"></script>

<!-- BALANÇO 1: SERVIÇOS DA OFICINA -->
<div class="grid-2">
    <div class="card">
        <h3>🔧 Balanço Oficina: Lucro vs. Despesas</h3>
        <canvas id="graficoFinanceiro" height="190"></canvas>
    </div>

    <div class="card" style="display:flex; flex-direction:column; justify-content:center;">
        <h3>Resumo Financeiro — Serviços Oficina</h3>
        <div style="padding:14px; background:#f8fafc; border-left:4px solid #198754; margin-bottom:12px;">
            <span style="font-size:0.85em; color:#64748b;">Faturamento Bruto (Serviços Concluídos)</span><br>
            <strong style="font-size:1.3em; color:#198754;"><?= formatarRS($faturamento) ?></strong>
        </div>
        <div style="padding:14px; background:#f8fafc; border-left:4px solid #d90429; margin-bottom:12px;">
            <span style="font-size:0.85em; color:#64748b;">Total de Despesas (Peças OS e Gastos Extras)</span><br>
            <strong style="font-size:1.3em; color:#d90429;"><?= formatarRS($despesas) ?></strong>
        </div>
        <div style="padding:14px; background:#16171a; color:#fff; border-radius:4px;">
            <span style="font-size:0.85em; color:#9ca3af;">Lucro Líquido — Oficina</span><br>
            <strong style="font-size:1.4em; color:<?= $lucroLiquido>=0 ? '#4ade80' : '#f87171' ?>;"><?= formatarRS($lucroLiquido) ?></strong>
        </div>
    </div>
</div>
<!-- BALANÇO 2 (SEPARADO): VENDA DE PRODUTOS -->
<div class="grid-2">
    <div class="card" style="border-top-color: #0984e3;">
        <h3>🛒 Balanço Produtos: Custo vs. Lucro (Loja / ML)</h3>
        <canvas id="graficoProdutos" height="190"></canvas>
    </div>

    <div class="card" style="border-top-color: #0984e3; display:flex; flex-direction:column; justify-content:center;">
        <h3>Resumo Financeiro Separado — Venda de Produtos</h3>
        <div style="padding:12px; background:#f8fafc; border-left:4px solid #0984e3; margin-bottom:10px;">
            <span style="font-size:0.85em; color:#64748b;">Faturamento Bruto (Vendas de Produtos)</span><br>
            <strong style="font-size:1.25em; color:#0984e3;"><?= formatarRS($fatProd) ?></strong>
        </div>
        <div style="padding:12px; background:#f8fafc; border-left:4px solid #d90429; margin-bottom:10px;">
            <span style="font-size:0.85em; color:#64748b;">Custo dos Produtos Vendidos (Valor de Compra)</span><br>
            <strong style="font-size:1.25em; color:#d90429;"><?= formatarRS($custoProd) ?></strong>
        </div>
        <div style="padding:12px; background:#16171a; color:#fff; border-radius:4px;">
            <span style="font-size:0.85em; color:#9ca3af;">Lucro Líquido — Venda de Produtos</span><br>
            <strong style="font-size:1.35em; color:<?= $lucroProd>=0 ? '#4ade80' : '#f87171' ?>;"><?= formatarRS($lucroProd) ?></strong>
            <div style="font-size:0.8em; color:#d1d5db; margin-top:4px;">
                🏪 Loja: <strong><?= formatarRS($lucroLoja) ?></strong> &nbsp;|&nbsp; 📦 Mercado Livre: <strong><?= formatarRS($lucroML) ?></strong>
            </div>
        </div>
    </div>
</div>

<script>
new Chart(document.getElementById('graficoFinanceiro'), {
    type: 'bar',
    data: {
        labels: ['Despesas Oficina', 'Lucro Líquido Oficina'],
        datasets: [{
            label: 'Valor em R$',
            data: [<?= $despesas ?>, <?= max(0, $lucroLiquido) ?>],
            backgroundColor: ['#d90429', '#198754'],
            borderRadius: 4
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } } }
});

new Chart(document.getElementById('graficoProdutos'), {
    type: 'bar',
    data: {
        labels: ['Custo Compra Produtos', 'Lucro Líquido Produtos'],
        datasets: [{
            label: 'Valor em R$',
            data: [<?= $custoProd ?>, <?= max(0, $lucroProd) ?>],
            backgroundColor: ['#d90429', '#0984e3'],
            borderRadius: 4
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } } }
});
</script>

<!-- LANÇAR PEÇAS / PRODUTOS NO ESTOQUE -->
<div class="card">
    <h3>Lançar Peças / Produtos no Estoque</h3>
    <form method="POST" class="grid-3">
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

    <table>
        <thead>
            <tr><th>Código</th><th>Produto / Peça</th><th>Qtd. Disponível</th><th>Valor Compra (Custo)</th><th>Total em Estoque</th><th>Ação</th></tr>
        </thead>
        <tbody>
            <?php while($p = $pecasLista->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($p['codigo']) ?></td>
                <td><strong><?= htmlspecialchars($p['nome_peca']) ?></strong></td>
                <td><?= $p['quantidade'] ?> un.</td>
                <td><?= formatarRS($p['valor_unitario']) ?></td>
                <td><?= formatarRS($p['quantidade'] * $p['valor_unitario']) ?></td>
                <td><a href="?aba=adm&remover_peca=<?= $p['id'] ?>" class="btn btn-vermelho" style="padding:5px 10px; font-size:0.8em;" onclick="return confirm('Remover este item?')">Excluir</a></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- HISTÓRICO SEPARADO: VENDA DE PRODUTOS -->
<div class="card" style="border-top-color: #0984e3;">
    <h3>Histórico Financeiro — Venda de Produtos (Loja / Mercado Livre)</h3>
    <table>
        <thead>
            <tr><th>Data</th><th>Canal</th><th>Produto</th><th>Qtd</th><th>Vendido</th><th>Custo</th><th>Lucro</th><th>Anexo</th></tr>
        </thead>
        <tbody>
            <?php while($vp = $vendasProdLista->fetch_assoc()): ?>
            <tr>
                <td><?= date('d/m/Y', strtotime($vp['data_venda'])) ?></td>
                <td><strong><?= htmlspecialchars($vp['canal_venda']) ?></strong></td>
                <td><?= htmlspecialchars($vp['nome_produto']) ?></td>
                <td><?= $vp['quantidade'] ?> un.</td>
                <td><?= formatarRS($vp['valor_total']) ?></td>
                <td style="color:#d90429;"><?= formatarRS($vp['custo_total']) ?></td>
                <td style="color:#198754;"><strong><?= formatarRS($vp['lucro']) ?></strong></td>
                <td>
                    <?php if(!empty($vp['comprovante'])): ?>
                        <a href="ver_anexo.php?id=<?= $vp['id'] ?>&tipo=venda_produto" target="_blank" class="btn btn-azul" style="padding:4px 8px; font-size:0.8em;">Comprovante</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- HISTÓRICO OFICINA -->
<div class="card">
    <h3>Histórico Financeiro — Serviços da Oficina e Comprovantes</h3>
    <table>
        <thead>
            <tr><th>Data</th><th>Cliente / Moto</th><th>Cobrado</th><th>Despesas</th><th>Lucro</th><th>Anexos</th></tr>
        </thead>
        <tbody>
            <?php while($s = $servicosLista->fetch_assoc()): 
                $custo = $s['custo_pecas_estoque'] + $s['gasto_excedente'];
                $lucro = $s['valor_servico'] - $custo;
            ?>
            <tr>
                <td><?= date('d/m/Y', strtotime($s['data_entrada'])) ?></td>
                <td><strong><?= htmlspecialchars($s['cliente']) ?></strong><br><small><?= htmlspecialchars($s['modelo_moto']) ?> (<?= htmlspecialchars($s['chassi']) ?>)</small></td>
                <td><?= formatarRS($s['valor_servico']) ?></td>
                <td style="color:#d90429;"><?= formatarRS($custo) ?></td>
                <td style="color:#198754;"><strong><?= formatarRS($lucro) ?></strong></td>
                <td>
                    <?php if(!empty($s['comprovante_pagamento'])): ?>
                        <a href="ver_anexo.php?id=<?= $s['id'] ?>&tipo=pagto" target="_blank" class="btn btn-verde" style="padding:4px 8px; font-size:0.8em;">Pagamento</a>
                    <?php endif; ?>
                    <?php if(!empty($s['comprovante_gasto'])): ?>
                        <a href="ver_anexo.php?id=<?= $s['id'] ?>&tipo=gasto" target="_blank" class="btn btn-laranja" style="padding:4px 8px; font-size:0.8em;">Nota Gasto</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- LOGOMARCA PARA O LAUDO PDF -->
<div class="card">
    <h3>Logomarca (Laudo PDF)</h3>
    <form method="POST" enctype="multipart/form-data" class="grid-2">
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
<!-- BALANÇO 2 (SEPARADO): VENDA DE PRODUTOS -->
<div class="grid-2">
    <div class="card" style="border-top-color: #0984e3;">
        <h3>🛒 Balanço Produtos: Custo vs. Lucro (Loja / ML)</h3>
        <canvas id="graficoProdutos" height="190"></canvas>
    </div>

    <div class="card" style="border-top-color: #0984e3; display:flex; flex-direction:column; justify-content:center;">
        <h3>Resumo Financeiro Separado — Venda de Produtos</h3>
        <div style="padding:12px; background:#f8fafc; border-left:4px solid #0984e3; margin-bottom:10px;">
            <span style="font-size:0.85em; color:#64748b;">Faturamento Bruto (Vendas de Produtos)</span><br>
            <strong style="font-size:1.25em; color:#0984e3;"><?= formatarRS($fatProd) ?></strong>
        </div>
        <div style="padding:12px; background:#f8fafc; border-left:4px solid #d90429; margin-bottom:10px;">
            <span style="font-size:0.85em; color:#64748b;">Custo dos Produtos Vendidos (Valor de Compra)</span><br>
            <strong style="font-size:1.25em; color:#d90429;"><?= formatarRS($custoProd) ?></strong>
        </div>
        <div style="padding:12px; background:#16171a; color:#fff; border-radius:4px;">
            <span style="font-size:0.85em; color:#9ca3af;">Lucro Líquido — Venda de Produtos</span><br>
            <strong style="font-size:1.35em; color:<?= $lucroProd>=0 ? '#4ade80' : '#f87171' ?>;"><?= formatarRS($lucroProd) ?></strong>
            <div style="font-size:0.8em; color:#d1d5db; margin-top:4px;">
                🏪 Loja: <strong><?= formatarRS($lucroLoja) ?></strong> &nbsp;|&nbsp; 📦 Mercado Livre: <strong><?= formatarRS($lucroML) ?></strong>
            </div>
        </div>
    </div>
</div>

<script>
new Chart(document.getElementById('graficoFinanceiro'), {
    type: 'bar',
    data: {
        labels: ['Despesas Oficina', 'Lucro Líquido Oficina'],
        datasets: [{
            label: 'Valor em R$',
            data: [<?= $despesas ?>, <?= max(0, $lucroLiquido) ?>],
            backgroundColor: ['#d90429', '#198754'],
            borderRadius: 4
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } } }
});

new Chart(document.getElementById('graficoProdutos'), {
    type: 'bar',
    data: {
        labels: ['Custo Compra Produtos', 'Lucro Líquido Produtos'],
        datasets: [{
            label: 'Valor em R$',
            data: [<?= $custoProd ?>, <?= max(0, $lucroProd) ?>],
            backgroundColor: ['#d90429', '#0984e3'],
            borderRadius: 4
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } } }
});
</script>

<!-- LANÇAR PEÇAS / PRODUTOS NO ESTOQUE -->
<div class="card">
    <h3>Lançar Peças / Produtos no Estoque</h3>
    <form method="POST" class="grid-3">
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

    <table>
        <thead>
            <tr><th>Código</th><th>Produto / Peça</th><th>Qtd. Disponível</th><th>Valor Compra (Custo)</th><th>Total em Estoque</th><th>Ação</th></tr>
        </thead>
        <tbody>
            <?php while($p = $pecasLista->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($p['codigo']) ?></td>
                <td><strong><?= htmlspecialchars($p['nome_peca']) ?></strong></td>
                <td><?= $p['quantidade'] ?> un.</td>
                <td><?= formatarRS($p['valor_unitario']) ?></td>
                <td><?= formatarRS($p['quantidade'] * $p['valor_unitario']) ?></td>
                <td><a href="?aba=adm&remover_peca=<?= $p['id'] ?>" class="btn btn-vermelho" style="padding:5px 10px; font-size:0.8em;" onclick="return confirm('Remover este item?')">Excluir</a></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- HISTÓRICO SEPARADO: VENDA DE PRODUTOS -->
<div class="card" style="border-top-color: #0984e3;">
    <h3>Histórico Financeiro — Venda de Produtos (Loja / Mercado Livre)</h3>
    <table>
        <thead>
            <tr><th>Data</th><th>Canal</th><th>Produto</th><th>Qtd</th><th>Vendido</th><th>Custo</th><th>Lucro</th><th>Anexo</th></tr>
        </thead>
        <tbody>
            <?php while($vp = $vendasProdLista->fetch_assoc()): ?>
            <tr>
                <td><?= date('d/m/Y', strtotime($vp['data_venda'])) ?></td>
                <td><strong><?= htmlspecialchars($vp['canal_venda']) ?></strong></td>
                <td><?= htmlspecialchars($vp['nome_produto']) ?></td>
                <td><?= $vp['quantidade'] ?> un.</td>
                <td><?= formatarRS($vp['valor_total']) ?></td>
                <td style="color:#d90429;"><?= formatarRS($vp['custo_total']) ?></td>
                <td style="color:#198754;"><strong><?= formatarRS($vp['lucro']) ?></strong></td>
                <td>
                    <?php if(!empty($vp['comprovante'])): ?>
                        <a href="ver_anexo.php?id=<?= $vp['id'] ?>&tipo=venda_produto" target="_blank" class="btn btn-azul" style="padding:4px 8px; font-size:0.8em;">Comprovante</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- HISTÓRICO OFICINA -->
<div class="card">
    <h3>Histórico Financeiro — Serviços da Oficina e Comprovantes</h3>
    <table>
        <thead>
            <tr><th>Data</th><th>Cliente / Moto</th><th>Cobrado</th><th>Despesas</th><th>Lucro</th><th>Anexos</th></tr>
        </thead>
        <tbody>
            <?php while($s = $servicosLista->fetch_assoc()): 
                $custo = $s['custo_pecas_estoque'] + $s['gasto_excedente'];
                $lucro = $s['valor_servico'] - $custo;
            ?>
            <tr>
                <td><?= date('d/m/Y', strtotime($s['data_entrada'])) ?></td>
                <td><strong><?= htmlspecialchars($s['cliente']) ?></strong><br><small><?= htmlspecialchars($s['modelo_moto']) ?> (<?= htmlspecialchars($s['chassi']) ?>)</small></td>
                <td><?= formatarRS($s['valor_servico']) ?></td>
                <td style="color:#d90429;"><?= formatarRS($custo) ?></td>
                <td style="color:#198754;"><strong><?= formatarRS($lucro) ?></strong></td>
                <td>
                    <?php if(!empty($s['comprovante_pagamento'])): ?>
                        <a href="ver_anexo.php?id=<?= $s['id'] ?>&tipo=pagto" target="_blank" class="btn btn-verde" style="padding:4px 8px; font-size:0.8em;">Pagamento</a>
                    <?php endif; ?>
                    <?php if(!empty($s['comprovante_gasto'])): ?>
                        <a href="ver_anexo.php?id=<?= $s['id'] ?>&tipo=gasto" target="_blank" class="btn btn-laranja" style="padding:4px 8px; font-size:0.8em;">Nota Gasto</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- LOGOMARCA PARA O LAUDO PDF -->
<div class="card">
    <h3>Logomarca (Laudo PDF)</h3>
    <form method="POST" enctype="multipart/form-data" class="grid-2">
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