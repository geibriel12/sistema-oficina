<?php
$listaMotos = $conn->query("SELECT id, chassi, ano_modelo, nome_moto, cor_moto, status_estoque, data_entrada, (LENGTH(nota_img1) > 0) AS tem_n1, (LENGTH(nota_img2) > 0) AS tem_n2 FROM estoque_motos WHERE $condicaoPeriodo ORDER BY data_entrada DESC, id DESC");

$qtdDisp = $conn->query("SELECT COUNT(*) AS c FROM estoque_motos WHERE status_estoque = 'Disponível'")->fetch_assoc()['c'] ?? 0;
?>

<div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
    <div>
        <h2 style="margin:0;">🏍️ Consulta de Estoque de Motos (<?= htmlspecialchars($textoPeriodo) ?>)</h2>
        <small style="color:#64748b;">Visualização de motos cadastradas no estoque (para lançar ou editar, acesse a aba Adm)</small>
    </div>
    <div class="badge bg-concluido" style="font-size:0.95em; padding:8px 14px;">
        Motos Disponíveis no Estoque Geral: <?= (int)$qtdDisp ?> un.
    </div>
</div>

<div class="card">
    <div class="excel-wrap">
        <table class="excel-table">
            <thead>
                <tr>
                    <th>Data Entrada</th>
                    <th>Chassi</th>
                    <th>Ano Fab./Mod.</th>
                    <th>Modelo</th>
                    <th>Cor</th>
                    <th>Status</th>
                    <th>Notas de Entrada</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($listaMotos->num_rows === 0): ?>
                    <tr><td colspan="7" style="text-align:center; padding:20px; color:#6b7280;">Nenhuma moto registrada neste período.</td></tr>
                <?php endif; ?>
                <?php while ($m = $listaMotos->fetch_assoc()): ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($m['data_entrada'])) ?></td>
                    <td><strong><?= htmlspecialchars($m['chassi']) ?></strong></td>
                    <td><?= htmlspecialchars($m['ano_modelo']) ?></td>
                    <td><strong><?= htmlspecialchars($m['nome_moto']) ?></strong></td>
                    <td><?= htmlspecialchars($m['cor_moto']) ?></td>
                    <td>
                        <span class="badge <?= $m['status_estoque']==='Disponível' ? 'bg-concluido' : 'bg-fila' ?>">
                            <?= htmlspecialchars($m['status_estoque']) ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($m['tem_n1']): ?><a href="ver_anexo_moto.php?id=<?= $m['id'] ?>&tipo=nota1" target="_blank" class="btn btn-azul" style="padding:3px 8px; font-size:0.78em;">Nota 1</a><?php endif; ?>
                        <?php if ($m['tem_n2']): ?><a href="ver_anexo_moto.php?id=<?= $m['id'] ?>&tipo=nota2" target="_blank" class="btn btn-azul" style="padding:3px 8px; font-size:0.78em;">Nota 2</a><?php endif; ?>
                        <?php if (!$m['tem_n1'] && !$m['tem_n2']): ?><small style="color:#94a3b8;">—</small><?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>