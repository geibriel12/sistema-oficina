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

if ($tipo === 'nota1') {
    $stmt = $conn->prepare("SELECT nota_img1 AS arquivo FROM estoque_motos WHERE id = ?");
    $titulo = "Nota Fiscal 1 - Moto #$id";
} elseif ($tipo === 'nota2') {
    $stmt = $conn->prepare("SELECT nota_img2 AS arquivo FROM estoque_motos WHERE id = ?");
    $titulo = "Nota Fiscal 2 - Moto #$id";
} else {
    $stmt = $conn->prepare("SELECT comprovante AS arquivo FROM vendas_motos WHERE id = ?");
    $titulo = "Comprovante de Venda - Moto #$id";
}

$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row || empty($row['arquivo'])) {
    die("Arquivo não encontrado.");
}

$arquivo = trim($row['arquivo']);
$isPdf = (stripos($arquivo, 'application/pdf') !== false);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titulo ?></title>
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
        }
        .btn-voltar:active { opacity: 0.85; }
        .titulo { font-size: 14px; color: #cbd5e1; }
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
        <span class="titulo"><?= $titulo ?></span>
    </div>

    <div class="conteudo">
        <?php if ($isPdf): ?>
            <iframe src="<?= $arquivo ?>"></iframe>
        <?php else: ?>
            <img src="<?= $arquivo ?>" alt="<?= $titulo ?>">
        <?php endif; ?>
    </div>

    <script>
        function voltarTela() {
            if (window.history.length > 1) {
                window.history.back();
            } else if (window.opener) {
                window.close();
            } else {
                window.location.href = 'loja.php';
            }
        }
    </script>

</body>
</html>