<?php
require_once 'conexao.php';

$id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$tipo = $_GET['tipo'] ?? '';

$dadosArquivo = '';
$titulo = 'Visualizar Comprovante';
$voltarUrl = 'index.php';

if ($id > 0) {
    if ($tipo === 'pos_venda') {
        $res = $conn->query("SELECT comprovante, cliente_moto FROM pos_venda_gastos WHERE id = $id")->fetch_assoc();
        $dadosArquivo = $res['comprovante'] ?? '';
        $titulo = 'Comprovante Pós-Venda — ' . ($res['cliente_moto'] ?? '');
        $voltarUrl = 'index.php?aba=pos_venda';
    } elseif ($tipo === 'venda_produto') {
        $res = $conn->query("SELECT comprovante, nome_produto FROM vendas_produtos WHERE id = $id")->fetch_assoc();
        $dadosArquivo = $res['comprovante'] ?? '';
        $titulo = 'Comprovante Venda — ' . ($res['nome_produto'] ?? '');
        $voltarUrl = 'index.php?aba=adm';
    } elseif ($tipo === 'pagto') {
        $res = $conn->query("SELECT comprovante_pagamento, cliente FROM ordens_servico WHERE id = $id")->fetch_assoc();
        $dadosArquivo = $res['comprovante_pagamento'] ?? '';
        $titulo = 'Comprovante Pagamento OS #' . $id;
        $voltarUrl = 'index.php?aba=adm';
    } elseif ($tipo === 'gasto') {
        $res = $conn->query("SELECT comprovante_gasto, cliente FROM ordens_servico WHERE id = $id")->fetch_assoc();
        $dadosArquivo = $res['comprovante_gasto'] ?? '';
        $titulo = 'Nota de Gasto OS #' . $id;
        $voltarUrl = 'index.php?aba=adm';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titulo) ?></title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #111827; color: #fff; display: flex; flex-direction: column; min-height: 100vh; }
        .topo-anexo { background: #1f2937; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; gap: 10px; border-bottom: 1px solid #374151; position: sticky; top: 0; z-index: 10; }
        .btn-voltar { background: #dc2626; color: #fff; border: none; padding: 10px 18px; border-radius: 6px; font-weight: bold; cursor: pointer; text-decoration: none; font-size: 0.95em; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
        .btn-voltar:hover { background: #b91c1c; }
        .titulo-anexo { font-size: 0.95em; color: #e5e7eb; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .conteudo-anexo { flex: 1; display: flex; align-items: center; justify-content: center; padding: 16px; }
        .conteudo-anexo img { max-width: 100%; max-height: 85vh; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.5); }
        .conteudo-anexo iframe { width: 100%; height: 85vh; border: none; border-radius: 8px; background: #fff; }
        .vazio { text-align: center; color: #9ca3af; padding: 40px; }
    </style>
</head>
<body>
    <div class="topo-anexo">
        <a href="<?= $voltarUrl ?>" class="btn-voltar" onclick="return voltarTela(event)">← Voltar</a>
        <div class="titulo-anexo"><?= htmlspecialchars($titulo) ?></div>
    </div>

    <div class="conteudo-anexo">
        <?php if (empty($dadosArquivo)): ?>
            <div class="vazio">Nenhum comprovante encontrado para este registro.</div>
        <?php elseif (strpos($dadosArquivo, 'application/pdf') !== false): ?>
            <iframe src="<?= htmlspecialchars($dadosArquivo) ?>"></iframe>
        <?php else: ?>
            <img src="<?= htmlspecialchars($dadosArquivo) ?>" alt="Comprovante">
        <?php endif; ?>
    </div>

    <script>
    function voltarTela(e) {
        if (window.opener && !window.opener.closed) {
            e.preventDefault();
            window.close();
            return false;
        }
        if (window.history.length > 1) {
            e.preventDefault();
            window.history.back();
            return false;
        }
        return true;
    }
    </script>
</body>
</html>