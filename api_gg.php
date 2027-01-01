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

// Descobre as colunas reais da tabela estoque_motos e insere com segurança
function inserirDinamico($conn, $tabela, $dados) {
    $colunasTabela = [];
    $res = $conn->query("SHOW COLUMNS FROM `$tabela`");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $colunasTabela[] = $row['Field'];
        }
    }
    $campos = [];
    $valores = [];
    $tipos = '';
    foreach ($dados as $col => $val) {
        if (in_array($col, $colunasTabela, true) && $val !== null && $val !== '') {
            $campos[] = "`$col`";
            $valores[] = $val;
            $tipos .= is_float($val) || is_int($val) ? 'd' : 's';
        }
    }
    if (empty($campos)) return false;

    $placeholders = implode(', ', array_fill(0, count($campos), '?'));
    $sql = "INSERT INTO `$tabela` (" . implode(', ', $campos) . ") VALUES ($placeholders)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) return false;
    $stmt->bind_param($tipos, ...$valores);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

 // Ferramenta Única: Lançar Lote de Motos no Estoque (já descontando chassis vendidos)
function executarLancarEstoque($conn, $args) {
    $motos = $args['motos'] ?? [];
    $inseridas = 0;
    $duplicadas = 0;
    $jaVendidas = 0;
    $detalhes = [];
    $listaVendidas = [];

    foreach ($motos as $m) {
        $chassi = strtoupper(trim($m['chassi'] ?? ''));
        if (empty($chassi)) continue;

        // 1. Verifica se o chassi já foi vendido na planilha vendas_motos
        $chkVenda = $conn->prepare("SELECT id, cliente FROM vendas_motos WHERE UPPER(TRIM(chassi)) = ? LIMIT 1");
        if ($chkVenda) {
            $chkVenda->bind_param('s', $chassi);
            $chkVenda->execute();
            $resVenda = $chkVenda->get_result()->fetch_assoc();
            $chkVenda->close();

            if ($resVenda) {
                $jaVendidas++;
                $listaVendidas[] = "$chassi (vendida para {$resVenda['cliente']})";
                // Se já estava no estoque, garante que fique como Vendida
                $up = $conn->prepare("UPDATE estoque_motos SET status_estoque = 'Vendida' WHERE UPPER(TRIM(chassi)) = ?");
                if ($up) {
                    $up->bind_param('s', $chassi);
                    $up->execute();
                    $up->close();
                }
                continue;
            }
        }

        // 2. Evita duplicar chassi já cadastrado no estoque
        $chk = $conn->prepare("SELECT id FROM estoque_motos WHERE UPPER(TRIM(chassi)) = ? LIMIT 1");
        if ($chk) {
            $chk->bind_param('s', $chassi);
            $chk->execute();
            if ($chk->get_result()->num_rows > 0) {
                $duplicadas++;
                $chk->close();
                continue;
            }
            $chk->close();
        }

        // 3. Cadastra no estoque como Disponível
        $dadosMoto = [
            'nome_moto'      => trim($m['modelo'] ?? 'Moto Shineray'),
            'cor_moto'       => strtoupper(trim($m['cor'] ?? '')),
            'chassi'         => $chassi,
            'ano_modelo'     => trim($m['ano_modelo'] ?? date('Y')),
            'status_estoque' => 'Disponível',
            'data_entrada'   => date('Y-m-d')
        ];

        if (inserirDinamico($conn, 'estoque_motos', $dadosMoto)) {
            $inseridas++;
            $detalhes[] = "{$dadosMoto['nome_moto']} ({$dadosMoto['cor_moto']}) - $chassi";
        }
    }

    return [
        'inseridas_disponiveis' => $inseridas,
        'descontadas_ja_vendidas' => $jaVendidas,
        'duplicadas_ignoradas' => $duplicadas,
        'motos_salvas' => $detalhes,
        'motos_ja_vendidas' => $listaVendidas
    ];
}
// Coleta indicadores atuais do sistema
$mesAtual = date('Y-m');
$hoje = date('Y-m-d');
$vendasMes = $conn->query("SELECT COUNT(*) AS qtd, COALESCE(SUM(total),0) AS fat FROM vendas_motos WHERE mes_referencia = '$mesAtual'")->fetch_assoc();
$vendasHoje = $conn->query("SELECT COUNT(*) AS qtd, COALESCE(SUM(total),0) AS fat FROM vendas_motos WHERE data_venda = '$hoje'")->fetch_assoc();
$estoqueMotos = $conn->query("SELECT COUNT(*) AS qtd FROM estoque_motos WHERE status_estoque = 'Disponível'")->fetch_assoc();
$osFila = $conn->query("SELECT COUNT(*) AS qtd FROM ordens_servico WHERE status = 'Na Fila'")->fetch_assoc();

$instrucoes = "Você é o GG Assistente, o recepcionista virtual e operador de estoque do SISTEMA G3 (concessionária Shineray, oficina e loja de peças).
Hoje é " . date('d/m/Y') . ".
Resumo atual: Vendas hoje: {$vendasHoje['qtd']} (R$ " . number_format((float)$vendasHoje['fat'], 2, ',', '.') . ") | Vendas no mês: {$vendasMes['qtd']} | Motos disponíveis no estoque: {$estoqueMotos['qtd']} | OS na fila: {$osFila['qtd']}.

SUAS REGRAS DE ATENDIMENTO:
1. LANÇAR MOTOS NO ESTOQUE POR PRINT/PDF: Sempre que o usuário enviar uma foto, print ou PDF de relação/nota de motos que chegaram (ou pedir para cadastrar motos), extraia TODAS as linhas e chame imediatamente `lancar_estoque_motos`.
   - Guia para planilhas de fábrica Shineray: a coluna rosa com 17 caracteres começando com '99H...' é o CHASSI; a coluna logo ao lado é a COR; os dois anos (ex: 2027 e 2026) formam o ano_modelo '2026/2027'. Identifique o modelo pelo prefixo do chassi + cilindrada (ex: 99HFHS050 = Phoenix 50, 99HNJ1125 = New Jet 125, 99HNG1175 / 99HSHF175 = SHI 175, 99HRJ1125 = Rio 125, 99HCS2170 = Storm 200 / Free 150, 99HULF150 = Urban 150).
   - Após cadastrar, informe quantas motos foram adicionadas (e se houve alguma duplicada ignorada), mostre a lista resumida e inclua [BOTAO:Ver Estoque de Motos|loja.php?aba=estoque].
2. OUTROS PDFs, PRINTS OU TEXTOS: Se o usuário enviar comprovante de Pix, dados de cliente, ficha de banco ou qualquer outro documento, NÃO salve no banco — apenas leia, organize os dados linha por linha e coloque um bloco limpo entre [COPIAR] e [/COPIAR] para ele copiar.
3. Fale de forma simples, educada, curta e direta como um recepcionista.";

$tools = [
    [
        'type' => 'function',
        'function' => [
            'name' => 'lancar_estoque_motos',
            'description' => 'Cadastra uma ou várias motos novas no estoque (estoque_motos) a partir de um print, PDF ou lista enviada.',
            'parameters' => [
                'type' => 'object',
                'properties' => [
                    'motos' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'modelo'     => ['type' => 'string', 'description' => 'Nome/modelo da moto'],
                                'cor'        => ['type' => 'string', 'description' => 'Cor da moto'],
                                'chassi'     => ['type' => 'string', 'description' => 'Chassi de 17 caracteres'],
                                'ano_modelo' => ['type' => 'string', 'description' => 'Ano fabricação/modelo (ex: 2026/2027)']
                            ],
                            'required' => ['modelo', 'cor', 'chassi']
                        ]
                    ]
                ],
                'required' => ['motos']
            ]
        ]
    ]
];

$conteudoUsuario = [];
$textoPrompt = !empty($mensagem)
    ? $mensagem
    : 'Analise este arquivo anexo. Se for uma relação/nota de motos, lance todas no estoque automaticamente. Caso contrário, extraia os dados organizados para eu copiar.';

$conteudoUsuario[] = ['type' => 'text', 'text' => $textoPrompt];

if (!empty($_FILES['anexo']['tmp_name']) && is_uploaded_file($_FILES['anexo']['tmp_name'])) {
    $tmpPath  = $_FILES['anexo']['tmp_name'];
    $nomeArq  = $_FILES['anexo']['name'];
    $mimeType = mime_content_type($tmpPath) ?: $_FILES['anexo']['type'];
    $base64   = base64_encode(file_get_contents($tmpPath));

    if ($mimeType === 'application/pdf') {
        $conteudoUsuario[] = [
            'type' => 'file',
            'file' => ['filename' => $nomeArq, 'file_data' => "data:application/pdf;base64,$base64"]
        ];
    } elseif (strpos($mimeType, 'image/') === 0) {
        $conteudoUsuario[] = [
            'type' => 'image_url',
            'image_url' => ['url' => "data:$mimeType;base64,$base64"]
        ];
    } else {
        echo json_encode(['erro' => 'Formato não suportado. Envie apenas imagens (print/foto) ou PDF.']);
        exit;
    }
}

$messages = [
    ['role' => 'system', 'content' => $instrucoes],
    ['role' => 'user', 'content' => $conteudoUsuario]
];

$urlOpenAI = 'https://api' . '.openai' . '.com/v1/chat/completions';

function chamarOpenAI($url, $apiKey, $messages, $tools) {
    $payload = [
        'model' => 'gpt-4o-mini',
        'messages' => $messages,
        'tools' => $tools,
        'tool_choice' => 'auto'
    ];
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 55
    ]);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    return [$code, $res, $err];
}

list($httpCode, $response, $curlErr) = chamarOpenAI($urlOpenAI, $apiKey, $messages, $tools);

if ($curlErr) {
    echo json_encode(['erro' => 'Falha de conexão: ' . $curlErr]);
    exit;
}

$data = json_decode($response, true);
if ($httpCode !== 200) {
    echo json_encode(['erro' => 'OpenAI: ' . ($data['error']['message'] ?? 'Erro HTTP ' . $httpCode)]);
    exit;
}

$msgAssistente = $data['choices'][0]['message'] ?? [];

// Se a IA decidiu lançar motos no estoque
if (!empty($msgAssistente['tool_calls'])) {
    $messages[] = $msgAssistente;

    foreach ($msgAssistente['tool_calls'] as $toolCall) {
        $nomeFunc = $toolCall['function']['name'];
        $args = json_decode($toolCall['function']['arguments'], true) ?: [];

        if ($nomeFunc === 'lancar_estoque_motos') {
            $resultadoFunc = executarLancarEstoque($conn, $args);
        } else {
            $resultadoFunc = ['erro' => 'Função desconhecida'];
        }

        $messages[] = [
            'role' => 'tool',
            'tool_call_id' => $toolCall['id'],
            'content' => json_encode($resultadoFunc, JSON_UNESCAPED_UNICODE)
        ];
    }

    list($httpCode2, $response2, $curlErr2) = chamarOpenAI($urlOpenAI, $apiKey, $messages, $tools);
    $data2 = json_decode($response2, true);
    $textoFinal = $data2['choices'][0]['message']['content'] ?? 'Motos cadastradas no estoque!';
} else {
    $textoFinal = $msgAssistente['content'] ?? 'Não consegui processar sua solicitação.';
}

echo json_encode(['resposta' => $textoFinal]);