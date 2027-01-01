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

// Ferramenta 1: Lançar Lote de Motos no Estoque (descontando chassis já vendidos)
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

        $chkVenda = $conn->prepare("SELECT id, cliente FROM vendas_motos WHERE UPPER(TRIM(chassi)) = ? LIMIT 1");
        if ($chkVenda) {
            $chkVenda->bind_param('s', $chassi);
            $chkVenda->execute();
            $resVenda = $chkVenda->get_result()->fetch_assoc();
            $chkVenda->close();

            if ($resVenda) {
                $jaVendidas++;
                $listaVendidas[] = "$chassi (vendida para {$resVenda['cliente']})";
                $up = $conn->prepare("UPDATE estoque_motos SET status_estoque = 'Vendida' WHERE UPPER(TRIM(chassi)) = ?");
                if ($up) {
                    $up->bind_param('s', $chassi);
                    $up->execute();
                    $up->close();
                }
                continue;
            }
        }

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

      $dadosMoto = [
            'modelo_moto'    => trim($m['modelo'] ?? 'Moto Shineray'),
            'nome_moto'      => trim($m['modelo'] ?? 'Moto Shineray'),
            'cor_moto'       => strtoupper(trim($m['cor'] ?? '')),
            'cor'            => strtoupper(trim($m['cor'] ?? '')),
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

// Ferramenta 2: Consultar Qualquer Mês Passado, Estoque, Vendedores ou Oficina
function executarConsultarSistema($conn, $args) {
    $mesRef = trim($args['mes_referencia'] ?? '');
    $resultado = [];

    try {
        if (!empty($mesRef)) {
            $stmt = $conn->prepare("SELECT COUNT(*) AS qtd, COALESCE(SUM(total),0) AS faturamento FROM vendas_motos WHERE mes_referencia = ? OR DATE_FORMAT(data_venda, '%Y-%m') = ?");
            if ($stmt) {
                $stmt->bind_param('ss', $mesRef, $mesRef);
                $stmt->execute();
                $resultado['vendas_motos_mes'] = $stmt->get_result()->fetch_assoc();
                $stmt->close();
            }

            $vendedores = [];
            $qV = $conn->prepare("SELECT vendedor, COUNT(*) AS qtd, COALESCE(SUM(total),0) AS total FROM vendas_motos WHERE mes_referencia = ? OR DATE_FORMAT(data_venda, '%Y-%m') = ? GROUP BY vendedor ORDER BY qtd DESC");
            if ($qV) {
                $qV->bind_param('ss', $mesRef, $mesRef);
                $qV->execute();
                $resV = $qV->get_result();
                while ($r = $resV->fetch_assoc()) $vendedores[] = $r;
                $qV->close();
            }
            $resultado['vendas_por_vendedor'] = $vendedores;

            $modelos = [];
            $qM = $conn->prepare("SELECT modelo, COUNT(*) AS qtd FROM vendas_motos WHERE mes_referencia = ? OR DATE_FORMAT(data_venda, '%Y-%m') = ? GROUP BY modelo ORDER BY qtd DESC LIMIT 10");
            if ($qM) {
                $qM->bind_param('ss', $mesRef, $mesRef);
                $qM->execute();
                $resM = $qM->get_result();
                while ($r = $resM->fetch_assoc()) $modelos[] = $r;
                $qM->close();
            }
            $resultado['modelos_vendidos_mes'] = $modelos;

            $listaVendas = [];
            $qL = $conn->prepare("SELECT data_venda, cliente, modelo, cor, chassi, vendedor, total FROM vendas_motos WHERE mes_referencia = ? OR DATE_FORMAT(data_venda, '%Y-%m') = ? ORDER BY data_venda DESC LIMIT 50");
            if ($qL) {
                $qL->bind_param('ss', $mesRef, $mesRef);
                $qL->execute();
                $resL = $qL->get_result();
                while ($r = $resL->fetch_assoc()) $listaVendas[] = $r;
                $qL->close();
            }
            $resultado['lista_vendas'] = $listaVendas;

            // Consulta oficina de forma segura (usa SELECT * para não quebrar por nome de coluna)
            $qOS = $conn->prepare("SELECT COUNT(*) AS qtd FROM ordens_servico WHERE DATE_FORMAT(data_entrada, '%Y-%m') = ?");
            if ($qOS) {
                $qOS->bind_param('s', $mesRef);
                $qOS->execute();
                $resultado['oficina_os_mes'] = $qOS->get_result()->fetch_assoc();
                $qOS->close();
            }
        }

        $disp = [];
        $qEst = $conn->query("SELECT nome_moto, cor_moto, chassi, ano_modelo FROM estoque_motos WHERE status_estoque = 'Disponível' ORDER BY nome_moto ASC");
        if ($qEst) {
            while ($r = $qEst->fetch_assoc()) $disp[] = $r;
        }
        $resultado['estoque_motos_disponiveis'] = $disp;

        $hist = [];
        $qHist = $conn->query("SELECT COALESCE(NULLIF(mes_referencia,''), DATE_FORMAT(data_venda, '%Y-%m')) AS mes, COUNT(*) AS qtd, COALESCE(SUM(total),0) AS faturamento FROM vendas_motos GROUP BY mes ORDER BY mes DESC LIMIT 12");
        if ($qHist) {
            while ($r = $qHist->fetch_assoc()) $hist[] = $r;
        }
        $resultado['historico_mensal'] = $hist;

    } catch (Throwable $e) {
        $resultado['aviso_consulta'] = $e->getMessage();
    }

    return $resultado;
}
$mesAtual = date('Y-m');
$mesPassado = date('Y-m', strtotime('-1 month'));
$hoje = date('Y-m-d');

$vendasMes = $conn->query("SELECT COUNT(*) AS qtd, COALESCE(SUM(total),0) AS fat FROM vendas_motos WHERE mes_referencia = '$mesAtual'")->fetch_assoc();
$vendasMesAnt = $conn->query("SELECT COUNT(*) AS qtd, COALESCE(SUM(total),0) AS fat FROM vendas_motos WHERE mes_referencia = '$mesPassado' OR DATE_FORMAT(data_venda, '%Y-%m') = '$mesPassado'")->fetch_assoc();
$estoqueMotos = $conn->query("SELECT COUNT(*) AS qtd FROM estoque_motos WHERE status_estoque = 'Disponível'")->fetch_assoc();
$osFila = $conn->query("SELECT COUNT(*) AS qtd FROM ordens_servico WHERE status = 'Na Fila'")->fetch_assoc();

$instrucoes = "Você é o GG Assistente, o recepcionista virtual e braço direito operacional do SISTEMA G3 (concessionária Shineray, oficina e loja de peças).
Hoje é " . date('d/m/Y') . ".
Resumo rápido: Mês atual ($mesAtual): {$vendasMes['qtd']} vendas | Mês passado ($mesPassado): {$vendasMesAnt['qtd']} vendas (R$ " . number_format((float)$vendasMesAnt['fat'], 2, ',', '.') . ") | Motos disponíveis: {$estoqueMotos['qtd']} | OS na fila: {$osFila['qtd']}.

SUAS REGRAS DE ATENDIMENTO:
1. CONSULTAR QUALQUER MÊS, HISTÓRICO, ESTOQUE OU OFICINA: Sempre que o usuário perguntar sobre vendas de meses passados (ex: 'mês passado', 'dezembro de 2026', '12/2026', 'novembro', 'historico'), vendedores, modelos vendidos ou estoque, chame IMEDIATAMENTE a ferramenta `consultar_dados_sistema` passando `mes_referencia` no formato 'YYYY-MM' (ex: '2026-12'). Nunca diga que não tem acesso a dados passados!
2. LANÇAR MOTOS NO ESTOQUE POR PRINT/PDF: Sempre que o usuário enviar foto, print ou PDF de relação/nota de motos que chegaram, extraia TODAS as linhas e chame `lancar_estoque_motos`.
   - Guia Shineray: coluna rosa com 17 caracteres ('99H...') = CHASSI; coluna ao lado = COR; anos (ex: 2027 e 2026) = '2026/2027'. Prefixos: 99HFHS050 = Phoenix 50, 99HNJ1125 = New Jet 125, 99HNG1175 / 99HSHF175 = SHI 175, 99HRJ1125 = Rio 125, 99HCS2170 = Storm 200 / Free 150, 99HULF150 = Urban 150.
   - Depois de cadastrar, informe quantas entraram e se houve duplicadas ou já vendidas descontadas, incluindo [BOTAO:Ver Estoque de Motos|loja.php?aba=estoque].
3. OUTROS DOCUMENTOS/PRINTS: Organize os dados e crie um bloco [COPIAR]...[/COPIAR].
4. Fale como um recepcionista ágil, educado e direto, usando tópicos curtos.";

$tools = [
    [
        'type' => 'function',
        'function' => [
            'name' => 'consultar_dados_sistema',
            'description' => 'Busca no banco de dados vendas de motos, ranking de vendedores, modelos, oficina e estoque de qualquer mês atual ou passado.',
            'parameters' => [
                'type' => 'object',
                'properties' => [
                    'mes_referencia' => [
                        'type' => 'string',
                        'description' => 'Mês desejado no formato YYYY-MM (ex: 2026-12 para dezembro de 2026, 2026-11 para novembro). Deixe vazio para ver o histórico geral.'
                    ]
                ]
            ]
        ]
    ],
    [
        'type' => 'function',
        'function' => [
            'name' => 'lancar_estoque_motos',
            'description' => 'Cadastra uma ou várias motos novas no estoque (estoque_motos) a partir de um print, PDF ou lista enviada, descontando chassis já vendidos.',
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

if (!empty($msgAssistente['tool_calls'])) {
    $messages[] = $msgAssistente;

    foreach ($msgAssistente['tool_calls'] as $toolCall) {
        $nomeFunc = $toolCall['function']['name'];
        $args = json_decode($toolCall['function']['arguments'], true) ?: [];

        if ($nomeFunc === 'lancar_estoque_motos') {
            $resultadoFunc = executarLancarEstoque($conn, $args);
        } elseif ($nomeFunc === 'consultar_dados_sistema') {
            $resultadoFunc = executarConsultarSistema($conn, $args);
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
    $textoFinal = $data2['choices'][0]['message']['content'] ?? 'Consulta concluída!';
} else {
    $textoFinal = $msgAssistente['content'] ?? 'Não consegui processar sua solicitação.';
}

echo json_encode(['resposta' => $textoFinal]);