<?php
// Trava de senha Hadade
if (isset($_POST['senha_adm'])) {
    if ($_POST['senha_adm'] === 'Hadade') {
        $_SESSION['adm_liberado'] = true;
    } else {
        $erroSenha = "Senha incorreta.";
    }
}

if (isset($_GET['bloquear_adm'])) {
    unset($_SESSION['adm_liberado']);
    echo "<script>location.href='?aba=adm';</script>";
    exit;
}

if (empty($_SESSION['adm_liberado'])):
?>
<div class="card" style="max-width:400px; margin: 70px auto; text-align:center;">
    <h2>Acesso Restrito — Adm</h2>
    <p style="color:#6b7280; font-size:0.9em;">Informe a senha administrativa para acessar o painel.</p>
    <?php if(!empty($erroSenha)): ?><div class="alerta-erro"><?= $erroSenha ?></div><?php endif; ?>
    <form method="POST">
        <input type="password" name="senha_adm" placeholder="Senha" required autofocus>
        <button type="submit" class="btn-shineray" style="width:100%;">ACESSAR PAINEL</button>
    </form>
</div>
<?php
return;
endif;

// --- AÇÕES ADMINISTRATIVAS ---
$msg = "";

// Cadastrar peça
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lancar_peca_adm'])) {
    $cod = strtoupper(trim($_POST['codigo']));
    $nome = trim($_POST['nome_peca']);
    $qtd = (int)$_POST['quantidade'];
    $val = (float)$_POST['valor_unitario'];

    $stmt = $conn->prepare("INSERT INTO estoque_pecas (codigo, nome_peca, quantidade, valor_unitario) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssid", $cod, $nome, $qtd, $val);
    $stmt->execute();
    $msg = "Peça cadastrada no estoque!";
}

// Repor peça
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['repor_peca'])) {
    $idPeca = (int)$_POST['peca_id'];
    $qtdAdd = (int)$_POST['qtd_add'];
    if ($qtdAdd > 0) {
        $conn->query("UPDATE estoque_pecas SET quantidade = quantidade + $qtdAdd WHERE id = $idPeca");
        $msg = "Estoque atualizado (+$qtdAdd un.)!";
    }
}

// Excluir peça do estoque
if (isset($_GET['remover_peca'])) {
    $conn->query("DELETE FROM estoque_pecas WHERE id = " . (int)$_GET['remover_peca']);
    $msg = "Peça removida do estoque!";
}

// Lançar despesa extra
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lancar_saida_extra'])) {
    $item = trim($_POST['item']);
    $cat = trim($_POST['categoria']);
    $qtd = max(1, (int)$_POST['quantidade']);
    $val = (float)$_POST['valor_investido'];
    $dataReg = $_POST['data_registro'] ?: date('Y-m-d');

    $stmt = $conn->prepare("INSERT INTO investimentos (item, categoria, quantidade, valor_investido, data_registro) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssids", $item, $cat, $qtd, $val, $dataReg);
    $stmt->execute();
    $msg = "Despesa registrada!";
}

// Excluir despesa extra (do extrato)
if (isset($_GET['remover_saida'])) {
    $conn->query("DELETE FROM investimentos WHERE id = " . (int)$_GET['remover_saida']);
    $msg = "Registro de despesa removido!";
}

// Excluir peça lançada em OS (do extrato)
if (isset($_GET['remover_peca_os'])) {
    $idPecaOS = (int)$_GET['remover_peca_os'];
    $itemOS = $conn->query("SELECT * FROM os_pecas_usadas WHERE id = $idPecaOS")->fetch_assoc();
    if ($itemOS) {
        $conn->query("UPDATE estoque_pecas SET quantidade = quantidade + {$itemOS['quantidade']} WHERE id = {$itemOS['peca_id']}");
        $conn->query("UPDATE ordens_servico SET custo_pecas_estoque = GREATEST(0, custo_pecas_estoque - {$itemOS['valor_total']}) WHERE id = {$itemOS['os_id']}");
        $conn->query("DELETE FROM os_pecas_usadas WHERE id = $idPecaOS");
        $msg = "Peça removida da OS e devolvida ao estoque!";
    }
}

// Zerar gasto excedente da OS (do extrato)
if (isset($_GET['remover_extra_os'])) {
    $idOSExt = (int)$_GET['remover_extra_os'];
    $conn->query("UPDATE ordens_servico SET gasto_excedente = 0, desc_gasto_excedente = '' WHERE id = $idOSExt");
    $msg = "Gasto extra removido da OS!";
}

// Excluir Ordem de Serviço completa
if (isset($_GET['remover_os'])) {
    $idOSDel = (int)$_GET['remover_os'];
    $conn->query("DELETE FROM os_pecas_usadas WHERE os_id = $idOSDel");
    $conn->query("DELETE FROM ordens_servico WHERE id = $idOSDel");
    $msg = "Ordem de Serviço excluída!";
}

// Excluir Montagem
if (isset($_GET['remover_montagem'])) {
    $idMontDel = (int)$_GET['remover_montagem'];
    $conn->query("DELETE FROM montagens WHERE id = $idMontDel");
    $msg = "Registro de montagem excluído!";
}

// Salvar Logomarca
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_logo'])) {
    if (!empty($_FILES['logo']['name'])) {
        if (!is_dir('logo')) mkdir('logo', 0777, true);
        $logoPath = "logo/" . time() . "_" . basename($_FILES['logo']['name']);
        move_uploaded_file($_FILES['logo']['tmp_name'], $logoPath);
        $stmt = $conn->prepare("UPDATE config_oficina SET logo_path=? WHERE id=1");
        $stmt->bind_param("s", $logoPath);
        $stmt->execute();
        $msg = "Logomarca salva!";
    }
}

// --- FILTRO PRINCIPAL DO BALANÇO (MÊS OU ANO) ---
$filtroMes = trim($_GET['filtro_mes'] ?? '');
$filtroAno = trim($_GET['filtro_ano'] ?? '');

$condOS = "1=1";
$condInv = "1=1";
$tituloPeriodo = "Todo o Histórico";

if ($filtroMes !== '' && preg_match('/^\d{4}-\d{2}$/', $filtroMes)) {
    $condOS = "DATE_FORMAT(data_entrada, '%Y-%m') = '$filtroMes'";
    $condInv = "DATE_FORMAT(data_registro, '%Y-%m') = '$filtroMes'";
    $tituloPeriodo = "Mês " . date('m/Y', strtotime($filtroMes . "-01"));
} elseif ($filtroAno !== '' && preg_match('/^\d{4}$/', $filtroAno)) {
    $condOS = "YEAR(data_entrada) = '$filtroAno'";
    $condInv = "YEAR(data_registro) = '$filtroAno'";
    $tituloPeriodo = "Ano de " . $filtroAno;
}

// --- TOTAIS DO BALANÇO ---
$qOS = $conn->query("SELECT 
    COALESCE(SUM(CASE WHEN status='Concluído' THEN valor_servico ELSE 0 END), 0) AS entradas_os,
    COALESCE(SUM(custo_pecas_estoque + gasto_excedente), 0) AS saida_os
    FROM ordens_servico WHERE $condOS")->fetch_assoc();

$qInv = $conn->query("SELECT COALESCE(SUM(valor_investido), 0) AS saida_geral FROM investimentos WHERE $condInv")->fetch_assoc();

$totalEntradas = (float)$qOS['entradas_os'];
$totalSaidas   = (float)$qOS['saida_os'] + (float)$qInv['saida_geral'];
$saldoLiquido  = $totalEntradas - $totalSaidas;

// --- COLETA DE TODAS AS MOVIMENTAÇÕES PARA O EXTRATO ---
$todasMov = [];
$resOSAll = $conn->query("SELECT * FROM ordens_servico WHERE $condOS ORDER BY data_entrada DESC");
while ($s = $resOSAll->fetch_assoc()) {
    if ($s['status'] === 'Concluído' && $s['valor_servico'] > 0) {
        $todasMov[] = [
            'data' => $s['data_entrada'],
            'tipo' => 'ENTRADA',
            'categoria' => 'Serviço Concluído',
            'descricao' => "OS #" . str_pad($s['id'], 4, '0', STR_PAD_LEFT) . " — " . $s['cliente'] . " (" . $s['modelo_moto'] . ")",
            'valor' => (float)$s['valor_servico'],
            'del_url' => "?aba=adm&remover_os=" . $s['id'],
            'del_msg' => "Excluir esta Ordem de Serviço?"
        ];
    }
    if ($s['gasto_excedente'] > 0) {
        $todasMov[] = [
            'data' => $s['data_entrada'],
            'tipo' => 'SAÍDA',
            'categoria' => 'Gasto Extra OS',
            'descricao' => "OS #" . str_pad($s['id'], 4, '0', STR_PAD_LEFT) . " — " . ($s['desc_gasto_excedente'] ?: 'Gasto extra'),
            'valor' => (float)$s['gasto_excedente'],
            'del_url' => "?aba=adm&remover_extra_os=" . $s['id'],
            'del_msg' => "Remover este gasto extra da OS?"
        ];
    }
}

$resPecasOS = $conn->query("SELECT u.*, o.data_entrada, o.cliente FROM os_pecas_usadas u INNER JOIN ordens_servico o ON o.id = u.os_id WHERE $condOS");
while ($pu = $resPecasOS->fetch_assoc()) {
    $todasMov[] = [
        'data' => $pu['data_entrada'],
        'tipo' => 'SAÍDA',
        'categoria' => 'Peça Estoque',
        'descricao' => $pu['quantidade'] . "x " . $pu['nome_peca'] . " (OS #" . str_pad($pu['os_id'], 4, '0', STR_PAD_LEFT) . ")",
        'valor' => (float)$pu['valor_total'],
        'del_url' => "?aba=adm&remover_peca_os=" . $pu['id'],
        'del_msg' => "Remover esta peça da OS e devolver ao estoque?"
    ];
}

$resInv = $conn->query("SELECT * FROM investimentos WHERE $condInv ORDER BY data_registro DESC");
while ($inv = $resInv->fetch_assoc()) {
    $todasMov[] = [
        'data' => $inv['data_registro'] . " 12:00:00",
        'tipo' => 'SAÍDA',
        'categoria' => $inv['categoria'] ?: 'Despesa',
        'descricao' => $inv['quantidade'] . "x " . $inv['item'],
        'valor' => (float)$inv['valor_investido'],
        'del_url' => "?aba=adm&remover_saida=" . $inv['id'],
        'del_msg' => "Excluir esta despesa?"
    ];
}

usort($todasMov, function($a, $b) { return strtotime($b['data']) - strtotime($a['data']); });
?><style>
.secao-hover .conteudo-hover { display: none; margin-top: 15px; }
.secao-hover:hover .conteudo-hover,
.secao-hover.aberto .conteudo-hover { display: block; }
.cabecalho-interativo { display: flex; justify-content: space-between; align-items: center; cursor: pointer; }
</style>

<div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
    <div>
        <h2 style="margin:0;">Painel Administrativo — SISTEMA G3</h2>
        <small style="color:#6b7280;">Período exibido: <strong><?= $tituloPeriodo ?></strong></small>
    </div>
    <a href="?aba=adm&bloquear_adm=1" class="btn" style="background:#e5e7eb; color:#111;">🔒 Bloquear</a>
</div>

<?php if($msg): ?>
    <div class="badge bg-concluido" style="padding:12px; margin-bottom:18px; display:block;"><?= $msg ?></div>
<?php endif; ?>

<!-- RESUMO + FILTRO POR MÊS E ANO -->
<div class="card">
    <form method="GET" style="display:flex; gap:14px; align-items:end; flex-wrap:wrap; margin-bottom:18px;">
        <input type="hidden" name="aba" value="adm">
        <div>
            <label>Filtrar por Mês:</label>
            <input type="month" name="filtro_mes" value="<?= htmlspecialchars($filtroMes) ?>" style="margin-bottom:0; width:200px;">
        </div>
        <div>
            <label>Ou Filtrar por Ano:</label>
            <select name="filtro_ano" style="margin-bottom:0; width:140px;">
                <option value="">Todos os anos</option>
                <?php for($a = date('Y') + 1; $a >= 2023; $a--): ?>
                    <option value="<?= $a ?>" <?= (string)$filtroAno === (string)$a ? 'selected' : '' ?>><?= $a ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <button type="submit" class="btn-shineray">Filtrar</button>
        <?php if($filtroMes !== '' || $filtroAno !== ''): ?>
            <a href="?aba=adm" class="btn" style="background:#e5e7eb; color:#111;">Mostrar Todo</a>
        <?php endif; ?>
    </form>

    <div class="grid-3">
        <div style="padding:15px; background:#f8fafc; border-left:4px solid #198754; border-radius:4px;">
            <small style="color:#64748b; font-weight:700;">ENTRADAS (POSITIVO)</small><br>
            <strong style="font-size:1.4em; color:#198754;"><?= formatarRS($totalEntradas) ?></strong>
        </div>
        <div style="padding:15px; background:#f8fafc; border-left:4px solid #d90429; border-radius:4px;">
            <small style="color:#64748b; font-weight:700;">DESPESAS (SAÍDAS)</small><br>
            <strong style="font-size:1.4em; color:#d90429;"><?= formatarRS($totalSaidas) ?></strong>
        </div>
        <div style="padding:15px; background:#16171a; color:#fff; border-radius:4px;">
            <small style="color:#9ca3af; font-weight:700;">SALDO LÍQUIDO</small><br>
            <strong style="font-size:1.4em; color:<?= $saldoLiquido>=0?'#4ade80':'#f87171' ?>;"><?= formatarRS($saldoLiquido) ?></strong>
        </div>
    </div>
</div>

<!-- LANÇAR DESPESA EXTRA -->
<div class="card">
    <h3>💸 Registrar Despesa Extra</h3>
    <form method="POST" style="display:grid; grid-template-columns: 1fr 2fr 1.2fr 1.2fr auto; gap:12px; align-items:end;">
        <input type="hidden" name="lancar_saida_extra" value="1">
        <div>
            <label>Data</label>
            <input type="date" name="data_registro" value="<?= date('Y-m-d') ?>" required style="margin-bottom:0;">
        </div>
        <div>
            <label>Descrição</label>
            <input type="text" name="item" required placeholder="Ex: Conta de Energia / Ferramenta" style="margin-bottom:0;">
        </div>
        <div>
            <label>Categoria</label>
            <select name="categoria" style="margin-bottom:0;">
                <option value="Despesa Fixa">Despesa Fixa</option>
                <option value="Material / Ferramenta">Material / Ferramenta</option>
                <option value="Outros">Outros</option>
            </select>
        </div>
        <div>
            <label>Valor (R$)</label>
            <input type="number" step="0.01" name="valor_investido" required placeholder="0.00" style="margin-bottom:0;">
        </div>
        <input type="hidden" name="quantidade" value="1">
        <button type="submit" class="btn-shineray">Salvar</button>
    </form>
</div><?php
// --- FILTRO + PAGINAÇÃO DO EXTRATO DETALHADO ---
$extTipo  = $_GET['ext_tipo'] ?? '';
$extMes   = $_GET['ext_mes'] ?? '';
$extBusca = trim($_GET['ext_busca'] ?? '');

$movFiltradas = array_filter($todasMov, function($m) use ($extTipo, $extMes, $extBusca) {
    if ($extTipo !== '' && $m['tipo'] !== $extTipo) return false;
    if ($extMes !== '' && date('Y-m', strtotime($m['data'])) !== $extMes) return false;
    if ($extBusca !== '' && stripos($m['descricao'], $extBusca) === false) return false;
    return true;
});
$movFiltradas = array_values($movFiltradas);

$porPagExt = 10;
$pagExt    = max(1, (int)($_GET['pag_ext'] ?? 1));
$totalPagsExt = max(1, ceil(count($movFiltradas) / $porPagExt));
$movPagina = array_slice($movFiltradas, ($pagExt - 1) * $porPagExt, $porPagExt);
$abrirExt  = ($extTipo !== '' || $extMes !== '' || $extBusca !== '' || isset($_GET['pag_ext']));
?>

<!-- 1. EXTRATO DETALHADO (OCULTO - ABRE AO CLICAR) -->
<div class="card">
    <div class="cabecalho-interativo" onclick="document.getElementById('box_extrato').style.display = (document.getElementById('box_extrato').style.display==='none' ? 'block' : 'none')">
        <h3 style="margin:0;">📑 Extrato Detalhado de Entradas e Saídas (<?= count($movFiltradas) ?>)</h3>
        <span class="btn btn-laranja" style="padding:5px 12px; font-size:0.82em;">Clique para Abrir / Fechar</span>
    </div>

    <div id="box_extrato" style="display:<?= $abrirExt ? 'block' : 'none' ?>; margin-top:16px;">
        <form method="GET" style="display:grid; grid-template-columns: 1fr 1fr 1.5fr auto; gap:10px; align-items:end; background:#f8fafc; padding:12px; border-radius:6px; margin-bottom:14px;">
            <input type="hidden" name="aba" value="adm">
            <div>
                <label>Tipo</label>
                <select name="ext_tipo" style="margin-bottom:0;">
                    <option value="">Todos</option>
                    <option value="ENTRADA" <?= $extTipo==='ENTRADA'?'selected':'' ?>>Entradas</option>
                    <option value="SAÍDA" <?= $extTipo==='SAÍDA'?'selected':'' ?>>Saídas</option>
                </select>
            </div>
            <div>
                <label>Mês</label>
                <input type="month" name="ext_mes" value="<?= htmlspecialchars($extMes) ?>" style="margin-bottom:0;">
            </div>
            <div>
                <label>Descrição</label>
                <input type="text" name="ext_busca" value="<?= htmlspecialchars($extBusca) ?>" placeholder="Buscar..." style="margin-bottom:0;">
            </div>
            <div style="display:flex; gap:6px;">
                <button type="submit" class="btn-shineray">Filtrar</button>
                <a href="?aba=adm" class="btn" style="background:#e5e7eb; color:#111;">Limpar</a>
            </div>
        </form>

        <table>
            <thead>
                <tr><th>Data</th><th>Tipo</th><th>Categoria</th><th>Descrição</th><th>Valor</th><th>Ação</th></tr>
            </thead>
            <tbody>
                <?php if (empty($movPagina)): ?>
                    <tr><td colspan="6" style="text-align:center; color:#6b7280;">Nenhum registro encontrado.</td></tr>
                <?php endif; ?>
                <?php foreach ($movPagina as $m): ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($m['data'])) ?></td>
                    <td><span class="badge <?= $m['tipo']==='ENTRADA'?'bg-concluido':'bg-fila' ?>" style="<?= $m['tipo']==='SAÍDA'?'background:#d90429;':'' ?>"><?= $m['tipo'] ?></span></td>
                    <td><?= htmlspecialchars($m['categoria']) ?></td>
                    <td><?= htmlspecialchars($m['descricao']) ?></td>
                    <td style="font-weight:700; color:<?= $m['tipo']==='ENTRADA'?'#198754':'#d90429' ?>;"><?= formatarRS($m['valor']) ?></td>
                    <td>
                        <a href="<?= $m['del_url'] ?>" class="btn btn-vermelho" style="padding:4px 8px; font-size:0.8em;" onclick="return confirm('<?= $m['del_msg'] ?>')">Excluir</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($totalPagsExt > 1): ?>
        <div style="margin-top:12px; display:flex; gap:6px; justify-content:center; flex-wrap:wrap;">
            <?php for ($i = 1; $i <= $totalPagsExt; $i++): ?>
                <a href="?aba=adm&ext_tipo=<?= urlencode($extTipo) ?>&ext_mes=<?= urlencode($extMes) ?>&ext_busca=<?= urlencode($extBusca) ?>&pag_ext=<?= $i ?>" 
                   class="btn" style="padding:5px 11px; <?= $i===$pagExt ? 'background:#d90429; color:#fff;' : 'background:#e5e7eb; color:#111;' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php
// --- FILTRO + PAGINAÇÃO DO ESTOQUE ---
$buscaPeca = trim($_GET['busca_peca'] ?? '');
$wherePeca = $buscaPeca !== '' ? "WHERE codigo LIKE '%" . $conn->real_escape_string($buscaPeca) . "%' OR nome_peca LIKE '%" . $conn->real_escape_string($buscaPeca) . "%'" : "";
$porPagPeca = 10;
$pagPeca    = max(1, (int)($_GET['pag_peca'] ?? 1));
$totalPecas = $conn->query("SELECT COUNT(*) as t FROM estoque_pecas $wherePeca")->fetch_assoc()['t'];
$totalPagsPeca = max(1, ceil($totalPecas / $porPagPeca));
$offsetPeca = ($pagPeca - 1) * $porPagPeca;
$pecasLista = $conn->query("SELECT * FROM estoque_pecas $wherePeca ORDER BY id DESC LIMIT $offsetPeca, $porPagPeca");
$abrirPeca  = ($buscaPeca !== '' || isset($_GET['pag_peca']));
?>

<!-- 2. CADASTRO DE ESTOQUE (CADASTRO VISÍVEL / LISTA APARECE AO PASSAR O MOUSE) -->
<div class="card secao-hover <?= $abrirPeca ? 'aberto' : '' ?>">
    <h3>🏪 Cadastro de Estoque de Peças</h3>
    <form method="POST" style="display:grid; grid-template-columns: 1fr 2fr 1fr 1.2fr auto; gap:12px; align-items:end; background:#f8fafc; padding:14px; border-radius:6px;">
        <input type="hidden" name="lancar_peca_adm" value="1">
        <div>
            <label>Código</label>
            <input type="text" name="codigo" placeholder="Ex: SH-102" style="margin-bottom:0;">
        </div>
        <div>
            <label>Nome da Peça *</label>
            <input type="text" name="nome_peca" required placeholder="Ex: Kit Relação" style="margin-bottom:0;">
        </div>
        <div>
            <label>Quantidade *</label>
            <input type="number" name="quantidade" min="1" value="1" required style="margin-bottom:0;">
        </div>
        <div>
            <label>Custo Unitário (R$) *</label>
            <input type="number" step="0.01" name="valor_unitario" required placeholder="0.00" style="margin-bottom:0;">
        </div>
        <button type="submit" class="btn-shineray">Salvar</button>
    </form>
    <small style="color:#6b7280; display:block; margin-top:8px;">Passe o mouse sobre este card para visualizar e filtrar as peças cadastradas (<?= $totalPecas ?>).</small>

    <div class="conteudo-hover">
        <form method="GET" style="display:flex; gap:8px; margin-bottom:12px;">
            <input type="hidden" name="aba" value="adm">
            <input type="text" name="busca_peca" value="<?= htmlspecialchars($buscaPeca) ?>" placeholder="Filtrar por código ou nome da peça..." style="margin-bottom:0; max-width:300px;">
            <button type="submit" class="btn-shineray">Filtrar</button>
            <?php if($buscaPeca !== ''): ?><a href="?aba=adm" class="btn" style="background:#e5e7eb; color:#111;">Limpar</a><?php endif; ?>
        </form>

        <table>
            <thead>
                <tr><th>Código</th><th>Peça</th><th>Qtd.</th><th>Repor</th><th>Valor Unit.</th><th>Ação</th></tr>
            </thead>
            <tbody>
                <?php while($p = $pecasLista->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($p['codigo'] ?: '-') ?></td>
                    <td><strong><?= htmlspecialchars($p['nome_peca']) ?></strong></td>
                    <td><span class="badge <?= $p['quantidade']>0?'bg-concluido':'bg-fila' ?>"><?= $p['quantidade'] ?> un.</span></td>
                    <td>
                        <form method="POST" style="display:flex; gap:6px; margin:0;">
                            <input type="hidden" name="repor_peca" value="1">
                            <input type="hidden" name="peca_id" value="<?= $p['id'] ?>">
                            <input type="number" name="qtd_add" min="1" value="1" style="width:60px; padding:4px; margin:0;">
                            <button type="submit" class="btn btn-verde" style="padding:4px 8px; font-size:0.8em;">+ Repor</button>
                        </form>
                    </td>
                    <td><?= formatarRS($p['valor_unitario']) ?></td>
                    <td><a href="?aba=adm&remover_peca=<?= $p['id'] ?>" class="btn btn-vermelho" style="padding:4px 8px; font-size:0.8em;" onclick="return confirm('Excluir peça?')">Excluir</a></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <?php if ($totalPagsPeca > 1): ?>
        <div style="margin-top:12px; display:flex; gap:6px; justify-content:center; flex-wrap:wrap;">
            <?php for ($i = 1; $i <= $totalPagsPeca; $i++): ?>
                <a href="?aba=adm&busca_peca=<?= urlencode($buscaPeca) ?>&pag_peca=<?= $i ?>" 
                   class="btn" style="padding:5px 11px; <?= $i===$pagPeca ? 'background:#d90429; color:#fff;' : 'background:#e5e7eb; color:#111;' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</div><?php
// --- FILTRO + PAGINAÇÃO DAS ORDENS DE SERVIÇO ---
$osCliente = trim($_GET['os_cliente'] ?? '');
$osMes     = trim($_GET['os_mes'] ?? '');
$wOS = [];
if ($osCliente !== '') $wOS[] = "cliente LIKE '%" . $conn->real_escape_string($osCliente) . "%'";
if ($osMes !== '' && preg_match('/^\d{4}-\d{2}$/', $osMes)) $wOS[] = "DATE_FORMAT(data_entrada, '%Y-%m') = '$osMes'";
$sqlWhereOS = count($wOS) ? "WHERE " . implode(" AND ", $wOS) : "";

$porPagOS = 10;
$pagOS    = max(1, (int)($_GET['pag_os'] ?? 1));
$totalOSReg = $conn->query("SELECT COUNT(*) as t FROM ordens_servico $sqlWhereOS")->fetch_assoc()['t'];
$totalPagsOS = max(1, ceil($totalOSReg / $porPagOS));
$offsetOS = ($pagOS - 1) * $porPagOS;
$servicosLista = $conn->query("SELECT * FROM ordens_servico $sqlWhereOS ORDER BY id DESC LIMIT $offsetOS, $porPagOS");
$abrirOS = ($osCliente !== '' || $osMes !== '' || isset($_GET['pag_os']));
?>

<!-- 3. ORDENS DE SERVIÇO (APARECE AO PASSAR O MOUSE) -->
<div class="card secao-hover <?= $abrirOS ? 'aberto' : '' ?>">
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h3 style="margin:0;">🏍️ Ordens de Serviço e Comprovantes (<?= $totalOSReg ?>)</h3>
        <small style="color:#6b7280;">Passe o mouse para visualizar</small>
    </div>

    <div class="conteudo-hover">
        <form method="GET" style="display:grid; grid-template-columns: 1.5fr 1fr auto; gap:10px; align-items:end; background:#f8fafc; padding:12px; border-radius:6px; margin-bottom:14px;">
            <input type="hidden" name="aba" value="adm">
            <div>
                <label>Nome do Cliente</label>
                <input type="text" name="os_cliente" value="<?= htmlspecialchars($osCliente) ?>" placeholder="Buscar cliente..." style="margin-bottom:0;">
            </div>
            <div>
                <label>Mês</label>
                <input type="month" name="os_mes" value="<?= htmlspecialchars($osMes) ?>" style="margin-bottom:0;">
            </div>
            <div style="display:flex; gap:6px;">
                <button type="submit" class="btn-shineray">Filtrar</button>
                <a href="?aba=adm" class="btn" style="background:#e5e7eb; color:#111;">Limpar</a>
            </div>
        </form>

        <table>
            <thead>
                <tr><th>Data</th><th>Cliente / Moto</th><th>Status</th><th>Cobrado</th><th>Custos</th><th>Lucro</th><th>Anexos</th><th>Ação</th></tr>
            </thead>
            <tbody>
                <?php while($s = $servicosLista->fetch_assoc()): 
                    $custo = $s['custo_pecas_estoque'] + $s['gasto_excedente'];
                    $lucro = $s['valor_servico'] - $custo;
                ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($s['data_entrada'])) ?></td>
                    <td><strong><?= htmlspecialchars($s['cliente']) ?></strong><br><small><?= htmlspecialchars($s['modelo_moto']) ?></small></td>
                    <td><span class="badge <?= $s['status']==='Concluído'?'bg-concluido':'bg-fila' ?>"><?= $s['status'] ?></span></td>
                    <td><?= formatarRS($s['valor_servico']) ?></td>
                    <td style="color:#d90429;"><?= formatarRS($custo) ?></td>
                    <td style="color:#198754;"><strong><?= formatarRS($lucro) ?></strong></td>
                    <td>
                        <?php if($s['comprovante_pagamento']): ?><a href="<?= $s['comprovante_pagamento'] ?>" target="_blank" class="btn btn-verde" style="padding:4px 8px; font-size:0.8em;">Pagamento</a><?php endif; ?>
                        <?php if($s['comprovante_gasto']): ?><a href="<?= $s['comprovante_gasto'] ?>" target="_blank" class="btn btn-laranja" style="padding:4px 8px; font-size:0.8em;">Nota</a><?php endif; ?>
                    </td>
                    <td>
                        <a href="?aba=adm&remover_os=<?= $s['id'] ?>" class="btn btn-vermelho" style="padding:4px 8px; font-size:0.8em;" onclick="return confirm('Excluir esta Ordem de Serviço?')">Excluir</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <?php if ($totalPagsOS > 1): ?>
        <div style="margin-top:12px; display:flex; gap:6px; justify-content:center; flex-wrap:wrap;">
            <?php for ($i = 1; $i <= $totalPagsOS; $i++): ?>
                <a href="?aba=adm&os_cliente=<?= urlencode($osCliente) ?>&os_mes=<?= urlencode($osMes) ?>&pag_os=<?= $i ?>" 
                   class="btn" style="padding:5px 11px; <?= $i===$pagOS ? 'background:#d90429; color:#fff;' : 'background:#e5e7eb; color:#111;' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php
// --- FILTRO MÊS/ANO + PAGINAÇÃO DE MOTOS MONTADAS ---
$montMes = trim($_GET['mont_mes'] ?? '');
$montAno = trim($_GET['mont_ano'] ?? '');
$wMont = [];
if ($montMes !== '' && preg_match('/^\d{4}-\d{2}$/', $montMes)) {
    $wMont[] = "DATE_FORMAT(data_montagem, '%Y-%m') = '$montMes'";
} elseif ($montAno !== '' && preg_match('/^\d{4}$/', $montAno)) {
    $wMont[] = "YEAR(data_montagem) = '$montAno'";
}
$sqlWhereMont = count($wMont) ? "WHERE " . implode(" AND ", $wMont) : "";

$porPagMont = 10;
$pagMont    = max(1, (int)($_GET['pag_mont'] ?? 1));
$totalMontReg = $conn->query("SELECT COUNT(*) as t FROM montagens $sqlWhereMont")->fetch_assoc()['t'];
$totalPagsMont = max(1, ceil($totalMontReg / $porPagMont));
$offsetMont = ($pagMont - 1) * $porPagMont;
$montagensLista = $conn->query("SELECT * FROM montagens $sqlWhereMont ORDER BY data_montagem DESC, id DESC LIMIT $offsetMont, $porPagMont");
$abrirMont = ($montMes !== '' || $montAno !== '' || isset($_GET['pag_mont']));
?>

<!-- 4. QUANTIDADE DE MOTOS MONTADAS (COM FILTRO DE MÊS E ANO) -->
<div class="card secao-hover <?= $abrirMont ? 'aberto' : '' ?>">
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h3 style="margin:0;">🏭 Motos Montadas: <span style="color:#d90429;"><?= $totalMontReg ?> moto(s)</span></h3>
        <small style="color:#6b7280;">Passe o mouse para filtrar e visualizar</small>
    </div>

    <div class="conteudo-hover">
        <form method="GET" style="display:grid; grid-template-columns: 1fr 1fr auto; gap:10px; align-items:end; background:#f8fafc; padding:12px; border-radius:6px; margin-bottom:14px;">
            <input type="hidden" name="aba" value="adm">
            <div>
                <label>Filtrar por Mês</label>
                <input type="month" name="mont_mes" value="<?= htmlspecialchars($montMes) ?>" style="margin-bottom:0;">
            </div>
            <div>
                <label>Ou Filtrar por Ano</label>
                <select name="mont_ano" style="margin-bottom:0;">
                    <option value="">Todos os anos</option>
                    <?php for($a = date('Y') + 1; $a >= 2023; $a--): ?>
                        <option value="<?= $a ?>" <?= (string)$montAno === (string)$a ? 'selected' : '' ?>><?= $a ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div style="display:flex; gap:6px;">
                <button type="submit" class="btn-shineray">Filtrar</button>
                <a href="?aba=adm" class="btn" style="background:#e5e7eb; color:#111;">Limpar</a>
            </div>
        </form>

        <table>
            <thead>
                <tr><th>Data</th><th>Chassi</th><th>Modelo</th><th>Estado</th><th>Observação</th><th>Ação</th></tr>
            </thead>
            <tbody>
                <?php if ($montagensLista->num_rows === 0): ?>
                    <tr><td colspan="6" style="text-align:center; color:#6b7280;">Nenhuma montagem encontrada neste período.</td></tr>
                <?php endif; ?>
                <?php while($m = $montagensLista->fetch_assoc()): ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($m['data_montagem'])) ?></td>
                    <td><strong><?= htmlspecialchars($m['chassi']) ?></strong></td>
                    <td><?= htmlspecialchars($m['modelo']) ?></td>
                    <td><span class="badge <?= strpos($m['estado_moto'], 'Perfeito')!==false ? 'bg-concluido' : 'bg-fila' ?>"><?= htmlspecialchars($m['estado_moto']) ?></span></td>
                    <td><?= htmlspecialchars($m['observacao'] ?: '-') ?></td>
                    <td>
                        <a href="?aba=adm&remover_montagem=<?= $m['id'] ?>" class="btn btn-vermelho" style="padding:4px 8px; font-size:0.8em;" onclick="return confirm('Excluir este registro de montagem?')">Excluir</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <?php if ($totalPagsMont > 1): ?>
        <div style="margin-top:12px; display:flex; gap:6px; justify-content:center; flex-wrap:wrap;">
            <?php for ($i = 1; $i <= $totalPagsMont; $i++): ?>
                <a href="?aba=adm&mont_mes=<?= urlencode($montMes) ?>&mont_ano=<?= urlencode($montAno) ?>&pag_mont=<?= $i ?>" 
                   class="btn" style="padding:5px 11px; <?= $i===$pagMont ? 'background:#d90429; color:#fff;' : 'background:#e5e7eb; color:#111;' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
