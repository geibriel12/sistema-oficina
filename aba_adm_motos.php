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

$msg = "";
function limparMoedaBR($v) {
    $v = trim((string)$v);
    if ($v === '') return 0.0;
    // Se tiver vírgula (ex: 13.900,50 ou 13900,50), remove pontos de milhar e troca vírgula por ponto
    if (strpos($v, ',') !== false) {
        $v = str_replace('.', '', $v);
        $v = str_replace(',', '.', $v);
    } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $v)) {
        // Se for apenas milhar com ponto (ex: 13.900 ou 1.250.000), remove os pontos
        $v = str_replace('.', '', $v);
    }
    return (float)$v;
}
// 1. Lançar Nova Venda de Moto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lancar_venda_moto'])) {
    $dataVenda   = $_POST['data_venda'] ?: date('Y-m-d');
    $vendedor    = trim($_POST['vendedor'] ?? '');
    $modoVenda   = trim($_POST['modo_venda'] ?? 'Presencial');
    $chassi      = strtoupper(trim($_POST['chassi'] ?? ''));
    $modelo      = trim($_POST['modelo_moto'] ?? '');
    $cliente     = trim($_POST['cliente'] ?? '');
    $regiao      = trim($_POST['regiao'] ?? '');
    $valor       = limparMoedaBR(',', '.', $_POST['valor'] ?? '0');
    $valorFinanc = limparMoedaBR(',', '.', $_POST['valor_financiado'] ?? '0');
    $banco       = trim($_POST['banco'] ?? '');
    $formaPagto  = trim($_POST['forma_pagamento'] ?? '');
    $motoEntrada = trim($_POST['moto_entrada'] ?? '');
    $custoEmp    = limparMoedaBR(',', '.', $_POST['custo_emplacamento'] ?? '0');
    $custoCap    = limparMoedaBR(',', '.', $_POST['custo_capacete'] ?? '0');
    $total       = limparMoedaBR(',', '.', $_POST['total'] ?? '0');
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
        $msg = "Venda lançada com sucesso na planilha!";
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
    $valor       = (float)str_replace(',', '.', $_POST['valor'] ?? '0');
    $valorFinanc = (float)str_replace(',', '.', $_POST['valor_financiado'] ?? '0');
    $banco       = trim($_POST['banco'] ?? '');
    $formaPagto  = trim($_POST['forma_pagamento'] ?? '');
    $motoEntrada = trim($_POST['moto_entrada'] ?? '');
    $custoEmp    = (float)str_replace(',', '.', $_POST['custo_emplacamento'] ?? '0');
    $custoCap    = (float)str_replace(',', '.', $_POST['custo_capacete'] ?? '0');
    $total       = (float)str_replace(',', '.', $_POST['total'] ?? '0');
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

    if (isset($_POST['ajax_editar'])) {
        exit('OK');
    }
    $msg = "Registro #$id atualizado!";
}

// 3. Excluir Venda (Suporta AJAX instantâneo sem recarregar)
if (isset($_REQUEST['excluir_venda'])) {
    $idDel = (int)$_REQUEST['excluir_venda'];
    $conn->query("DELETE FROM vendas_motos WHERE id = $idDel");

    if (isset($_POST['ajax_excluir'])) {
        exit('OK');
    }
    $msg = "Venda removida da planilha.";
}
// Indicadores Financeiros da Loja no Período
$qResumoLoja = $conn->query("SELECT 
    COUNT(*) AS qtd,
    COALESCE(SUM(total), 0) AS faturamento,
    COALESCE(SUM(custo_emplacamento + custo_capacete), 0) AS custos_extras
    FROM vendas_motos WHERE $condicaoPeriodo")->fetch_assoc();

// Consulta leve (não baixa comprovantes Base64 pesados para abrir rápido)
$vendasEdit = $conn->query("SELECT id, data_venda, vendedor, modo_venda, chassi, modelo_moto, cliente, regiao, valor, valor_financiado, banco, forma_pagamento, moto_entrada, custo_emplacamento, custo_capacete, total, observacoes, cor_linha FROM vendas_motos WHERE $condicaoPeriodo ORDER BY data_venda DESC, id DESC");
$bancosOpcoes = ['Santander', 'Pan', 'Altis', 'Fontecred', 'C6', 'Motrix', 'Bradesco', 'BV', 'Cheque', 'À Vista / Sem Banco'];
?>

<div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
    <div>
        <h2 style="margin:0;">Administração Comercial — Loja de Motos</h2>
        <small style="color:#64748b;">Lançamento, edição da planilha e controle administrativo (<?= htmlspecialchars($textoPeriodo) ?>)</small>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <a href="importar_excel.php" class="btn btn-verde" onclick="return confirm('Executar importação das vendas históricas?')">Importar Planilha Excel</a>
        <a href="loja.php?aba=adm&bloquear_adm=1<?= $queryPeriodoUrl ?>" class="btn" style="background:#e5e7eb; color:#111;">Bloquear Adm</a>
    </div>
</div>

<?php if($msg): ?><div class="badge bg-concluido" style="padding:12px; margin-bottom:16px; display:block;"><?= $msg ?></div><?php endif; ?>

<div class="grid-3" style="margin-bottom:18px;">
    <div class="card" style="margin-bottom:0; border-top-color:#2563eb;">
        <span style="font-size:0.82em; color:#64748b; font-weight:700;">MOTOS VENDIDAS (PERÍODO)</span><br>
        <strong id="kpiQtdAdm" style="font-size:1.5em; color:#1e3a8a;"><?= (int)$qResumoLoja['qtd'] ?> unid.</strong>
    </div>
    <div class="card" style="margin-bottom:0; border-top-color:#16a34a;">
        <span style="font-size:0.82em; color:#64748b; font-weight:700;">FATURAMENTO TOTAL (PERÍODO)</span><br>
        <strong style="font-size:1.5em; color:#15803d;"><?= formatarRS($qResumoLoja['faturamento']) ?></strong>
    </div>
    <div class="card" style="margin-bottom:0; border-top-color:#dc2626;">
        <span style="font-size:0.82em; color:#64748b; font-weight:700;">EMPLACAMENTO + CAPACETES</span><br>
        <strong style="font-size:1.5em; color:#dc2626;"><?= formatarRS($qResumoLoja['custos_extras']) ?></strong>
    </div>
</div>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <h3 style="margin:0;">Lançar Nova Venda na Planilha</h3>
        <button type="button" class="btn btn-laranja" style="padding:6px 12px; font-size:0.82em;" onclick="var f=document.getElementById('formNovaVendaMoto'); f.style.display=(f.style.display==='none'?'block':'none');">Mostrar / Ocultar Formulário</button>
    </div>

    <form id="formNovaVendaMoto" method="POST" action="loja.php?aba=adm<?= $queryPeriodoUrl ?>" enctype="multipart/form-data">
        <input type="hidden" name="lancar_venda_moto" value="1">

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
                <label>Chassi</label>
                <input type="text" name="chassi" placeholder="Ex: 99HSHF175...">
            </div>
            <div>
                <label>Modelo da Moto</label>
                <input type="text" name="modelo_moto" required placeholder="Ex: SHI 175 EFI">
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
                <input type="text" name="observacoes" placeholder="Detalhes da negociação, entrega ou brinde">
            </div>
            <div>
                <label>Comprovante (Imagem ou PDF)</label>
                <input type="file" name="comprovante" accept="image/*,.pdf">
            </div>
        </div>

        <button type="submit" class="btn-shineray">Salvar Venda na Planilha</button>
    </form>
</div>
<div class="card">
    <h3 style="margin-bottom:6px;">Edição Direta da Planilha (<?= htmlspecialchars($textoPeriodo) ?>)</h3>
    <small style="color:#64748b; display:block; margin-bottom:12px;">Altere qualquer célula e clique em <strong>Salvar</strong> na linha correspondente.</small>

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

<script>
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