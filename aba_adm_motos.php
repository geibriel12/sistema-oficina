<?php
// Trava de senha administrativa
if (isset($_POST['senha_adm_motos'])) {
    if ($_POST['senha_adm_motos'] === 'Hadade') {
        $_SESSION['adm_motos_liberado'] = true;
    } else {
        $erroSenha = "Senha incorreta.";
    }
}

if (isset($_GET['bloquear_adm'])) {
    unset($_SESSION['adm_motos_liberado']);
    echo "<script>location.href='loja.php?aba=adm{$queryPeriodoUrl}';</script>";
    exit;
}

if (empty($_SESSION['adm_motos_liberado'])):
?>
<div class="card" style="max-width:400px; margin: 70px auto; text-align:center; border-top: 4px solid #d90429;">
    <h2>Acesso Restrito — Adm Loja</h2>
    <p style="color:#6b7280; font-size:0.9em;">Informe a senha administrativa para lançar ou editar vendas e estoque.</p>
    <?php if (!empty($erroSenha)): ?><div class="alerta-erro"><?= $erroSenha ?></div><?php endif; ?>
    <form method="POST" action="loja.php?aba=adm<?= $queryPeriodoUrl ?>">
        <input type="password" name="senha_adm_motos" placeholder="Senha" required autofocus>
        <button type="submit" class="btn-shineray" style="width:100%;">ACESSAR PAINEL ADM</button>
    </form>
</div>
<?php
return;
endif;

$msg = "";
$secaoAbertaInicial = "";
$mapaMotos = array();

// 1. Lançar Nova Venda
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lancar_venda'])) {
    $dataVenda = $_POST['data_venda'] ?: date('Y-m-d');
    $vendedor  = trim($_POST['vendedor']);
    $modo      = $_POST['modo_venda'] ?? 'Presencial';
    $chassi    = strtoupper(trim($_POST['chassi']));
    $modelo    = strtoupper(trim($_POST['modelo_moto']));
    $cliente   = strtoupper(trim($_POST['cliente']));
    $regiao    = trim($_POST['regiao']);
    $valor     = (float)$_POST['valor'];
    $financ    = (float)$_POST['valor_financiado'];
    $banco     = $_POST['banco'] ?? 'À Vista / Sem Banco';
    $pagto     = $_POST['forma_pagamento'] ?? 'Pix';
    $entrada   = trim($_POST['moto_entrada']);
    $emp       = (float)$_POST['custo_emplacamento'];
    $cap       = (float)$_POST['custo_capacete'];
    $total     = (float)$_POST['total'];
    $obs       = trim($_POST['observacoes']);
    $corLinha  = $_POST['cor_linha'] ?? 'branco';
    $mesRef    = date('Y-m', strtotime($dataVenda));

    $compBase64 = "";
    if (!empty($_FILES['comprovante']['tmp_name']) && $_FILES['comprovante']['error'] === UPLOAD_ERR_OK) {
        $tipo = $_FILES['comprovante']['type'] ?: 'image/jpeg';
        $compBase64 = "data:$tipo;base64," . base64_encode(file_get_contents($_FILES['comprovante']['tmp_name']));
    }

    $stmt = $conn->prepare("INSERT INTO vendas_motos 
        (data_venda, vendedor, modo_venda, chassi, modelo_moto, cliente, regiao, valor, valor_financiado, banco, forma_pagamento, moto_entrada, custo_emplacamento, custo_capacete, total, observacoes, cor_linha, comprovante, mes_referencia) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param(
        "sssssssddsssdddssss",
        $dataVenda, $vendedor, $modo, $chassi, $modelo, $cliente, $regiao,
        $valor, $financ, $banco, $pagto, $entrada, $emp, $cap, $total, $obs, $corLinha, $compBase64, $mesRef
    );

    if ($stmt->execute()) {
        if (!empty($chassi)) {
            $stmtEst = $conn->prepare("UPDATE estoque_motos SET status_estoque = 'Vendida' WHERE chassi = ?");
            $stmtEst->bind_param("s", $chassi);
            $stmtEst->execute();
        }
        $msg = "Venda lançada com sucesso na planilha!";
        $secaoAbertaInicial = "secVendasLancadas";
    }
}
// 2. Editar Venda Existente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_venda_adm'])) {
    $idVenda   = (int)$_POST['id_venda'];
    $dataVenda = $_POST['data_venda'];
    $vendedor  = trim($_POST['vendedor']);
    $modo      = $_POST['modo_venda'];
    $chassi    = strtoupper(trim($_POST['chassi']));
    $modelo    = strtoupper(trim($_POST['modelo_moto']));
    $cliente   = strtoupper(trim($_POST['cliente']));
    $regiao    = trim($_POST['regiao']);
    $valor     = (float)$_POST['valor'];
    $financ    = (float)$_POST['valor_financiado'];
    $banco     = $_POST['banco'];
    $pagto     = $_POST['forma_pagamento'];
    $entrada   = trim($_POST['moto_entrada']);
    $emp       = (float)$_POST['custo_emplacamento'];
    $cap       = (float)$_POST['custo_capacete'];
    $total     = (float)$_POST['total'];
    $obs       = trim($_POST['observacoes']);
    $mesRef    = date('Y-m', strtotime($dataVenda));

    $stmt = $conn->prepare("UPDATE vendas_motos SET 
        data_venda=?, vendedor=?, modo_venda=?, chassi=?, modelo_moto=?, cliente=?, regiao=?, 
        valor=?, valor_financiado=?, banco=?, forma_pagamento=?, moto_entrada=?, 
        custo_emplacamento=?, custo_capacete=?, total=?, observacoes=?, mes_referencia=? 
        WHERE id=?");
    $stmt->bind_param(
        "sssssssddsssdddssi",
        $dataVenda, $vendedor, $modo, $chassi, $modelo, $cliente, $regiao,
        $valor, $financ, $banco, $pagto, $entrada, $emp, $cap, $total, $obs, $mesRef, $idVenda
    );
    $stmt->execute();

    if (!empty($_FILES['novo_comprovante']['tmp_name']) && $_FILES['novo_comprovante']['error'] === UPLOAD_ERR_OK) {
        $tipo = $_FILES['novo_comprovante']['type'] ?: 'image/jpeg';
        $compBase64 = "data:$tipo;base64," . base64_encode(file_get_contents($_FILES['novo_comprovante']['tmp_name']));
        $stmtC = $conn->prepare("UPDATE vendas_motos SET comprovante = ? WHERE id = ?");
        $stmtC->bind_param("si", $compBase64, $idVenda);
        $stmtC->execute();
    }

    $msg = "Venda atualizada com sucesso!";
    $secaoAbertaInicial = "secVendasLancadas";
}

if (isset($_GET['excluir_venda'])) {
    $conn->query("DELETE FROM vendas_motos WHERE id = " . (int)$_GET['excluir_venda']);
    $msg = "Venda excluída da planilha.";
    $secaoAbertaInicial = "secVendasLancadas";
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
        $secaoAbertaInicial = "secListaEstoque";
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
    $secaoAbertaInicial = "secListaEstoque";
}

if (isset($_GET['excluir_moto'])) {
    $conn->query("DELETE FROM estoque_motos WHERE id = " . (int)$_GET['excluir_moto']);
    $msg = "Moto excluída do estoque.";
    $secaoAbertaInicial = "secListaEstoque";
}

$motosDisponiveis = $conn->query("SELECT chassi, nome_moto FROM estoque_motos WHERE status_estoque = 'Disponível' ORDER BY id DESC");
$listaMotos = $conn->query("SELECT id, chassi, ano_modelo, nome_moto, cor_moto, status_estoque, data_entrada, (LENGTH(nota_img1) > 0) AS tem_n1, (LENGTH(nota_img2) > 0) AS tem_n2 FROM estoque_motos ORDER BY data_entrada DESC, id DESC");
$vendasAdm = $conn->query("SELECT id, data_venda, vendedor, modo_venda, chassi, modelo_moto, cliente, regiao, valor, valor_financiado, banco, forma_pagamento, moto_entrada, custo_emplacamento, custo_capacete, total, observacoes, comprovante FROM vendas_motos ORDER BY data_venda DESC, id DESC");

$arrayVendasAdm = [];
$vendedoresAdmFiltro = [];
$bancosAdmFiltro = [];
if ($vendasAdm) {
    while ($row = $vendasAdm->fetch_assoc()) {
        $arrayVendasAdm[] = $row;
        if (!empty(trim($row['vendedor']))) $vendedoresAdmFiltro[trim($row['vendedor'])] = true;
        if (!empty(trim($row['banco']))) $bancosAdmFiltro[trim($row['banco'])] = true;
    }
}
ksort($vendedoresAdmFiltro);
ksort($bancosAdmFiltro);

$arrayMotosAdm = [];
if ($listaMotos) {
    while ($rowM = $listaMotos->fetch_assoc()) {
        $arrayMotosAdm[] = $rowM;
    }
}
?>
<style>
.cabecalho-colapsavel {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}
.btn-ver-secao {
    background: #2563eb;
    color: #fff;
    border: none;
    padding: 7px 16px;
    border-radius: 5px;
    font-weight: 700;
    font-size: 0.85em;
    cursor: pointer;
}
.btn-ver-secao:hover { background: #1d4ed8; }
.filtros-adm-barra {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr auto;
    gap: 8px;
    background: #f8fafc;
    padding: 10px;
    border-radius: 6px;
    border: 1px solid #e2e8f0;
    margin: 14px 0 10px 0;
}
.filtros-adm-barra input,
.filtros-adm-barra select {
    margin-bottom: 0 !important;
    padding: 7px 10px !important;
    font-size: 0.86em !important;
}
@media (max-width: 850px) {
    .filtros-adm-barra { grid-template-columns: 1fr; }
}
</style>

<div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
    <div>
        <h2 style="margin:0;">Painel Administrativo — Lançamentos e Edição</h2>
        <small style="color:#64748b;">Clique em <strong>Exibir</strong> na seção desejada para abrir os formulários ou planilhas</small>
    </div>
    <a href="loja.php?aba=adm<?= $queryPeriodoUrl ?>&bloquear_adm=1" class="btn" style="background:#e5e7eb; color:#111;">Bloquear Adm</a>
</div>

<?php if ($msg): ?><div class="badge bg-concluido" style="padding:12px; margin-bottom:15px; display:block;"><?= $msg ?></div><?php endif; ?>

<div class="card" style="border-top:4px solid #10b981;">
    <div class="cabecalho-colapsavel">
        <div>
            <h3 style="margin:0;">Lançar Nova Venda de Moto</h3>
            <small style="color:#64748b;">Registrar venda na planilha e dar baixa automática no estoque</small>
        </div>
        <button type="button" class="btn-ver-secao" onclick="var el=document.getElementById('secLancarVenda'); if(el.style.display==='none'){el.style.display='block';this.textContent='Ocultar';this.style.background='#475569';}else{el.style.display='none';this.textContent='Exibir';this.style.background='#2563eb';}">Exibir</button>
    </div>

    <div id="secLancarVenda" style="display:none; margin-top:16px; border-top:1px solid #e2e8f0; padding-top:16px;">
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
</div>
<div class="card" style="border-top:4px solid #f59e0b;">
    <div class="cabecalho-colapsavel">
        <div>
            <h3 style="margin:0;">Planilha de Vendas Lançadas — Editar / Excluir (<?= count($arrayVendasAdm) ?> registros)</h3>
            <small style="color:#64748b;">Visualize, filtre, edite ou exclua qualquer venda já registrada no sistema</small>
        </div>
        <button type="button" class="btn-ver-secao" id="btnToggleSecVendas" onclick="var el=document.getElementById('secVendasLancadas'); if(el.style.display==='none'){el.style.display='block';this.textContent='Ocultar';this.style.background='#475569';}else{el.style.display='none';this.textContent='Exibir';this.style.background='#2563eb';}">
            <?= $secaoAbertaInicial === 'secVendasLancadas' ? 'Ocultar' : 'Exibir' ?>
        </button>
    </div>

    <div id="secVendasLancadas" style="display:<?= $secaoAbertaInicial === 'secVendasLancadas' ? 'block' : 'none' ?>;">
        <div class="filtros-adm-barra">
            <input type="text" id="admFiltroBusca" placeholder="Filtrar cliente, chassi, modelo, região..." oninput="filtrarVendasAdm()">
            
            <select id="admFiltroMes" onchange="filtrarVendasAdm()">
                <option value="">Todos os Meses/Anos</option>
                <?php 
                $mesesDisponiveis = [];
                foreach ($arrayVendasAdm as $itemV) {
                    $ym = substr($itemV['data_venda'], 0, 7);
                    if ($ym) $mesesDisponiveis[$ym] = true;
                }
                krsort($mesesDisponiveis);
                foreach ($mesesDisponiveis as $ym => $_): 
                    $partes = explode('-', $ym);
                    $labelYm = ($partes[1] ?? '') . '/' . ($partes[0] ?? '');
                ?>
                    <option value="<?= $ym ?>"><?= $labelYm ?></option>
                <?php endforeach; ?>
            </select>

            <select id="admFiltroVendedor" onchange="filtrarVendasAdm()">
                <option value="">Todos os Vendedores</option>
                <?php foreach ($vendedoresAdmFiltro as $vend => $_): ?>
                    <option value="<?= htmlspecialchars($vend) ?>"><?= htmlspecialchars($vend) ?></option>
                <?php endforeach; ?>
            </select>

            <select id="admFiltroBanco" onchange="filtrarVendasAdm()">
                <option value="">Todos os Bancos</option>
                <?php foreach ($bancosAdmFiltro as $bnc => $_): ?>
                    <option value="<?= htmlspecialchars($bnc) ?>"><?= htmlspecialchars($bnc) ?></option>
                <?php endforeach; ?>
            </select>

            <button type="button" class="btn" style="background:#e2e8f0; color:#1e293b; padding:7px 12px;" onclick="document.getElementById('admFiltroBusca').value=''; document.getElementById('admFiltroMes').value=''; document.getElementById('admFiltroVendedor').value=''; document.getElementById('admFiltroBanco').value=''; filtrarVendasAdm();">Limpar</button>
        </div>

        <div class="excel-wrap" style="max-height: 520px; overflow-y: auto;">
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
                    <?php if (empty($arrayVendasAdm)): ?>
                        <tr><td colspan="18" style="text-align:center; padding:18px; color:#6b7280;">Nenhuma venda lançada no sistema.</td></tr>
                    <?php else: ?>
                        <?php foreach ($arrayVendasAdm as $v): 
                            $fid = "adm_v_" . $v['id']; 
                            $comp = trim($v['comprovante'] ?? '');
                            $buscaStr = mb_strtolower($v['cliente'] . ' ' . $v['chassi'] . ' ' . $v['modelo_moto'] . ' ' . $v['regiao'] . ' ' . $v['observacoes']);
                            $mesStr = substr($v['data_venda'], 0, 7);
                        ?>
                        <tr class="linha-adm-venda"
                            data-busca="<?= htmlspecialchars($buscaStr) ?>"
                            data-mes="<?= htmlspecialchars($mesStr) ?>"
                            data-vendedor="<?= htmlspecialchars(trim($v['vendedor'])) ?>"
                            data-banco="<?= htmlspecialchars(trim($v['banco'])) ?>">
                            <td>
                                <form id="<?= $fid ?>" method="POST" action="loja.php?aba=adm<?= $queryPeriodoUrl ?>" enctype="multipart/form-data">
                                    <input type="hidden" name="editar_venda_adm" value="1">
                                    <input type="hidden" name="id_venda" value="<?= $v['id'] ?>">
                                </form>
                                <input form="<?= $fid ?>" type="date" name="data_venda" value="<?= $v['data_venda'] ?>" style="min-width:120px;">
                            </td>
                            <td><input form="<?= $fid ?>" type="text" name="vendedor" value="<?= htmlspecialchars($v['vendedor']) ?>" style="min-width:95px;"></td>
                            <td>
                                <select form="<?= $fid ?>" name="modo_venda">
                                    <option value="Presencial" <?= $v['modo_venda']==='Presencial'?'selected':'' ?>>Presencial</option>
                                    <option value="On-line" <?= $v['modo_venda']==='On-line'?'selected':'' ?>>On-line</option>
                                </select>
                            </td>
                            <td><input form="<?= $fid ?>" type="text" name="chassi" value="<?= htmlspecialchars($v['chassi']) ?>" style="min-width:140px;"></td>
                            <td><input form="<?= $fid ?>" type="text" name="modelo_moto" value="<?= htmlspecialchars($v['modelo_moto']) ?>" style="min-width:110px;"></td>
                            <td><input form="<?= $fid ?>" type="text" name="cliente" value="<?= htmlspecialchars($v['cliente']) ?>" style="min-width:140px;"></td>
                            <td><input form="<?= $fid ?>" type="text" name="regiao" value="<?= htmlspecialchars($v['regiao']) ?>" style="min-width:105px;"></td>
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
                            <td><input form="<?= $fid ?>" type="text" name="moto_entrada" value="<?= htmlspecialchars($v['moto_entrada']) ?>" style="min-width:110px;"></td>
                            <td><input form="<?= $fid ?>" type="number" step="0.01" name="custo_emplacamento" value="<?= number_format((float)$v['custo_emplacamento'], 2, '.', '') ?>" style="min-width:75px;"></td>
                            <td><input form="<?= $fid ?>" type="number" step="0.01" name="custo_capacete" value="<?= number_format((float)$v['custo_capacete'], 2, '.', '') ?>" style="min-width:75px;"></td>
                            <td><input form="<?= $fid ?>" type="number" step="0.01" name="total" value="<?= number_format((float)$v['total'], 2, '.', '') ?>" style="min-width:90px; font-weight:bold;"></td>
                            <td><input form="<?= $fid ?>" type="text" name="observacoes" value="<?= htmlspecialchars($v['observacoes']) ?>" style="min-width:140px;"></td>
                            <td>
                                <div style="display:flex; align-items:center; gap:5px;">
                                    <?php if (!empty($comp) && strpos($comp, 'http') === 0): ?>
                                        <a href="<?= htmlspecialchars($comp) ?>" target="_blank" class="btn btn-azul" style="padding:3px 6px; font-size:0.75em;">Ver</a>
                                    <?php elseif (!empty($comp)): ?>
                                        <div class="card" style="border-top:4px solid #2563eb;">
                                            <a href="ver_anexo_moto.php?id=<?= $v['id'] ?>&tipo=comp" target="_blank" class="btn btn-azul" style="padding:3px 6px; font-size:0.75em;">Ver</a>
                                    <?php endif; ?>
                                    <input form="<?= $fid ?>" type="file" name="novo_comprovante" accept="image/*,.pdf" style="width:95px; font-size:0.75em;">
                                </div>
                            </td>
                            <td style="white-space:nowrap;">
                                <button form="<?= $fid ?>" type="submit" class="btn btn-verde" style="padding:4px 8px; font-size:0.78em;">Salvar</button>
                                <a href="loja.php?aba=adm<?= $queryPeriodoUrl ?>&excluir_venda=<?= $v['id'] ?>" class="btn btn-vermelho" style="padding:4px 8px; font-size:0.78em;" onclick="return confirm('Excluir esta venda?')">X</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
    <div class="cabecalho-colapsavel">
        <div>
            <h3 style="margin:0;">Entrada de Estoque — Leitura Automática de Nota ou Manual</h3>
            <small style="color:#64748b;">Cadastrar motos novas via foto/print da Nota Fiscal ou preenchimento manual</small>
        </div>
        <button type="button" class="btn-ver-secao" onclick="var el=document.getElementById('secEntradaEstoque'); if(el.style.display==='none'){el.style.display='block';this.textContent='Ocultar';this.style.background='#475569';}else{el.style.display='none';this.textContent='Exibir';this.style.background='#2563eb';}">Exibir</button>
    </div>

    <div id="secEntradaEstoque" style="display:none; margin-top:16px; border-top:1px solid #e2e8f0; padding-top:16px;">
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
</div>

<div class="card">
    <div class="cabecalho-colapsavel">
        <div>
            <h3 style="margin:0;">Gerenciar / Editar Estoque de Motos (<?= count($arrayMotosAdm) ?> motos)</h3>
            <small style="color:#64748b;">Consultar, filtrar, editar dados ou alterar status (Disponível / Vendida)</small>
        </div>
        <button type="button" class="btn-ver-secao" onclick="var el=document.getElementById('secListaEstoque'); if(el.style.display==='none'){el.style.display='block';this.textContent='Ocultar';this.style.background='#475569';}else{el.style.display='none';this.textContent='Exibir';this.style.background='#2563eb';}">
            <?= $secaoAbertaInicial === 'secListaEstoque' ? 'Ocultar' : 'Exibir' ?>
        </button>
    </div>

    <div id="secListaEstoque" style="display:<?= $secaoAbertaInicial === 'secListaEstoque' ? 'block' : 'none' ?>;">
        <div class="filtros-adm-barra" style="grid-template-columns: 2fr 1fr auto;">
            <input type="text" id="admFiltroBuscaMoto" placeholder="Filtrar por chassi, modelo, cor ou ano..." oninput="filtrarEstoqueAdm()">
            <select id="admFiltroStatusMoto" onchange="filtrarEstoqueAdm()">
                <option value="">Todos os Status</option>
                <option value="Disponível">Disponível</option>
                <option value="Vendida">Vendida</option>
            </select>
            <button type="button" class="btn" style="background:#e2e8f0; color:#1e293b; padding:7px 12px;" onclick="document.getElementById('admFiltroBuscaMoto').value=''; document.getElementById('admFiltroStatusMoto').value=''; filtrarEstoqueAdm();">Limpar</button>
        </div>

        <div class="excel-wrap" style="max-height: 450px; overflow-y: auto;">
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
                    <?php if (empty($arrayMotosAdm)): ?>
                        <tr><td colspan="8" style="text-align:center; padding:18px; color:#6b7280;">Nenhuma moto registrada no estoque.</td></tr>
                    <?php else: ?>
                        <?php foreach ($arrayMotosAdm as $m): 
                            $fid = "form_m_" . $m['id']; 
                            $buscaMoto = mb_strtolower($m['chassi'] . ' ' . $m['nome_moto'] . ' ' . $m['cor_moto'] . ' ' . $m['ano_modelo']);
                        ?>
                        <tr class="linha-adm-moto" data-busca="<?= htmlspecialchars($buscaMoto) ?>" data-status="<?= htmlspecialchars($m['status_estoque']) ?>">
                            <td>
                                <form id="<?= $fid ?>" method="POST" action="loja.php?aba=adm<?= $queryPeriodoUrl ?>">
                                    <input type="hidden" name="editar_moto" value="1">
                                    <input type="hidden" name="id_moto" value="<?= $m['id'] ?>">
                                </form>
                                <?= date('d/m/Y', strtotime($m['data_entrada'])) ?>
                            </td>
                            <td><input form="<?= $fid ?>" type="text" name="chassi" value="<?= htmlspecialchars($m['chassi']) ?>" style="min-width:140px;"></td>
                            <td><input form="<?= $fid ?>" type="text" name="ano_modelo" value="<?= htmlspecialchars($m['ano_modelo']) ?>" style="min-width:80px;"></td>
                            <td><input form="<?= $fid ?>" type="text" name="nome_moto" value="<?= htmlspecialchars($m['nome_moto']) ?>" style="min-width:115px;"></td>
                            <td><input form="<?= $fid ?>" type="text" name="cor_moto" value="<?= htmlspecialchars($m['cor_moto']) ?>" style="min-width:85px;"></td>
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
                            <td style="white-space:nowrap;">
                                <button form="<?= $fid ?>" type="submit" class="btn btn-verde" style="padding:4px 8px; font-size:0.78em;">Salvar</button>
                                <a href="loja.php?aba=adm<?= $queryPeriodoUrl ?>&excluir_moto=<?= $m['id'] ?>" class="btn btn-vermelho" style="padding:4px 8px; font-size:0.78em;" onclick="return confirm('Excluir esta moto?')">X</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
window.mapaMotos = <?= json_encode($mapaMotos) ?>;

window.filtrarVendasAdm = function() {
    const busca = document.getElementById('admFiltroBusca').value.toLowerCase().trim();
    const mes   = document.getElementById('admFiltroMes').value;
    const vend  = document.getElementById('admFiltroVendedor').value;
    const banco = document.getElementById('admFiltroBanco').value;

    document.querySelectorAll('.linha-adm-venda').forEach(tr => {
        const okBusca = !busca || (tr.getAttribute('data-busca') || '').includes(busca);
        const okMes   = !mes   || (tr.getAttribute('data-mes') || '') === mes;
        const okVend  = !vend  || (tr.getAttribute('data-vendedor') || '') === vend;
        const okBanco = !banco || (tr.getAttribute('data-banco') || '') === banco;
        tr.style.display = (okBusca && okMes && okVend && okBanco) ? '' : 'none';
    });
};

window.filtrarEstoqueAdm = function() {
    const busca  = document.getElementById('admFiltroBuscaMoto').value.toLowerCase().trim();
    const status = document.getElementById('admFiltroStatusMoto').value;

    document.querySelectorAll('.linha-adm-moto').forEach(tr => {
        const okBusca  = !busca  || (tr.getAttribute('data-busca') || '').includes(busca);
        const okStatus = !status || (tr.getAttribute('data-status') || '') === status;
        tr.style.display = (okBusca && okStatus) ? '' : 'none';
    });
};

window.preencherModeloVenda = function(chassi) {
    const c = chassi.trim().toUpperCase();
    if (window.mapaMotos[c]) {
        document.getElementById('vendaModelo').value = window.mapaMotos[c];
    }
};

window.somarTotalVenda = function() {
    const v = parseFloat(document.getElementById('vValor').value) || 0;
    const e = parseFloat(document.getElementById('vEmp').value) || 0;
    const c = parseFloat(document.getElementById('vCap').value) || 0;
    document.getElementById('vTotal').value = (v + e + c).toFixed(2);
};

window.carregarTesseract = function() {
    return new Promise((resolve, reject) => {
        if (window.Tesseract) return resolve();
        const s = document.createElement('script');
        s.src = 'https://jsdelivr.net';
        s.onload = resolve;
        s.onerror = reject;
        document.head.appendChild(s);
    });
};

window.lerNotaOCR = async function(input) {
    const file = input.files.item(0);
    if (!file) return;

    const statusEl = document.getElementById('statusOCR');
    statusEl.style.display = 'block';
    statusEl.style.color = '#2563eb';
    statusEl.textContent = 'Preparando leitor e analisando imagem da nota...';

    try {
        await window.carregarTesseract();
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
};
</script>