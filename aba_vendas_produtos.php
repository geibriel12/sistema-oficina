<?php
$msg = "";
$erro = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registrar_venda_produto'])) {
    $dataVenda = $_POST['data_venda'] ?: date('Y-m-d');
    $pecaId    = (int)$_POST['peca_id'];
    $canal     = trim($_POST['canal_venda']);
    $qtd       = (int)$_POST['quantidade'];
    $vendaUnit = (float)str_replace(',', '.', $_POST['valor_venda_unit']);
    $obs       = trim($_POST['observacao'] ?? '');
    $mes       = date('Y-m', strtotime($dataVenda));

    $stmtP = $conn->prepare("SELECT * FROM estoque_pecas WHERE id = ?");
    $stmtP->bind_param("i", $pecaId);
    $stmtP->execute();
    $produto = $stmtP->get_result()->fetch_assoc();

    if (!$produto) {
        $erro = "Produto não encontrado no estoque.";
    } elseif ($qtd <= 0 || $produto['quantidade'] < $qtd) {
        $erro = "Quantidade indisponível! Estoque atual: " . $produto['quantidade'] . " un.";
    } else {
        $custoUnit  = (float)$produto['valor_unitario'];
        if ($vendaUnit <= 0) {
            $vendaUnit = (float)$produto['valor_venda'] > 0 ? (float)$produto['valor_venda'] : round($custoUnit * 2.30, 2);
        }
        $custoTotal = $custoUnit * $qtd;
        $valorTotal = $vendaUnit * $qtd;
        $lucro      = $valorTotal - $custoTotal;

        $comprovanteBase64 = "";
        if (!empty($_FILES['comprovante']['tmp_name'])) {
            $tipo = $_FILES['comprovante']['type'] ?: 'image/jpeg';
            $dados = base64_encode(file_get_contents($_FILES['comprovante']['tmp_name']));
            $comprovanteBase64 = "data:$tipo;base64,$dados";
        }

        $stmtUpd = $conn->prepare("UPDATE estoque_pecas SET quantidade = quantidade - ? WHERE id = ?");
        $stmtUpd->bind_param("ii", $qtd, $pecaId);
        $stmtUpd->execute();

        $stmtIns = $conn->prepare("INSERT INTO vendas_produtos 
            (data_venda, peca_id, codigo_produto, nome_produto, canal_venda, quantidade, valor_custo_unit, valor_venda_unit, custo_total, valor_total, lucro, comprovante, observacao, mes_referencia) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmtIns->bind_param(
            "sisssidddddsss",
            $dataVenda,
            $pecaId,
            $produto['codigo'],
            $produto['nome_peca'],
            $canal,
            $qtd,
            $custoUnit,
            $vendaUnit,
            $custoTotal,
            $valorTotal,
            $lucro,
            $comprovanteBase64,
            $obs,
            $mes
        );
        $stmtIns->execute();

        $msg = "Venda registrada! Estoque atualizado (-{$qtd} un.) e lucro de " . formatarRS($lucro) . " contabilizado.";
    }
}

$produtosDisponiveis = $conn->query("SELECT * FROM estoque_pecas WHERE quantidade > 0 ORDER BY nome_peca ASC");
$historicoVendas = $conn->query("SELECT * FROM vendas_produtos ORDER BY data_venda DESC, id DESC");
?>

<div class="card">
    <h2>🛒 Vender Produto (Baixa Direta no Estoque)</h2>
    <p style="color:#6b7280; font-size:0.9em; margin-top:-6px;">Ao selecionar o item, o preço de venda cadastrado é preenchido automaticamente e o lucro é calculado sobre o valor vendido.</p>

    <?php if($msg): ?><div class="badge bg-concluido" style="padding:12px; margin-bottom:15px; display:block;"><?= $msg ?></div><?php endif; ?>
    <?php if($erro): ?><div class="alerta-erro"><?= $erro ?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="registrar_venda_produto" value="1">

        <div class="grid-3">
            <div>
                <label>Data da Venda</label>
                <input type="date" name="data_venda" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div>
                <label>Canal de Venda</label>
                <select name="canal_venda" required>
                    <option value="Loja">🏪 Loja Física</option>
                    <option value="Mercado Livre">📦 Mercado Livre</option>
                </select>
            </div>
            <div>
                <label>Produto Disponível em Estoque</label>
                <select name="peca_id" id="selectProdutoVenda" required onchange="var opt=this.options[this.selectedIndex]; if(opt && opt.dataset.venda){ document.getElementById('inputValorVendaUnit').value = opt.dataset.venda; }">
                    <option value="">-- Selecione o produto --</option>
                    <?php while($p = $produtosDisponiveis->fetch_assoc()): 
                        $vVenda = (float)$p['valor_venda'] > 0 ? (float)$p['valor_venda'] : round((float)$p['valor_unitario'] * 2.30, 2);
                    ?>
                        <option value="<?= $p['id'] ?>" data-venda="<?= number_format($vVenda, 2, '.', '') ?>">
                            <?= $p['codigo'] ? '[' . htmlspecialchars($p['codigo']) . '] ' : '' ?>
                            <?= htmlspecialchars($p['nome_peca']) ?> — Disp: <?= $p['quantidade'] ?> un. | Venda: <?= formatarRS($vVenda) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>

        <div class="grid-3">
            <div>
                <label>Quantidade Vendida</label>
                <input type="number" name="quantidade" min="1" value="1" required>
            </div>
            <div>
                <label>Valor de Venda Unitário (R$)</label>
                <input type="number" step="0.01" id="inputValorVendaUnit" name="valor_venda_unit" required placeholder="0.00">
            </div>
            <div>
                <label>Anexar Comprovante (Imagem/PDF)</label>
                <input type="file" name="comprovante" accept="image/*,.pdf">
            </div>
        </div>

        <div>
            <label>Observação / Pedido ML / Cliente (Opcional)</label>
            <input type="text" name="observacao" placeholder="Ex: Pedido #20004589 ML ou Nome do comprador">
        </div>

        <button type="submit" class="btn-verde">💾 Lançar Venda e Baixar Estoque</button>
    </form>
</div>

<div class="card">
    <h3>📋 Histórico de Vendas de Produtos</h3>
    <table>
        <thead>
            <tr>
                <th>Data</th>
                <th>Canal</th>
                <th>Produto</th>
                <th>Qtd.</th>
                <th>Total Venda</th>
                <th>Custo Pago</th>
                <th>Lucro</th>
                <th>Comprovante</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($historicoVendas->num_rows === 0): ?>
                <tr><td colspan="8" style="text-align:center; color:#6b7280;">Nenhuma venda de produto lançada ainda.</td></tr>
            <?php endif; ?>
            <?php while($v = $historicoVendas->fetch_assoc()): ?>
            <tr>
                <td><?= date('d/m/Y', strtotime($v['data_venda'])) ?></td>
                <td>
                    <span class="badge" style="background:<?= $v['canal_venda']==='Mercado Livre' ? '#eab308; color:#111' : '#0984e3' ?>;">
                        <?= htmlspecialchars($v['canal_venda']) ?>
                    </span>
                </td>
                <td>
                    <strong><?= htmlspecialchars($v['nome_produto']) ?></strong>
                    <?php if(!empty($v['observacao'])): ?><br><small style="color:#6b7280;"><?= htmlspecialchars($v['observacao']) ?></small><?php endif; ?>
                </td>
                <td><?= $v['quantidade'] ?> un.</td>
                <td><strong><?= formatarRS($v['valor_total']) ?></strong></td>
                <td style="color:#d90429;"><?= formatarRS($v['custo_total']) ?></td>
                <td style="color:#198754;"><strong><?= formatarRS($v['lucro']) ?></strong></td>
                <td>
                    <?php if(!empty($v['comprovante'])): ?>
                        <a href="ver_anexo.php?id=<?= $v['id'] ?>&tipo=venda_produto" target="_blank" class="btn btn-azul" style="padding:4px 8px; font-size:0.8em;">Ver Anexo</a>
                    <?php else: ?>
                        <small style="color:#9ca3af;">—</small>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>