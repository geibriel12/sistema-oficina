<?php
include 'conexao.php';

$id   = (int)($_GET['id'] ?? 0);
$tipo = $_GET['tipo'] ?? '';

if ($tipo === 'nota1') {
    $stmt = $conn->prepare("SELECT nota_img1 AS arquivo FROM estoque_motos WHERE id = ?");
} elseif ($tipo === 'nota2') {
    $stmt = $conn->prepare("SELECT nota_img2 AS arquivo FROM estoque_motos WHERE id = ?");
} else {
    $stmt = $conn->prepare("SELECT comprovante AS arquivo FROM vendas_motos WHERE id = ?");
}

$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row || empty($row['arquivo'])) {
    die("Arquivo não encontrado.");
}

[$meta, $conteudo] = explode(',', $row['arquivo'], 2);
preg_match('/data:(.*?);base64/', $meta, $matches);
header("Content-Type: " . ($matches[1] ?? 'application/octet-stream'));
header("Content-Disposition: inline");
echo base64_decode($conteudo);
?>