<?php
$busca = trim($_GET['busca'] ?? '');
$filtroDisp = $_GET['disp'] ?? 'todos';

$where = [];
if ($busca !== '') {
    $b = $conn->real_escape_string($busca);
    $where[] = "(codigo LIKE '%$b%' OR nome_peca LIKE '%$b%')";
}
if ($filtroDisp === 'disponivel') {
    $where[] = "quantidade > 0";
} elseif ($filtroDisp === 'zerado') {
    $where[] = "quantidade <= 0";
}

$sqlWhere = count($where) ? "WHERE " . implode(" AND ", $where) : "";
$pecas = $conn->query("SELECT * FROM estoque_pecas $sqlWhere ORDER BY nome_peca ASC");
?>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:15px;">
        <div>
            <h2 style="margin:0;">📦 Estoque de Peças (Consulta)</h2>
            <small style="color:#6b7280;">Visualização em tempo real. O cadastro e ajuste de peças são feitos exclusivamente no Painel Adm.</small>
        </div>
    </div>

    <form method="GET" class="grid-3" style="background:#f8fafc; padding:14px; border-radius:6px; margin-bottom:15px;">
        <input type="hidden" name="aba" value="estoque">
        <div>
            <label>Buscar por Código ou Nome</label>
            <input type="text" name="busca" value="<?= htmlspecialchars($busca) ?>" placeholder="Ex: Kit Relação ou SH-102" style="margin-bottom:0;">
        </div>
        <div>
            <label>Disponibilidade</label>
            <select name="disp" style="margin-bottom:0;">
                <option value="todos" <?= $filtroDisp==='todos'?'selected':'' ?>>Todas as peças</option>
                <option value="disponivel" <?= $filtroDisp==='disponivel'?'selected':'' ?>>Em estoque (Qtd > 0)</option>
                <option value="zerado" <?= $filtroDisp==='zerado'?'selected':'' ?>>Estoque zerado</option>
            </select>
        </div>
        <div style="display:flex; align-items:flex-end; gap:8px;">
            <button type="submit" class="btn-shineray" style="width:100%;">Filtrar</button>
            <a href="?aba=estoque" class="btn" style="background:#e5e7eb; color:#111;">Limpar</a>
        </div>
    </form>

    <table>
        <thead>
            <tr>
                <th>Código</th>
                <th>Peça</th>
                <th>Qtd. Disponível</th>
                <th>Custo Unitário</th>
                <th>Valor de Venda</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($pecas->num_rows === 0): ?>
                <tr><td colspan="5" style="text-align:center; color:#6b7280;">Nenhuma peça encontrada com esse filtro.</td></tr>
            <?php endif; ?>
            <?php while($p = $pecas->fetch_assoc()): 
                $vVenda = (float)$p['valor_venda'] > 0 ? (float)$p['valor_venda'] : ((float)$p['valor_unitario'] * 2.30);
            ?>
            <tr>
                <td><strong><?= htmlspecialchars($p['codigo'] ?: '-') ?></strong></td>
                <td><?= htmlspecialchars($p['nome_peca']) ?></td>
                <td>
                    <span class="badge <?= $p['quantidade'] > 0 ? 'bg-concluido' : 'bg-fila' ?>">
                        <?= $p['quantidade'] ?> un.
                    </span>
                </td>
                <td><?= formatarRS($p['valor_unitario']) ?></td>
                <td style="color:#059669;"><strong><?= formatarRS($vVenda) ?></strong></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>