<?php
include 'conexao.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['perfil'])) {
    http_response_code(401);
    echo json_encode(['erro' => 'Sessão expirada. Faça login novamente.']);
    exit;
}

$apiKey = getenv('OPENAI_API_KEY') ?: 'SUA_CHAVE_AQUI';
if ($apiKey === 'SUA_CHAVE_AQUI' || empty($apiKey)) {
    echo json_encode(['erro' => 'Chave OPENAI_API_KEY não configurada no servidor.']);
    exit;
}

$mensagem = trim($_POST['mensagem'] ?? '');
$paginaAtual = trim($_POST['pagina'] ?? 'sistema');

if (empty($mensagem) && empty($_FILES['anexo']['tmp_name'])) {
    echo json_encode(['erro' => 'Digite uma pergunta ou anexe um print/PDF.']);
    exit;
}

// 1. Coleta contexto resumido e atualizado do banco de dados do SISTEMA G3
$mesAtual = date('Y-m');
$hoje = date('Y-m-d');

$vendasMes = $conn->query("SELECT COUNT(*) AS qtd, COALESCE(SUM(total),0) AS fat FROM vendas_motos WHERE mes_referencia = '$mesAtual'")->fetch_assoc();
$vendasHoje = $conn->query("SELECT COUNT(*) AS qtd, COALESCE(SUM(total),0) AS fat FROM vendas_motos WHERE data_venda = '$hoje'")->fetch_assoc();
$estoqueMotos = $conn->query("SELECT COUNT(*) AS qtd FROM estoque_motos WHERE status_estoque = 'Disponível'")->fetch_assoc();
$osFila = $conn->query("SELECT COUNT(*) AS qtd FROM ordens_servico WHERE status = 'Na Fila'")->fetch_assoc();
$pecasBaixas = $conn->query("SELECT COUNT(*) AS qtd FROM estoque_pecas WHERE quantidade <= 2")->fetch_assoc();

// Últimas 5 motos disponíveis para consulta rápida
$listaDisp = [];
$qM = $conn->query("SELECT nome_moto, cor_moto, chassi, ano_modelo FROM estoque_motos WHERE status_estoque = 'Disponível' ORDER BY id DESC LIMIT 8");
if ($qM) {
    while ($r = $qM->fetch_assoc()) {
        $listaDisp[] = "{$r['nome_moto']} ({$r['cor_moto']}, {$r['ano_modelo']}, Chassi: {$r['chassi']})";
    }
}

$contextoSistema = "DADOS ATUAIS DO SISTEMA G3 (Hoje: " . date('d/m/Y') . "):
- Vendas de Motos Hoje: {$vendasHoje['qtd']} un. (Total: R$ " . number_format((float)$vendasHoje['fat'], 2, ',', '.') . ")
- Vendas de Motos no Mês ($mesAtual): {$vendasMes['qtd']} un. (Faturamento: R$ " . number_format((float)$vendasMes['fat'], 2, ',', '.') . ")
- Motos Disponíveis em Estoque: {$estoqueMotos['qtd']} unidades. Exemplos recentes: " . (empty($listaDisp) ? 'Nenhuma' : implode('; ', $listaDisp)) . "
- Oficina (OS na Fila aguardando mecânico): {$osFila['qtd']} motos.
- Peças com estoque baixo (<= 2 un.): {$pecasBaixas['qtd']} itens.
- Tela onde o usuário está agora: $paginaAtual.";

// 2. Instruções de personalidade (Recepcionista + Extrator Universal + Botões Inteligentes)
$instrucoes = "Você é o GG Assistente, o recepcionista virtual e braço direito operacional do SISTEMA G3 (concessionária de motos, oficina e loja de peças).

REGRAS DE ATENDIMENTO E CLAREZA:
1. Fale como um recepcionista humano, educado, ágil e direto. Use linguagem simples, sem termos técnicos de informática.
2. Nunca escreva textos longos ou confusos. Use tópicos curtos, negrito nos valores/nomes e vá direto ao que a pessoa precisa.
3. Se o usuário enviar QUALQUER PDF ou PRINT (comprovante de Pix, nota fiscal, ficha de banco, documento de cliente, conversa, orçamento, etc.):
   - Identifique automaticamente o que é o documento.
   - Extraia TODOS os dados úteis organizados linha por linha.
   - Sempre gere ao final um bloco limpo marcado exatamente entre [COPIAR] e [/COPIAR] com os dados formatados prontos para o usuário clicar e colar na planilha ou no WhatsApp.
4. BOTÕES INTELIGENTES DE NAVEGAÇÃO: Sempre que fizer sentido direcionar o usuário para uma tela do sistema, insira no final da resposta um ou mais botões usando exatamente este formato:
   [BOTAO:Texto do Botão|url_destino]
   Use apenas estas URLs válidas do sistema:
   - Recepção / Abrir OS Oficina: index.php?aba=vendedor
   - Fila Técnica do Mecânico: index.php?aba=mecanico
   - Montagem de Lotes: index.php?aba=montagens
   - Estoque de Peças: index.php?aba=estoque
   - Adm Oficina / Financeiro: index.php?aba=adm
   - Planilha de Vendas de Motos: loja.php?aba=vendas
   - Estoque de Motos: loja.php?aba=estoque
   - Vender Peça / Produto: loja.php?aba=produtos
   - Pós-Venda / Gastos: loja.php?aba=posvenda
   - Adm Loja / Lançar Venda: loja.php?aba=adm

$contextoSistema";

// 3. Monta o conteúdo para a API da OpenAI (Texto + Imagem ou PDF)
$conteudoUsuario = [];

if (!empty($mensagem)) {
    $conteudoUsuario[] = [
        'type' => 'input_text',
        'text' => $mensagem
    ];
} else {
    $conteudoUsuario[] = [
        'type' => 'input_text',
        'text' => 'Analise este arquivo anexo, me diga o que é e extraia todos os dados principais de forma clara e pronta para eu copiar.'
    ];
}

if (!empty($_FILES['anexo']['tmp_name']) && is_uploaded_file($_FILES['anexo']['tmp_name'])) {
    $tmpPath  = $_FILES['anexo']['tmp_name'];
    $nomeArq  = $_FILES['anexo']['name'];
    $mimeType = mime_content_type($tmpPath) ?: $_FILES['anexo']['type'];
    $base64   = base64_encode(file_get_contents($tmpPath));

    if ($mimeType === 'application/pdf') {
        $conteudoUsuario[] = [
            'type' => 'input_file',
            'filename' => $nomeArq,
            'file_data' => "data:application/pdf;base64,$base64"
        ];
    } elseif (strpos($mimeType, 'image/') === 0) {
        $conteudoUsuario[] = [
            'type' => 'input_image',
            'image_url' => "data:$mimeType;base64,$base64"
        ];
    } else {
        echo json_encode(['erro' => 'Formato não suportado. Envie apenas imagens (print/foto) ou PDF.']);
        exit;
    }
}

// 3. Monta o conteúdo para a API da OpenAI (Chat Completions com Texto, Print e PDF)
$conteudoUsuario = [];

$textoPrompt = !empty($mensagem)
    ? $mensagem
    : 'Analise este arquivo anexo, me diga o que é e extraia todos os dados principais de forma clara e pronta para eu copiar.';

$conteudoUsuario[] = [
    'type' => 'text',
    'text' => $textoPrompt
];

if (!empty($_FILES['anexo']['tmp_name']) && is_uploaded_file($_FILES['anexo']['tmp_name'])) {
    $tmpPath  = $_FILES['anexo']['tmp_name'];
    $nomeArq  = $_FILES['anexo']['name'];
    $mimeType = mime_content_type($tmpPath) ?: $_FILES['anexo']['type'];
    $base64   = base64_encode(file_get_contents($tmpPath));

    if ($mimeType === 'application/pdf') {
        $conteudoUsuario[] = [
            'type' => 'file',
            'file' => [
                'filename' => $nomeArq,
                'file_data' => "data:application/pdf;base64,$base64"
            ]
        ];
    } elseif (strpos($mimeType, 'image/') === 0) {
        $conteudoUsuario[] = [
            'type' => 'image_url',
            'image_url' => [
                'url' => "data:$mimeType;base64,$base64"
            ]
        ];
    } else {
        echo json_encode(['erro' => 'Formato não suportado. Envie apenas imagens (print/foto) ou PDF.']);
        exit;
    }
}

$payload = [
    'model' => 'gpt-4o-mini',
    'messages' => [
        [
            'role' => 'system',
            'content' => $instrucoes
        ],
        [
            'role' => 'user',
            'content' => $conteudoUsuario
        ]
    ]
];

$urlOpenAI = 'https://api' . '.openai' . '.com/v1/chat/completions';

$ch = curl_init($urlOpenAI);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey
    ],
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_TIMEOUT => 45
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($curlErr) {
    echo json_encode(['erro' => 'Falha de conexão com a OpenAI: ' . $curlErr]);
    exit;
}

$data = json_decode($response, true);

if ($httpCode !== 200) {
    $msgErro = $data['error']['message'] ?? 'Erro HTTP ' . $httpCode . ' na OpenAI.';
    echo json_encode(['erro' => 'OpenAI: ' . $msgErro]);
    exit;
}

$textoResposta = $data['choices'][0]['message']['content'] ?? '';

echo json_encode([
    'resposta' => $textoResposta ?: 'Não consegui gerar uma resposta agora. Tente novamente.'
]);