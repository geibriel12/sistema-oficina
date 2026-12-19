<?php
include 'conexao.php';

if (!isset($_SESSION['perfil'])) {
    http_response_code(403);
    die("Acesso negado.");
}

$id   = (int)($_GET['id'] ?? 0);
$tipo = $_GET['tipo'] ?? '';

if ($id <= 0) {
    die("ID inválido.");
}

if ($tipo === 'venda_produto') {
    $stmt = $conn->prepare("SELECT comprovante AS arquivo FROM vendas_produtos WHERE id = ?");
} elseif ($tipo === 'despesa') {
    $stmt = $conn->prepare("SELECT comprovante AS arquivo FROM despesas WHERE id = ?");
} else {
    $coluna = ($tipo === 'gasto') ? 'comprovante_gasto' : 'comprovante_pagamento';
    $stmt = $conn->prepare("SELECT $coluna AS arquivo FROM ordens_servico WHERE id = ?");
}

$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row || empty($row['arquivo'])) {
    die("Comprovante não encontrado.");
}

$arquivo = trim($row['arquivo']);
$isPdf = false;
$src = '';

// 1. Caso seja Base64
if (strpos($arquivo, 'data:') === 0) {
    $src = $arquivo;
    if (stripos($arquivo, 'application/pdf') !== false) {
        $isPdf = true;
    }
}
// 2. Caso seja URL externa
elseif (preg_match('#^https?://#i', $arquivo)) {
    $src = $arquivo;
    if (stripos($arquivo, '.pdf') !== false) {
        $isPdf = true;
    }
}
// 3. Caso seja arquivo local na pasta uploads/
else {
    $caminhoRelativo = ltrim($arquivo, '/');
    $caminhoReal = realpath(__DIR__ . '/' . $caminhoRelativo);
    $pastaBase   = realpath(__DIR__);

    if (!$caminhoReal || strpos($caminhoReal, $pastaBase) !== 0 || !file_exists($caminhoReal)) {
        die("Arquivo físico não encontrado no servidor.");
    }

    $src = htmlspecialchars($caminhoRelativo, ENT_QUOTES, 'UTF-8');
    $mime = mime_content_type($caminhoReal) ?: '';
    if ($mime === 'application/pdf' || strtolower(pathinfo($caminhoReal, PATHINFO_EXTENSION)) === 'pdf') {
        $isPdf = true;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visualizar Comprovante</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: #0f172a;
            color: #fff;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            display: flex;
            flex-direction: column;
            height: 100vh;
            overflow: hidden;
        }
        .topo-bar {
            background: #1e293b;
            padding: 12px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #334155;
            flex-shrink: 0;
        }
        .btn-voltar {
            background: #dc2626;
            color: #fff;
            border: none;
            padding: 10px 18px;
            border-radius: 6px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .btn-voltar:active {
            opacity: 0.85;
        }
        .titulo {
            font-size: 14px;
            color: #cbd5e1;
        }
        .conteudo {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: auto;
            padding: 12px;
        }
        .conteudo img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            border-radius: 6px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.5);
        }
        .conteudo iframe {
            width: 100%;
            height: 100%;
            border: none;
            border-radius: 6px;
            background: #fff;
        }
    </style>
</head>
<body>

    <div class="topo-bar">
        <button type="button" class="btn-voltar" onclick="voltarTela()">
            &#8592; Voltar
        </button>
        <span class="titulo">Comprovante #<?= $id ?></span>
    </div>

    <div class="conteudo">
        <?php if ($isPdf): ?>
            <iframe src="<?= $src ?>"></iframe>
        <?php else: ?>
            <img src="<?= $src ?>" alt="Comprovante">
        <?php endif; ?>
    </div>

    <script>
        function voltarTela() {
            if (window.history.length > 1) {
                window.history.back();
            } else if (window.opener) {
                window.close();
            } else {
                window.location.href = 'index.php';
            }
        }
    </script>

</body>
</html>