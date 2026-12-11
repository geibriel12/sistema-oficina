<?php
$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adicionar_peca'])) {
    $os_id = (int)$_POST['os_id'];
    $peca_id = (int)$_POST['peca_id'];
    $qtd = (int)$_POST['qtd'];
    $mes = date('Y-m');

    $p = $conn->query("SELECT * FROM estoque_pecas WHERE id = $peca_id")->fetch_assoc();
    if ($p && $p['quantidade'] >= $qtd && $qtd > 0) {
        $totalPeca = $p['valor_unitario'] * $qtd;
        $conn->query("UPDATE estoque_pecas SET quantidade = quantidade - $qtd WHERE id = $peca_id");
        
        $stmt = $conn->prepare("INSERT INTO os_pecas_usadas (os_id, peca_id, nome_peca, quantidade, valor_total, mes_referencia) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iisids", $os_id, $peca_id, $p['nome_peca'], $qtd, $totalPeca, $mes);
        $stmt->execute();

        $conn->query("UPDATE ordens_servico SET custo_pecas_estoque = custo_pecas_estoque + $totalPeca WHERE id = $os_id");
        $msg = "Peça lançada! O valor de " . formatarRS($totalPeca) . " já foi somado no Gasto Mensal.";
    } else {
        $msg = "Erro: Quantidade indisponível no estoque da Casa de Peças!";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_laudo'])) {
    $os_id = (int)$_POST['os_id'];
    $laudo = $_POST['laudo_mecanico'];
    $gastoExt = (float)$_POST['gasto_excedente'];
    $descExt = $_POST['desc_gasto_excedente'];
    $status = $_POST['status'];

    $atual = $conn->query("SELECT comprovante_gasto, comprovante_pagamento FROM ordens_servico WHERE id = $os_id")->fetch_assoc();
    $pathGasto = $atual['comprovante_gasto'];
    $pathPagto = $atual['comprovante_pagamento'];

    if (!empty($_FILES['foto_gasto']['tmp_name'])) {
        $tipo = $_FILES['foto_gasto']['type'] ?: 'image/jpeg';
        $dados = base64_encode(file_get_contents($_FILES['foto_gasto']['tmp_name']));
        $pathGasto = "data:$tipo;base64,$dados";
    }

    if (!empty($_FILES['foto_pagamento']['tmp_name'])) {
        $tipo2 = $_FILES['foto_pagamento']['type'] ?: 'image/jpeg';
        $dados2 = base64_encode(file_get_contents($_FILES['foto_pagamento']['tmp_name']));
        $pathPagto = "data:$tipo2;base64,$dados2";
    }

    $stmt = $conn->prepare("UPDATE ordens_servico SET laudo_mecanico=?, gasto_excedente=?, desc_gasto_excedente=?, comprovante_gasto=?, comprovante_pagamento=?, status=? WHERE id=?");
    $stmt->bind_param("sdssssi", $laudo, $gastoExt, $descExt, $pathGasto, $pathPagto, $status, $os_id);
    $stmt->execute();
    $msg = "Ficha da moto e comprovantes salvos com sucesso no banco!";
}

$fila = $conn->query("SELECT * FROM ordens_servico ORDER BY FIELD(status, 'Na Fila', 'Concluído'), id ASC");
$selecionada = isset($_GET['id']) ? $conn->query("SELECT * FROM ordens_servico WHERE id = " . (int)$_GET['id'])->fetch_assoc() : null;
$pecasDisponiveis = $conn->query("SELECT * FROM estoque_pecas WHERE quantidade > 0 ORDER BY nome_peca ASC");
?>

<?php if($msg): ?><div class="badge bg-concluido" style="padding:12px; margin-bottom:15px; display:block;"><?= $msg ?></div><?php endif; ?>

<div class="card">
    <h2>🔧 Fila de Atendimento (Por Ordem de Chegada)</h2>
    <p style="color:#57606f; font-size:0.9em;">Clique em um cliente abaixo para abrir o laudo, lançar peças e anexar comprovantes.</p>
    <table>
        <thead>
            <tr>
                <th>Ordem</th>
                <th>Chegada</th>
                <th>Cliente / Moto</th>
                <th>Chassi / KM</th>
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
                <td><?= htmlspecialchars($f['chassi']) ?><br><small>KM: <?= htmlspecialchars($f['km_chegada']) ?></small></td>
                <td><span class="badge <?= $f['status']==='Concluído'?'bg-concluido':'bg-fila' ?>"><?= $f['status'] ?></span></td>
                <td><a href="?aba=mecanico&id=<?= $f['id'] ?>" class="btn btn-azul">🔍 Abrir Moto</a></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php if ($selecionada): ?>
<div class="card" style="border-top: 4px solid #0984e3;">
    <h3>🏍️ Ficha Técnica: <?= htmlspecialchars($selecionada['modelo_moto']) ?> (Chassi: <?= htmlspecialchars($selecionada['chassi']) ?>)</h3>
    <p><strong>Cliente:</strong> <?= htmlspecialchars($selecionada['cliente']) ?> | <strong>KM Chegada:</strong> <?= htmlspecialchars($selecionada['km_chegada']) ?> | <strong>Valor Cobrado:</strong> <?= formatarRS($selecionada['valor_servico']) ?></p>
    <div style="background:#f8f9fa; padding:10px; border-left:4px solid #f39c12; margin-bottom:15px;">
        <strong>Demanda enviada pelo Vendedor:</strong><br><?= nl2br(htmlspecialchars($selecionada['demanda_vendedor'])) ?>
    </div>

    <div style="background:#f1f2f6; padding:15px; border-radius:6px; margin-bottom:20px;">
        <h4>🏪 Utilizar Peça do Estoque (Casa de Peças)</h4>
        <form method="POST" class="grid-3">
            <input type="hidden" name="adicionar_peca" value="1">
            <input type="hidden" name="os_id" value="<?= $selecionada['id'] ?>">
            <div>
                <label>Peça Disponível</label>
                <select name="peca_id" required>
                    <option value="">-- Selecione a peça --</option>
                    <?php while($p = $pecasDisponiveis->fetch_assoc()): ?>
                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nome_peca']) ?> (Disp: <?= $p['quantidade'] ?> | <?= formatarRS($p['valor_unitario']) ?>)</option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label>Quantidade</label>
                <input type="number" name="qtd" value="1" min="1" required>
            </div>
            <div style="display:flex; align-items:flex-end;">
                <button type="submit" class="btn-laranja" style="width:100%;">➕ Lançar Peça no Custo</button>
            </div>
        </form>

        <?php
        $usadas = $conn->query("SELECT * FROM os_pecas_usadas WHERE os_id = " . $selecionada['id']);
        if ($usadas->num_rows > 0):
        ?>
        <small><strong>Peças já lançadas nesta moto (Total: <?= formatarRS($selecionada['custo_pecas_estoque']) ?>):</strong></small>
        <ul style="margin:5px 0; font-size:0.9em;">
            <?php while($u = $usadas->fetch_assoc()): ?>
                <li><?= $u['quantidade'] ?>x <?= htmlspecialchars($u['nome_peca']) ?> — <strong><?= formatarRS($u['valor_total']) ?></strong></li>
            <?php endwhile; ?>
        </ul>
        <?php endif; ?>
    </div>

    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="salvar_laudo" value="1">
        <input type="hidden" name="os_id" value="<?= $selecionada['id'] ?>">

        <label>Laudo da Análise e Serviços Realizados na Moto (Sairá no PDF do Cliente)</label>
        <textarea name="laudo_mecanico" rows="4" required placeholder="Descreva tudo o que foi analisado, ajustado e trocado..."><?= htmlspecialchars($selecionada['laudo_mecanico']) ?></textarea>

        <div class="grid-3">
            <div>
                <label>Gasto Excedente / Peça Fora do Estoque (R$)</label>
                <input type="number" step="0.01" name="gasto_excedente" value="<?= $selecionada['gasto_excedente'] ?>">
            </div>
            <div>
                <label>Descrição do Gasto Extra</label>
                <input type="text" name="desc_gasto_excedente" value="<?= htmlspecialchars($selecionada['desc_gasto_excedente']) ?>" placeholder="Ex: Retífica / Parafuso especial">
            </div>
            <div>
                <label>Anexar Comprovante do Gasto (Imagem/PDF)</label>
                <input type="file" name="foto_gasto" accept="image/*,.pdf">
                <?php if(!empty($selecionada['comprovante_gasto'])): ?>
                    <a href="ver_anexo.php?id=<?= $selecionada['id'] ?>&tipo=gasto" target="_blank" style="font-size:0.82em; color:#d90429; font-weight:bold;">📎 Ver Nota de Gasto Salva</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="grid-2">
            <div>
                <label>💳 Anexar Comprovante de Pagamento do Cliente (Imagem/PDF)</label>
                <input type="file" name="foto_pagamento" accept="image/*,.pdf">
                <?php if(!empty($selecionada['comprovante_pagamento'])): ?>
                    <a href="ver_anexo.php?id=<?= $selecionada['id'] ?>&tipo=pagto" target="_blank" style="font-size:0.82em; color:#198754; font-weight:bold;">📎 Ver Comprovante de Pagamento Salvo</a>
                <?php endif; ?>
            </div>
            <div>
                <label>Status do Serviço</label>
                <select name="status">
                    <option value="Na Fila" <?= $selecionada['status']==='Na Fila'?'selected':'' ?>>⏳ Em Andamento / Na Fila</option>
                    <option value="Concluído" <?= $selecionada['status']==='Concluído'?'selected':'' ?>>✅ Concluído (Finalizar Serviço)</option>
                </select>
            </div>
        </div>

        <button type="submit" class="btn-verde">💾 Salvar Laudo e Atualizar Balanço</button>
        <a href="laudo_pdf.php?id=<?= $selecionada['id'] ?>" target="_blank" class="btn btn-azul">📄 Emitir Laudo PDF para Cliente</a>
    </form>
</div>
<?php endif; ?>