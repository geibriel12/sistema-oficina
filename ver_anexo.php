<?php
include 'conexao.php';

if (!isset($_SESSION['perfil'])) {
    die("Acesso negado.");
}

$id = (int)($_GET['id'] ?? 0);
$tipo = $_GET['tipo'] ?? '';

if ($tipo === 'venda_produto') {
    $stmt = $conn->prepare("SELECT comprovante AS arquivo FROM vendas_produtos WHERE id = ?");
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

$arquivo = $row['arquivo'];

if (strpos($arquivo, 'data:') === 0) {
    [$meta, $conteudo] = explode(',', $arquivo, 2);
    preg_match('/data:(.*?);base64/', $meta, $matches);
    header("Content-Type: " . ($matches[1] ?? 'application/octet-stream'));
    echo base64_decode($conteudo);
    exit;
}

header("Location: " . $arquivo);