<div class="card" style="display:flex; justify-content:space-between; align-items:center;">
    <div>
        <h2 style="margin:0;">Painel Administrativo — Lançamentos e Edição</h2>
        <small style="color:#64748b;">Todo lançamento ou alteração feita aqui reflete automaticamente na Planilha de Vendas e no Estoque</small>
    </div>
    <a href="loja.php?aba=adm<?= $queryPeriodoUrl ?>&bloquear_adm=1" class="btn" style="background:#e5e7eb; color:#111;">Bloquear Adm</a>
</div>

<?php if ($msg): ?><div class="badge bg-concluido" style="padding:12px; margin-bottom:15px; display:block;"><?= $msg ?></div><?php endif; ?>

<!-- FORMULÁRIO 1: LANÇAR NOVA VENDA -->
<div class="card" style="border-top:4px solid #10b981;">
    <h3>Lançar Nova Venda de Moto</h3>
    <form method="POST" action="loja.php?aba=adm<?= $queryPeriodoUrl ?>" enctype="multipart/form-data">
        <input type="hidden" name="lancar_venda" value="1">

        <div class="grid-4">
            <div>
                <label>Data da Venda</label>
                <input type="date" name="data_venda" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div>
                <label>Vendedor</label>
                <input type="text" name="vendedor" required placeholder="Nome do vendedor">
            </div>
            <div>
                <label>Modo de Venda</label>
                <select name="modo_venda" required>
                    <option value="Presencial">Presencial</option>
                    <option value="On-line">On-line</option>
                </select>
            </div>
            <div>
                <label>Região / Cidade</label>
                <input type="text" name="regiao" required placeholder="Ex: Divinópolis">
            </div>
        </div>

        <div class="grid-3">
            <div>
                <label>Chassi (Selecione do Estoque ou Digite)</label>
                <input type="text" id="vendaChassi" name="chassi" list="listaChassis" required placeholder="Chassi da moto" onchange="preencherModeloVenda(this.value)">
                <datalist id="listaChassis">
                    <?php 
                    $mapaMotos = array();
                    if ($motosDisponiveis) {
                        while ($md = $motosDisponiveis->fetch_assoc()): 
                            $mapaMotos[$md['chassi']] = $md['nome_moto'];
                    ?>
                        <option value="<?= htmlspecialchars($md['chassi']) ?>"><?= htmlspecialchars($md['nome_moto']) ?></option>
                    <?php 
                        endwhile;
                    }
                    ?>
                </datalist>
            </div>
            <div>
                <label>Modelo da Moto</label>
                <input type="text" id="vendaModelo" name="modelo_moto" required placeholder="Ex: SHI 175 EFI">
            </div>
            <div>
                <label>Nome do Cliente</label>
                <input type="text" name="cliente" required placeholder="Nome completo do cliente">
            </div>
        </div>

        <div class="grid-4">
            <div>
                <label>Valor da Moto (R$)</label>
                <input type="number" step="0.01" id="vValor" name="valor" value="0.00" oninput="somarTotalVenda()" required>
            </div>
            <div>
                <label>Valor Financiado (R$)</label>
                <input type="number" step="0.01" name="valor_financiado" value="0.00">
            </div>
            <div>
                <label>Banco</label>
                <select name="banco">
                    <option value="À Vista / Sem Banco">À Vista / Sem Banco</option>
                    <option value="Pan">Banco Pan</option>
                    <option value="Motrix">Motrix</option>
                    <option value="BV">Banco BV</option>
                    <option value="Santander">Santander</option>
                    <option value="Bradesco">Bradesco</option>
                    <option value="Altis">Altis</option>
                    <option value="Fontecred">Fontecred</option>
                    <option value="C6">C6</option>
                </select>
            </div>
            <div>
                <label>Forma de Pagamento</label>
                <select name="forma_pagamento">
                    <option value="Pix">Pix</option>
                    <option value="Dinheiro">Dinheiro</option>
                    <option value="Cartão">Cartão</option>
                    <option value="Carta de Crédito">Carta de Crédito</option>
                    <option value="Financiamento + Entrada">Financiamento + Entrada</option>
                </select>
            </div>
        </div>

        <div class="grid-4">
            <div>
                <label>Moto de Entrada (Se houver)</label>
                <input type="text" name="moto_entrada" placeholder="Ex: CG 160 2022 ou Nenhuma">
            </div>
            <div>
                <label>Custo: Emplacamento (R$)</label>
                <input type="number" step="0.01" id="vEmp" name="custo_emplacamento" value="0.00" oninput="somarTotalVenda()">
            </div>
            <div>
                <label>Custo: Capacete (R$)</label>
                <input type="number" step="0.01" id="vCap" name="custo_capacete" value="0.00" oninput="somarTotalVenda()">
            </div>
            <div>
                <label>Total Final (R$)</label>
                <input type="number" step="0.01" id="vTotal" name="total" value="0.00" required style="font-weight:bold; background:#f8fafc;">
            </div>
        </div>

        <div class="grid-3">
            <div>
                <label>Cor de Conferência da Linha</label>
                <select name="cor_linha">
                    <option value="branco">Branco (Padrão)</option>
                    <option value="verde">Verde (Conferido / Pago)</option>
                    <option value="amarelo">Amarelo (Aguardando / Pendente)</option>
                    <option value="azul">Azul (Documentação / Emplacamento)</option>
                    <option value="vermelho">Vermelho (Atenção / Divergência)</option>
                </select>
            </div>
            <div>
                <label>Comprovante de Pagamento (Imagem/PDF)</label>
                <input type="file" name="comprovante" accept="image/*,.pdf">
            </div>
            <div>
                <label>Observação</label>
                <input type="text" name="observacoes" placeholder="Detalhes adicionais da venda...">
            </div>
        </div>

        <button type="submit" class="btn-verde">Lançar Venda na Planilha</button>
    </form>
</div>

<!-- EDIÇÃO DE VENDAS (EXCLUSIVA DO ADM) -->
<div class="card" style="border-top:4px solid #f59e0b;">
    <h3>Editar / Excluir Vendas Lançadas (<?= htmlspecialchars($textoPeriodo) ?>)</h3>
    <div class="excel-wrap" style="max-height: 450px; overflow-y: auto;">
        <table class="excel-table">
            <thead>
                <tr>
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
                    <th>Comprovante</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$vendasAdm || $vendasAdm->num_rows === 0): ?>
                    <tr><td colspan="18" style="text-align:center; padding:18px; color:#6b7280;">Nenhuma venda neste período.</td></tr>
                <?php else: ?>
                    <?php while ($v = $vendasAdm->fetch_assoc()): $fid = "adm_v_" . $v['id']; $comp = trim($v['comprovante'] ?? ''); ?>
                    <tr>
                        <td>
                            <form id="<?= $fid ?>" method="POST" action="loja.php?aba=adm<?= $queryPeriodoUrl ?>" enctype="multipart/form-data">
                                <input type="hidden" name="editar_venda_adm" value="1">
                                <input type="hidden" name="id_venda" value="<?= $v['id'] ?>">
                            </form>
                            <input form="<?= $fid ?>" type="date" name="data_venda" value="<?= $v['data_venda'] ?>" style="min-width:120px;">
                        </td>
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
                        if (isset($_GET['excluir_venda'])) {
    $conn->query("DELETE FROM vendas_motos WHERE id = " . (int)$_GET['excluir_venda']);
    $msg = "Venda excluída da planilha.";
}

// 3. Cadastrar Nova Moto no Estoque
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cadastrar_moto'])) {
    $chassi = strtoupper(trim($_POST['chassi']));
    $ano    = trim($_POST['ano_modelo']);
    $modelo = strtoupper(trim($_POST['nome_moto']));
    $cor    = trim($_POST['cor_moto']);
    $dataEn = $_POST['data_entrada'] ?: date('Y-m-d');
    $mesRef = date('Y-m', strtotime($dataEn));

    $img1 = "";
    if (!empty($_FILES['nota1']['tmp_name']) && $_FILES['nota1']['error'] === UPLOAD_ERR_OK) {
        $t1 = $_FILES['nota1']['type'] ?: 'image/jpeg';
        $img1 = "data:$t1;base64," . base64_encode(file_get_contents($_FILES['nota1']['tmp_name']));
    }

    $img2 = "";
    if (!empty($_FILES['nota2']['tmp_name']) && $_FILES['nota2']['error'] === UPLOAD_ERR_OK) {
        $t2 = $_FILES['nota2']['type'] ?: 'image/jpeg';
        $img2 = "data:$t2;base64," . base64_encode(file_get_contents($_FILES['nota2']['tmp_name']));
    }

    $stmt = $conn->prepare("INSERT INTO estoque_motos (chassi, ano_modelo, nome_moto, cor_moto, nota_img1, nota_img2, mes_referencia, data_entrada) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssss", $chassi, $ano, $modelo, $cor, $img1, $img2, $mesRef, $dataEn);
    if ($stmt->execute()) {
        $msg = "Moto cadastrada no estoque com sucesso!";
    }
}

// 4. Editar Moto no Estoque
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_moto'])) {
    $id     = (int)$_POST['id_moto'];
    $chassi = strtoupper(trim($_POST['chassi']));
    $ano    = trim($_POST['ano_modelo']);
    $modelo = strtoupper(trim($_POST['nome_moto']));
    $cor    = trim($_POST['cor_moto']);
    $status = $_POST['status_estoque'];

    $stmt = $conn->prepare("UPDATE estoque_motos SET chassi=?, ano_modelo=?, nome_moto=?, cor_moto=?, status_estoque=? WHERE id=?");
    $stmt->bind_param("sssssi", $chassi, $ano, $modelo, $cor, $status, $id);
    $stmt->execute();
    $msg = "Dados da moto atualizados no estoque!";
}

if (isset($_GET['excluir_moto'])) {
    $conn->query("DELETE FROM estoque_motos WHERE id = " . (int)$_GET['excluir_moto']);
    $msg = "Moto excluída do estoque.";
}

$motosDisponiveis = $conn->query("SELECT chassi, nome_moto FROM estoque_motos WHERE status_estoque = 'Disponível' ORDER BY id DESC");
$listaMotos = $conn->query("SELECT id, chassi, ano_modelo, nome_moto, cor_moto, status_estoque, data_entrada, (LENGTH(nota_img1) > 0) AS tem_n1, (LENGTH(nota_img2) > 0) AS tem_n2 FROM estoque_motos WHERE $condicaoPeriodo ORDER BY data_entrada DESC, id DESC");
$vendasAdm = $conn->query("SELECT id, data_venda, vendedor, modo_venda, chassi, modelo_moto, cliente, regiao, valor, valor_financiado, banco, forma_pagamento, moto_entrada, custo_emplacamento, custo_capacete, total, observacoes, comprovante FROM vendas_motos WHERE $condicaoPeriodo ORDER BY data_venda DESC, id DESC");
?>

<div class="card" style="display:flex; justify-content:space-between; align-items:center;">
    <div>
        <h2 style="margin:0;">Painel Administrativo — Lançamentos e Edição</h2>
        <small style="color:#64748b;">Todo lançamento ou alteração feita aqui reflete automaticamente na Planilha de Vendas e no Estoque</small>
    </div>
    <a href="loja.php?aba=adm<?= $queryPeriodoUrl ?>&bloquear_adm=1" class="btn" style="background:#e5e7eb; color:#111;">Bloquear Adm</a>
</div>

<?php if ($msg): ?><div class="badge bg-concluido" style="padding:12px; margin-bottom:15px; display:block;"><?= $msg ?></div><?php endif; ?>

<!-- FORMULÁRIO 1: LANÇAR NOVA VENDA -->
<div class="card" style="border-top:4px solid #10b981;">
    <h3>Lançar Nova Venda de Moto</h3>
    <form method="POST" action="loja.php?aba=adm<?= $queryPeriodoUrl ?>" enctype="multipart/form-data">
        <input type="hidden" name="lancar_venda" value="1">

        <div class="grid-4">
            <div>
                <label>Data da Venda</label>
                <input type="date" name="data_venda" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div>
                <label>Vendedor</label>
                <input type="text" name="vendedor" required placeholder="Nome do vendedor">
            </div>
            <div>
                <label>Modo de Venda</label>
                <select name="modo_venda" required>
                    <option value="Presencial">Presencial</option>
                    <option value="On-line">On-line</option>
                </select>
            </div>
            <div>
                <label>Região / Cidade</label>
                <input type="text" name="regiao" required placeholder="Ex: Divinópolis">
            </div>
        </div>

        <div class="grid-3">
            <div>
                <label>Chassi (Selecione do Estoque ou Digite)</label>
                <input type="text" id="vendaChassi" name="chassi" list="listaChassis" required placeholder="Chassi da moto" onchange="preencherModeloVenda(this.value)">
                <datalist id="listaChassis">
                    <?php 
                    $mapaMotos = array();
                    if ($motosDisponiveis) {
                        while ($md = $motosDisponiveis->fetch_assoc()): 
                            $mapaMotos[$md['chassi']] = $md['nome_moto'];
                    ?>
                        <option value="<?= htmlspecialchars($md['chassi']) ?>"><?= htmlspecialchars($md['nome_moto']) ?></option>
                    <?php 
                        endwhile;
                    }
                    ?>
                </datalist>
            </div>
            <div>
                <label>Modelo da Moto</label>
                <input type="text" id="vendaModelo" name="modelo_moto" required placeholder="Ex: SHI 175 EFI">
            </div>
            <div>
                <label>Nome do Cliente</label>
                <input type="text" name="cliente" required placeholder="Nome completo do cliente">
            </div>
        </div>
        if (isset($_GET['excluir_venda'])) {
    $conn->query("DELETE FROM vendas_motos WHERE id = " . (int)$_GET['excluir_venda']);
    $msg = "Venda excluída da planilha.";
}

// 3. Cadastrar Nova Moto no Estoque
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cadastrar_moto'])) {
    $chassi = strtoupper(trim($_POST['chassi']));
    $ano    = trim($_POST['ano_modelo']);
    $modelo = strtoupper(trim($_POST['nome_moto']));
    $cor    = trim($_POST['cor_moto']);
    $dataEn = $_POST['data_entrada'] ?: date('Y-m-d');
    $mesRef = date('Y-m', strtotime($dataEn));

    $img1 = "";
    if (!empty($_FILES['nota1']['tmp_name']) && $_FILES['nota1']['error'] === UPLOAD_ERR_OK) {
        $t1 = $_FILES['nota1']['type'] ?: 'image/jpeg';
        $img1 = "data:$t1;base64," . base64_encode(file_get_contents($_FILES['nota1']['tmp_name']));
    }

    $img2 = "";
    if (!empty($_FILES['nota2']['tmp_name']) && $_FILES['nota2']['error'] === UPLOAD_ERR_OK) {
        $t2 = $_FILES['nota2']['type'] ?: 'image/jpeg';
        $img2 = "data:$t2;base64," . base64_encode(file_get_contents($_FILES['nota2']['tmp_name']));
    }

    $stmt = $conn->prepare("INSERT INTO estoque_motos (chassi, ano_modelo, nome_moto, cor_moto, nota_img1, nota_img2, mes_referencia, data_entrada) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssss", $chassi, $ano, $modelo, $cor, $img1, $img2, $mesRef, $dataEn);
    if ($stmt->execute()) {
        $msg = "Moto cadastrada no estoque com sucesso!";
    }
}

// 4. Editar Moto no Estoque
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_moto'])) {
    $id     = (int)$_POST['id_moto'];
    $chassi = strtoupper(trim($_POST['chassi']));
    $ano    = trim($_POST['ano_modelo']);
    $modelo = strtoupper(trim($_POST['nome_moto']));
    $cor    = trim($_POST['cor_moto']);
    $status = $_POST['status_estoque'];

    $stmt = $conn->prepare("UPDATE estoque_motos SET chassi=?, ano_modelo=?, nome_moto=?, cor_moto=?, status_estoque=? WHERE id=?");
    $stmt->bind_param("sssssi", $chassi, $ano, $modelo, $cor, $status, $id);
    $stmt->execute();
    $msg = "Dados da moto atualizados no estoque!";
}

if (isset($_GET['excluir_moto'])) {
    $conn->query("DELETE FROM estoque_motos WHERE id = " . (int)$_GET['excluir_moto']);
    $msg = "Moto excluída do estoque.";
}

$motosDisponiveis = $conn->query("SELECT chassi, nome_moto FROM estoque_motos WHERE status_estoque = 'Disponível' ORDER BY id DESC");
$listaMotos = $conn->query("SELECT id, chassi, ano_modelo, nome_moto, cor_moto, status_estoque, data_entrada, (LENGTH(nota_img1) > 0) AS tem_n1, (LENGTH(nota_img2) > 0) AS tem_n2 FROM estoque_motos WHERE $condicaoPeriodo ORDER BY data_entrada DESC, id DESC");
$vendasAdm = $conn->query("SELECT id, data_venda, vendedor, modo_venda, chassi, modelo_moto, cliente, regiao, valor, valor_financiado, banco, forma_pagamento, moto_entrada, custo_emplacamento, custo_capacete, total, observacoes, comprovante FROM vendas_motos WHERE $condicaoPeriodo ORDER BY data_venda DESC, id DESC");
?>

<div class="card" style="display:flex; justify-content:space-between; align-items:center;">
    <div>
        <h2 style="margin:0;">Painel Administrativo — Lançamentos e Edição</h2>
        <small style="color:#64748b;">Todo lançamento ou alteração feita aqui reflete automaticamente na Planilha de Vendas e no Estoque</small>
    </div>
    <a href="loja.php?aba=adm<?= $queryPeriodoUrl ?>&bloquear_adm=1" class="btn" style="background:#e5e7eb; color:#111;">Bloquear Adm</a>
</div>

<?php if ($msg): ?><div class="badge bg-concluido" style="padding:12px; margin-bottom:15px; display:block;"><?= $msg ?></div><?php endif; ?>

<!-- FORMULÁRIO 1: LANÇAR NOVA VENDA -->
<div class="card" style="border-top:4px solid #10b981;">
    <h3>Lançar Nova Venda de Moto</h3>
    <form method="POST" action="loja.php?aba=adm<?= $queryPeriodoUrl ?>" enctype="multipart/form-data">
        <input type="hidden" name="lancar_venda" value="1">

        <div class="grid-4">
            <div>
                <label>Data da Venda</label>
                <input type="date" name="data_venda" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div>
                <label>Vendedor</label>
                <input type="text" name="vendedor" required placeholder="Nome do vendedor">
            </div>
            <div>
                <label>Modo de Venda</label>
                <select name="modo_venda" required>
                    <option value="Presencial">Presencial</option>
                    <option value="On-line">On-line</option>
                </select>
            </div>
            <div>
                <label>Região / Cidade</label>
                <input type="text" name="regiao" required placeholder="Ex: Divinópolis">
            </div>
        </div>

        <div class="grid-3">
            <div>
                <label>Chassi (Selecione do Estoque ou Digite)</label>
                <input type="text" id="vendaChassi" name="chassi" list="listaChassis" required placeholder="Chassi da moto" onchange="preencherModeloVenda(this.value)">
                <datalist id="listaChassis">
                    <?php 
                    $mapaMotos = array();
                    if ($motosDisponiveis) {
                        while ($md = $motosDisponiveis->fetch_assoc()): 
                            $mapaMotos[$md['chassi']] = $md['nome_moto'];
                    ?>
                        <option value="<?= htmlspecialchars($md['chassi']) ?>"><?= htmlspecialchars($md['nome_moto']) ?></option>
                    <?php 
                        endwhile;
                    }
                    ?>
                </datalist>
            </div>
            <div>
                <label>Modelo da Moto</label>
                <input type="text" id="vendaModelo" name="modelo_moto" required placeholder="Ex: SHI 175 EFI">
            </div>
            <div>
                <label>Nome do Cliente</label>
                <input type="text" name="cliente" required placeholder="Nome completo do cliente">
            </div>
        </div>
        <td><input form="<?= $fid ?>" type="number" step="0.01" name="valor" value="<?= number_format((float)$v['valor'], 2, '.', '') ?>" style="min-width:85px;"></td>
                        <td><input form="<?= $fid ?>" type="number" step="0.01" name="valor_financiado" value="<?= number_format((float)$v['valor_financiado'], 2, '.', '') ?>" style="min-width:85px;"></td>
                        <td>
                            <select form="<?= $fid ?>" name="banco" style="min-width:105px;">
                                <?php foreach(array('À Vista / Sem Banco', 'Pan', 'Motrix', 'BV', 'Santander', 'Bradesco', 'Altis', 'Fontecred', 'C6') as $b): ?>
                                    <option value="<?= $b ?>" <?= $v['banco']===$b?'selected':'' ?>><?= $b ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <select form="<?= $fid ?>" name="forma_pagamento" style="min-width:105px;">
                                <?php foreach(array('Pix', 'Dinheiro', 'Cartão', 'Carta de Crédito', 'Financiamento + Entrada') as $fp): ?>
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
                            <div style="display:flex; align-items:center; gap:5px;">
                                <?php if (!empty($comp) && strpos($comp, 'http') === 0): ?>
                                    <a href="<?= htmlspecialchars($comp) ?>" target="_blank" class="btn btn-azul" style="padding:3px 6px; font-size:0.75em;">Ver</a>
                                <?php elseif (!empty($comp)): ?>
                                    <a href="ver_anexo_moto.php?id=<?= $v['id'] ?>&tipo=comp" target="_blank" class="btn btn-azul" style="padding:3px 6px; font-size:0.75em;">Ver</a>
                                <?php endif; ?>
                                <input form="<?= $fid ?>" type="file" name="novo_comprovante" accept="image/*,.pdf" style="width:95px; font-size:0.75em;">
                            </div>
                        </td>
                        <td>
                            <button form="<?= $fid ?>" type="submit" class="btn btn-verde" style="padding:4px 8px; font-size:0.78em;">Salvar</button>
                            <a href="loja.php?aba=adm<?= $queryPeriodoUrl ?>&excluir_venda=<?= $v['id'] ?>" class="btn btn-vermelho" style="padding:4px 8px; font-size:0.78em;" onclick="return confirm('Excluir esta venda?')">X</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- FORMULÁRIO 2: ENTRADA DE ESTOQUE (COM LEITOR OCR OU MANUAL) -->
<div class="card" style="border-top:4px solid #2563eb;">
    <h3>Entrada de Estoque — Leitura Automática de Nota ou Manual</h3>
    <p style="color:#64748b; font-size:0.9em; margin-top:-6px;">Envie até 2 imagens/prints da Nota Fiscal para ler Chassi, Ano e Modelo automaticamente, ou digite manualmente.</p>

    <form method="POST" action="loja.php?aba=adm<?= $queryPeriodoUrl ?>" enctype="multipart/form-data">
        <input type="hidden" name="cadastrar_moto" value="1">

        <div class="grid-2" style="background:#f8fafc; padding:14px; border-radius:6px; border:1px dashed #94a3b8; margin-bottom:15px;">
            <div>
                <label>Imagem / Print 1 da Nota de Entrada</label>
                <input type="file" id="nota1" name="nota1" accept="image/*" onchange="lerNotaOCR(this)">
            </div>
            <div>
                <label>Imagem / Print 2 da Nota (Opcional)</label>
                <input type="file" id="nota2" name="nota2" accept="image/*" onchange="lerNotaOCR(this)">
            </div>
            <div id="statusOCR" style="grid-column: 1 / -1; font-size:0.88em; font-weight:bold; color:#2563eb; display:none;"></div>
        </div>
        <div class="grid-4">
            <div>
                <label>Chassi (17 dígitos)</label>
                <input type="text" id="campoChassi" name="chassi" required placeholder="Ex: 99HSHF175VS002449">
            </div>
            <div>
                <label>Ano Fab./Modelo</label>
                <input type="text" id="campoAno" name="ano_modelo" required placeholder="Ex: 2026/2027">
            </div>
            <div>
                <label>Modelo da Moto</label>
                <input type="text" id="campoModelo" name="nome_moto" required placeholder="Ex: SHI 175 EFI / JEF 170">
            </div>
            <div>
                <label>Cor da Moto</label>
                <input type="text" id="campoCor" name="cor_moto" placeholder="Ex: Vermelha / Preta">
            </div>
        </div>

        <div class="grid-2">
            <div>
                <label>Data de Entrada</label>
                <input type="date" name="data_entrada" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div style="display:flex; align-items:flex-end;">
                <button type="submit" class="btn-azul" style="width:100%;">Salvar Moto no Estoque</button>
            </div>
        </div>
    </form>
</div>

<!-- EDIÇÃO DO ESTOQUE (EXCLUSIVA DO ADM) -->
<div class="card">
    <h3>Editar / Gerenciar Estoque (<?= htmlspecialchars($textoPeriodo) ?>)</h3>
    <div class="excel-wrap">
        <table class="excel-table">
            <thead>
                <tr>
                    <th>Entrada</th>
                    <th>Chassi</th>
                    <th>Ano</th>
                    <th>Modelo</th>
                    <th>Cor</th>
                    <th>Status</th>
                    <th>Notas</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$listaMotos || $listaMotos->num_rows === 0): ?>
                    <tr><td colspan="8" style="text-align:center; padding:18px; color:#6b7280;">Nenhuma moto registrada neste período.</td></tr>
                <?php else: ?>
                    <?php while ($m = $listaMotos->fetch_assoc()): $fid = "form_m_" . $m['id']; ?>
                    <tr>
                        <td>
                            <form id="<?= $fid ?>" method="POST" action="loja.php?aba=adm<?= $queryPeriodoUrl ?>">
                                <input type="hidden" name="editar_moto" value="1">
                                <input type="hidden" name="id_moto" value="<?= $m['id'] ?>">
                            </form>
                            <?= date('d/m/Y', strtotime($m['data_entrada'])) ?>
                        </td>
                        <td><input form="<?= $fid ?>" type="text" name="chassi" value="<?= htmlspecialchars($m['chassi']) ?>"></td>
                        <td><input form="<?= $fid ?>" type="text" name="ano_modelo" value="<?= htmlspecialchars($m['ano_modelo']) ?>" style="min-width:75px;"></td>
                        <td><input form="<?= $fid ?>" type="text" name="nome_moto" value="<?= htmlspecialchars($m['nome_moto']) ?>"></td>
                        <td><input form="<?= $fid ?>" type="text" name="cor_moto" value="<?= htmlspecialchars($m['cor_moto']) ?>" style="min-width:80px;"></td>
                        <td>
                            <select form="<?= $fid ?>" name="status_estoque">
                                <option value="Disponível" <?= $m['status_estoque']==='Disponível'?'selected':'' ?>>Disponível</option>
                                <option value="Vendida" <?= $m['status_estoque']==='Vendida'?'selected':'' ?>>Vendida</option>
                            </select>
                        </td>
                        <td>
                            <?php if ($m['tem_n1']): ?><a href="ver_anexo_moto.php?id=<?= $m['id'] ?>&tipo=nota1" target="_blank" class="btn btn-azul" style="padding:3px 6px; font-size:0.78em;">Nota 1</a><?php endif; ?>
                            <?php if ($m['tem_n2']): ?><a href="ver_anexo_moto.php?id=<?= $m['id'] ?>&tipo=nota2" target="_blank" class="btn btn-azul" style="padding:3px 6px; font-size:0.78em;">Nota 2</a><?php endif; ?>
                        </td>
                        <td>
                            <button form="<?= $fid ?>" type="submit" class="btn btn-verde" style="padding:4px 8px; font-size:0.78em;">Salvar</button>
                            <a href="loja.php?aba=adm<?= $queryPeriodoUrl ?>&excluir_moto=<?= $m['id'] ?>" class="btn btn-vermelho" style="padding:4px 8px; font-size:0.78em;" onclick="return confirm('Excluir esta moto?')">X</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const mapaMotos = <?= json_encode($mapaMotos) ?>;
function preencherModeloVenda(chassi) {
    const c = chassi.trim().toUpperCase();
    if (mapaMotos[c]) {
        document.getElementById('vendaModelo').value = mapaMotos[c];
    }
}
function somarTotalVenda() {
    const v = parseFloat(document.getElementById('vValor').value) || 0;
    const e = parseFloat(document.getElementById('vEmp').value) || 0;
    const c = parseFloat(document.getElementById('vCap').value) || 0;
    document.getElementById('vTotal').value = (v + e + c).toFixed(2);
}

function carregarTesseract() {
    return new Promise((resolve, reject) => {
        if (window.Tesseract) return resolve();
        const s = document.createElement('script');
        s.src = 'https://jsdelivr.net';
        s.onload = resolve;
        s.onerror = reject;
        document.head.appendChild(s);
    });
}

async function lerNotaOCR(input) {
    const file = input.files.item(0);
    if (!file) return;

    const statusEl = document.getElementById('statusOCR');
    statusEl.style.display = 'block';
    statusEl.style.color = '#2563eb';
    statusEl.textContent = 'Preparando leitor e analisando imagem da nota...';

    try {
        await carregarTesseract();
        const { data: { text } } = await Tesseract.recognize(file, 'por');
        const textoLimpo = text.toUpperCase();

        const matchChassi = textoLimpo.match(/\b[A-HJ-NPR-Z0-9]{17}\b/);
        if (matchChassi && !document.getElementById('campoChassi').value) {
            document.getElementById('campoChassi').value = matchChassi.at(0);
        }

        const matchAno = textoLimpo.match(/\b(202[0-9]\/202[0-9]|202[4-9])\b/);
        if (matchAno && !document.getElementById('campoAno').value) {
            document.getElementById('campoAno').value = matchAno.at(0);
        }

        const modelos = ['SHI 175', 'JEF 170', 'SHI 170', 'STORM 200', 'JET 125', 'JET 50', 'PHOENIX', 'WORKER 125', 'WORKER 150', 'URBAN 150', 'FREE 150', 'IRON 250', 'TITANIUM 250'];
        for (const mod of modelos) {
            if (textoLimpo.includes(mod) && !document.getElementById('campoModelo').value) {
                document.getElementById('campoModelo').value = mod;
                break;
            }
        }

        statusEl.style.color = '#16a34a';
        statusEl.textContent = 'Leitura concluída! Confira ou complete os campos abaixo antes de salvar.';
    } catch (e) {
        statusEl.style.color = '#dc2626';
        statusEl.textContent = 'Não foi possível ler automaticamente; preencha os campos manualmente.';
    }
}
</script>


 