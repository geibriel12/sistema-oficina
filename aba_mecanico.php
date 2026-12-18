 <?php
// Garante que as colunas suportem arquivos grandes sem truncar
$conn->query("ALTER TABLE ordens_servico MODIFY comprovante_gasto LONGTEXT");
$conn->query("ALTER TABLE ordens_servico MODIFY comprovante_pagamento LONGTEXT");

// Criação segura da coluna valor_venda_total (compatível com MySQL e MariaDB)
$chkCol = $conn->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'os_pecas_usadas' AND COLUMN_NAME = 'valor_venda_total'");
if ($chkCol && $chkCol->num_rows === 0) {
    $conn->query("ALTER TABLE os_pecas_usadas ADD COLUMN valor_venda_total DECIMAL(10,2) DEFAULT 0");
}

$msg = "";
$erro = "";

// 1. Utilizar peça do estoque da loja (gravando custo, venda e atualizando o total da OS)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adicionar_peca'])) {
    $os_id = (int)$_POST['os_id'];
    $peca_id = (int)$_POST['peca_id'];
    $qtd = (int)$_POST['qtd'];
    $vendaForm = (float)str_replace(',', '.', $_POST['valor_venda_unit'] ?? '0');
    $mes = date('Y-m');

    $stmtP = $conn->prepare("SELECT * FROM estoque_pecas WHERE id = ?");
    $stmtP->bind_param("i", $peca_id);
    $stmtP->execute();
    $p = $stmtP->get_result()->fetch_assoc();

    if ($p && $p['quantidade'] >= $qtd && $qtd > 0) {
        $custoUnit = (float)$p['valor_unitario'];
        $vendaCad = (float)$p['valor_venda'] > 0 ? (float)$p['valor_venda'] : round($custoUnit * 2.30, 2);
        $vendaUnit = $vendaForm > 0 ? $vendaForm : $vendaCad;

        $totalPeca = $custoUnit * $qtd;
        $totalVendaPeca = $vendaUnit * $qtd;

        $stmtIns = $conn->prepare("INSERT INTO os_pecas_usadas (os_id, peca_id, nome_peca, quantidade, valor_total, valor_venda_total, mes_referencia) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmtIns->bind_param("iisidds", $os_id, $peca_id, $p['nome_peca'], $qtd, $totalPeca, $totalVendaPeca, $mes);

        if ($stmtIns->execute()) {
            $stmtUpdEst = $conn->prepare("UPDATE estoque_pecas SET quantidade = quantidade - ? WHERE id = ?");
            $stmtUpdEst->bind_param("ii", $qtd, $peca_id);
            $stmtUpdEst->execute();

            // Soma o custo das peças e também o valor de venda ao total do serviço da OS
            $stmtUpdOS = $conn->prepare("UPDATE ordens_servico SET custo_pecas_estoque = COALESCE(custo_pecas_estoque, 0) + ?, valor_servico = COALESCE(valor_servico, 0) + ? WHERE id = ?");
            $stmtUpdOS->bind_param("ddi", $totalPeca, $totalVendaPeca, $os_id);
            $stmtUpdOS->execute();

            $msg = "Peça lançada e salva! Custo: " . formatarRS($totalPeca) . " | Valor de Venda somado na OS: " . formatarRS($totalVendaPeca);
        } else {
            $erro = "Erro ao salvar peça na OS: " . $stmtIns->error;
        }
    } else {
        $erro = "Quantidade indisponível no estoque da loja!";
    }
}

// 2. Salvar Ficha Técnica (Laudo, Valor Peças Fora, Mão de Obra e Comprovantes)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_laudo'])) {
    $os_id = (int)$_POST['os_id'];
    $laudo = $_POST['laudo_mecanico'] ?? '';
    $valorPecasFora = (float)str_replace(',', '.', $_POST['valor_pecas_fora'] ?? '0');
    $valorMaoObra = (float)str_replace(',', '.', $_POST['valor_mao_obra'] ?? '0');
    $status = $_POST['status'] ?? 'Na Fila';

    $stmtAtual = $conn->prepare("SELECT comprovante_gasto, comprovante_pagamento FROM ordens_servico WHERE id = ?");
    $stmtAtual->bind_param("i", $os_id);
    $stmtAtual->execute();
    $atual = $stmtAtual->get_result()->fetch_assoc();

    $pathGasto = $atual['comprovante_gasto'] ?? '';
    $pathPagto = $atual['comprovante_pagamento'] ?? '';

    if (isset($_FILES['foto_gasto']) && $_FILES['foto_gasto']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['foto_gasto']['error'] === UPLOAD_ERR_OK && !empty($_FILES['foto_gasto']['tmp_name'])) {
            $tipo = $_FILES['foto_gasto']['type'] ?: 'image/jpeg';
            $dados = base64_encode(file_get_contents($_FILES['foto_gasto']['tmp_name']));
            $pathGasto = "data:$tipo;base64,$dados";
        } else {
            $erro .= "Falha ao enviar Nota de Gasto (Código erro PHP: " . $_FILES['foto_gasto']['error'] . "). ";
        }
    }

    if (isset($_FILES['foto_pagamento']) && $_FILES['foto_pagamento']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['foto_pagamento']['error'] === UPLOAD_ERR_OK && !empty($_FILES['foto_pagamento']['tmp_name'])) {
            $tipo2 = $_FILES['foto_pagamento']['type'] ?: 'image/jpeg';
            $dados2 = base64_encode(file_get_contents($_FILES['foto_pagamento']['tmp_name']));
            $pathPagto = "data:$tipo2;base64,$dados2";
        } else {
            $erro .= "Falha ao enviar Comprovante de Pagamento (Código erro PHP: " . $_FILES['foto_pagamento']['error'] . "). ";
        }
    }

    // Busca o total de venda das peças já lançadas do estoque nesta OS para não perder na soma
    $stmtSomaEstoque = $conn->prepare("SELECT COALESCE(SUM(valor_venda_total), 0) AS total_estoque FROM os_pecas_usadas WHERE os_id = ?");
    $stmtSomaEstoque->bind_param("i", $os_id);
    $stmtSomaEstoque->execute();
    $totalPecasEstoque = (float)$stmtSomaEstoque->get_result()->fetch_assoc()['total_estoque'];

    $valorTotalServico = $valorPecasFora + $valorMaoObra + $totalPecasEstoque;
    $maoObraStr = number_format($valorMaoObra, 2, '.', '');

    $stmt = $conn->prepare("UPDATE ordens_servico SET laudo_mecanico=?, gasto_excedente=?, desc_gasto_excedente=?, valor_servico=?, comprovante_gasto=?, comprovante_pagamento=?, status=? WHERE id=?");
    $stmt->bind_param("sdsdsssi", $laudo, $valorPecasFora, $maoObraStr, $valorTotalServico, $pathGasto, $pathPagto, $status, $os_id);

    if ($stmt->execute()) {
        if (empty($erro)) {
            $msg = "Ficha da moto, valores e comprovantes salvos com sucesso no banco!";
        }
    } else {
        $erro .= "Erro ao gravar no banco: " . $stmt->error;
    }
}

$fila = $conn->query("SELECT id, data_entrada, cliente, modelo_moto, chassi, km_chegada, status FROM ordens_servico ORDER BY FIELD(status, 'Na Fila', 'Concluído'), id ASC");
$selecionada = null;

if (isset($_GET['id'])) {
    $idSel = (int)$_GET['id'];
    $stmtSel = $conn->prepare("SELECT id, cliente, telefone, modelo_moto, chassi, km_chegada, demanda_vendedor, laudo_mecanico, valor_servico, custo_pecas_estoque, gasto_excedente, desc_gasto_excedente, status, (LENGTH(comprovante_gasto) > 0) AS tem_gasto, (LENGTH(comprovante_pagamento) > 0) AS tem_pagto FROM ordens_servico WHERE id = ?");
    $stmtSel->bind_param("i", $idSel);
    $stmtSel->execute();
    $selecionada = $stmtSel->get_result()->fetch_assoc();
}

$pecasDisponiveis = $conn->query("SELECT * FROM estoque_pecas WHERE quantidade > 0 ORDER BY nome_peca ASC");
?>
<?php if($msg): ?><div class="badge bg-concluido" style="padding:12px; margin-bottom:15px; display:block;"><?= $msg ?></div><?php endif; ?>
<?php if($erro): ?><div class="alerta-erro"><?= $erro ?></div><?php endif; ?>

<div class="card">
    <h2>Fila de Atendimento (Por Ordem de Chegada)</h2>
    <p style="color:#57606f; font-size:0.9em;">Clique em um cliente abaixo para abrir o laudo, lançar peças e anexar comprovantes.</p>
    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>Ordem</th>
                    <th>Chegada</th>
                    <th>Cliente / Moto</th>
                    <th>Placa / KM</th>
                    <th>Status</th>
                    <th>Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php $pos = 1; while($f = $fila->fetch_assoc()): ?>
                <tr style="<?= ($selecionada && $selecionada['id']==$f['id']) ? 'background:#dff9fb;' : '' ?>">
                    <td><strong>#<?= $pos++ ?></strong></td>
                    <td><?= date('d/m H:i', strtotime($f['data_entrada'])) ?></td>
                    <td><strong><?= htmlspecialchars($f['cliente']) ?></strong><br><?= htmlspecialchars($f['modelo_moto']) ?></td>
                    <td>Placa: <strong><?= htmlspecialchars($f['chassi']) ?></strong><br><small>KM: <?= htmlspecialchars($f['km_chegada']) ?></small></td>
                    <td><span class="badge <?= $f['status']==='Concluído'?'bg-concluido':'bg-fila' ?>"><?= $f['status'] ?></span></td>
                    <td><a href="?aba=mecanico&id=<?= $f['id'] ?>" class="btn btn-azul">Abrir Moto</a></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($selecionada): 
    $valPecasForaSalvo = (float)$selecionada['gasto_excedente'];
    $stmtSumEst = $conn->prepare("SELECT COALESCE(SUM(valor_venda_total), 0) AS tot FROM os_pecas_usadas WHERE os_id = ?");
    $stmtSumEst->bind_param("i", $selecionada['id']);
    $stmtSumEst->execute();
    $valPecasEstoqueSalvo = (float)$stmtSumEst->get_result()->fetch_assoc()['tot'];

    $valMaoObraSalvo = is_numeric($selecionada['desc_gasto_excedente']) 
        ? (float)$selecionada['desc_gasto_excedente'] 
        : max(0, (float)$selecionada['valor_servico'] - $valPecasForaSalvo - $valPecasEstoqueSalvo);
?>
<div class="card" style="border-top: 4px solid #0984e3;">
    <h3>Ficha Técnica: <?= htmlspecialchars($selecionada['modelo_moto']) ?> (Placa: <?= htmlspecialchars($selecionada['chassi']) ?>)</h3>
    <p><strong>Cliente:</strong> <?= htmlspecialchars($selecionada['cliente']) ?> | <strong>KM Chegada:</strong> <?= htmlspecialchars($selecionada['km_chegada']) ?> | <strong>Valor Total do Serviço:</strong> <?= formatarRS($selecionada['valor_servico']) ?></p>

    <div style="background:#f8f9fa; padding:10px; border-left:4px solid #f39c12; margin-bottom:15px;">
        <strong>Demanda enviada pelo Vendedor:</strong><br><?= nl2br(htmlspecialchars($selecionada['demanda_vendedor'])) ?>
    </div>

    <div style="background:#f1f2f6; padding:15px; border-radius:6px; margin-bottom:20px;">
        <h4>Utilizar Peça do Estoque da Loja (Opcional)</h4>
        <form method="POST" action="?aba=mecanico&id=<?= $selecionada['id'] ?>" class="grid-4">
            <input type="hidden" name="adicionar_peca" value="1">
            <input type="hidden" name="os_id" value="<?= $selecionada['id'] ?>">
            <div>
                <label>Peça Disponível no Estoque</label>
                <select name="peca_id" required onchange="var opt=this.options[this.selectedIndex]; if(opt && opt.dataset.venda){ document.getElementById('inputVendaPecaOS').value = opt.dataset.venda; }">
                    <option value="">-- Selecione a peça --</option>
                    <?php while($p = $pecasDisponiveis->fetch_assoc()): 
                        $vVenda = (float)$p['valor_venda'] > 0 ? (float)$p['valor_venda'] : round((float)$p['valor_unitario'] * 2.30, 2);
                    ?>
                        <option value="<?= $p['id'] ?>" data-venda="<?= number_format($vVenda, 2, '.', '') ?>">
                            <?= htmlspecialchars($p['nome_peca']) ?> (Disp: <?= $p['quantidade'] ?> | Venda: <?= formatarRS($vVenda) ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label>Quantidade</label>
                <input type="number" name="qtd" value="1" min="1" required>
            </div>
            <div>
                <label>Valor de Venda Unit. (R$)</label>
                <input type="number" step="0.01" id="inputVendaPecaOS" name="valor_venda_unit" required placeholder="0.00">
            </div>
            <div style="display:flex; align-items:flex-end;">
                <button type="submit" class="btn-laranja" style="width:100%;">Baixar do Estoque</button>
            </div>
        </form>

        <?php
        $usadas = $conn->query("SELECT u.*, e.valor_venda AS estoque_venda, e.valor_unitario AS estoque_custo FROM os_pecas_usadas u LEFT JOIN estoque_pecas e ON e.id = u.peca_id WHERE u.os_id = " . (int)$selecionada['id']);
        if ($usadas && $usadas->num_rows > 0):
        ?>
        <small><strong>Peças retiradas do estoque da loja nesta moto:</strong></small>
        <ul style="margin:5px 0; font-size:0.9em;">
            <?php while($u = $usadas->fetch_assoc()): 
                $vVendaExibir = (float)$u['valor_venda_total'] > 0 
                    ? (float)$u['valor_venda_total'] 
                    : (((float)$u['estoque_venda'] > 0 ? (float)$u['estoque_venda'] : round((float)$u['estoque_custo'] * 2.30, 2)) * (int)$u['quantidade']);
            ?>
                <li><?= $u['quantidade'] ?>x <?= htmlspecialchars($u['nome_peca']) ?> — Custo: <strong><?= formatarRS($u['valor_total']) ?></strong> | Venda: <strong style="color:#15803d;"><?= formatarRS($vVendaExibir) ?></strong></li>
            <?php endwhile; ?>
        </ul>
        <?php endif; ?>
    </div>
    <form id="formLaudo" method="POST" action="?aba=mecanico&id=<?= $selecionada['id'] ?>" enctype="multipart/form-data">
        <input type="hidden" name="salvar_laudo" value="1">
        <input type="hidden" name="os_id" value="<?= $selecionada['id'] ?>">

        <label>Laudo da Análise e Serviços Realizados na Moto (Sairá no PDF do Cliente)</label>
        <textarea name="laudo_mecanico" rows="4" required placeholder="Descreva tudo o que foi analisado, ajustado e trocado..."><?= htmlspecialchars($selecionada['laudo_mecanico'] ?? '') ?></textarea>

        <div class="grid-3">
            <div>
                <label>Valor das Peças (Compradas Fora R$)</label>
                <input type="number" step="0.01" name="valor_pecas_fora" value="<?= number_format($valPecasForaSalvo, 2, '.', '') ?>" placeholder="0.00">
            </div>
            <div>
                <label>Valor da Mão de Obra (R$)</label>
                <input type="number" step="0.01" name="valor_mao_obra" value="<?= number_format($valMaoObraSalvo, 2, '.', '') ?>" placeholder="0.00">
            </div>
            <div>
                <label>Nota / Comprovante das Peças (Câmera ou Arquivo)</label>
                <input type="file" id="inputGasto" name="foto_gasto" accept="image/*,.pdf" onchange="otimizarImagem(this)">
                <?php if(!empty($selecionada['tem_gasto'])): ?>
                    <div style="margin-top:4px;">
                        <a href="ver_anexo.php?id=<?= $selecionada['id'] ?>&tipo=gasto" target="_blank" style="font-size:0.85em; color:#d90429; font-weight:bold;">Nota Salva (Clique para ver)</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="grid-2">
            <div>
                <label>Comprovante de Pagamento do Cliente (Câmera ou Arquivo)</label>
                <input type="file" id="inputPagto" name="foto_pagamento" accept="image/*,.pdf" onchange="otimizarImagem(this)">
                <?php if(!empty($selecionada['tem_pagto'])): ?>
                    <div style="margin-top:4px;">
                        <a href="ver_anexo.php?id=<?= $selecionada['id'] ?>&tipo=pagto" target="_blank" style="font-size:0.85em; color:#198754; font-weight:bold;">Comprovante Salvo (Clique para ver)</a>
                    </div>
                <?php endif; ?>
            </div>
            <div>
                <label>Status do Serviço</label>
                <select name="status">
                    <option value="Na Fila" <?= $selecionada['status']==='Na Fila'?'selected':'' ?>>Em Andamento / Na Fila</option>
                    <option value="Concluído" <?= $selecionada['status']==='Concluído'?'selected':'' ?>>Concluído (Finalizar Serviço)</option>
                </select>
            </div>
        </div>

        <button type="submit" id="btnSalvarLaudo" class="btn-verde">Salvar Laudo e Atualizar Balanço</button>
        <a href="laudo_pdf.php?id=<?= $selecionada['id'] ?>" target="_blank" class="btn btn-azul">Emitir Laudo PDF para Cliente</a>
    </form>
</div>

<script>
function otimizarImagem(input) {
    const file = input.files[0];
    if (!file || !file.type.startsWith('image/')) return;
    const reader = new FileReader();
    reader.onload = function(e) {
        const img = new Image();
        img.onload = function() {
            const maxLado = 1280;
            let w = img.width;
            let h = img.height;
            if (w > maxLado || h > maxLado) {
                if (w > h) {
                    h = Math.round(h * maxLado / w);
                    w = maxLado;
                } else {
                    w = Math.round(w * maxLado / h);
                    h = maxLado;
                }
            }
            const canvas = document.createElement('canvas');
            canvas.width = w;
            canvas.height = h;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(img, 0, 0, w, h);
            canvas.toBlob(function(blob) {
                if (blob) {
                    const novoArquivo = new File([blob], file.name.replace(/\.[^.]+$/, '.jpg'), { type: 'image/jpeg' });
                    const dt = new DataTransfer();
                    dt.items.add(novoArquivo);
                    input.files = dt.files;
                }
            }, 'image/jpeg', 0.78);
        };
        img.src = e.target.result;
    };
    reader.readAsDataURL(file);
}
</script>
<?php endif; ?>