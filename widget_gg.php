<!-- WIDGET CORPORATIVO GG ASSISTENTE + MOTOR DE NITIDEZ -->
<style>
#gg-fab {
    position: fixed;
    bottom: 18px;
    right: 18px;
    width: 42px;
    height: 42px;
    border-radius: 50%;
    padding: 0;
    background: #111827;
    color: #f9fafb;
    border: 2px solid #dc2626;
    font-family: 'Segoe UI', system-ui, sans-serif;
    font-weight: 800;
    font-size: 0.82rem;
    letter-spacing: 0.6px;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.35);
    cursor: pointer;
    z-index: 9998;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.2s, background 0.2s;
}
#gg-fab:hover {
    transform: scale(1.06);
    background: #1f2937;
}

#gg-janela {
    position: fixed;
    bottom: 70px;
    right: 18px;
    width: 390px;
    max-width: calc(100vw - 24px);
    height: 570px;
    max-height: calc(100vh - 90px);
    background: #ffffff;
    border-radius: 12px;
    box-shadow: 0 20px 50px rgba(15, 23, 42, 0.35);
    border: 1px solid #cbd5e1;
    display: none;
    flex-direction: column;
    overflow: hidden;
    z-index: 9999;
    font-family: 'Segoe UI', system-ui, sans-serif;
}
.gg-topo {
    background: #0f172a;
    color: #f8fafc;
    padding: 12px 14px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 2px solid #dc2626;
    position: relative;
}
.gg-topo-esq {
    display: flex;
    align-items: center;
    gap: 10px;
}
.gg-btn-burger {
    background: #1e293b;
    color: #f8fafc;
    border: 1px solid #334155;
    border-radius: 6px;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.05rem;
    cursor: pointer;
    padding: 0;
}
.gg-btn-burger:hover { background: #334155; }
.gg-topo-info strong {
    display: block;
    font-size: 0.92rem;
    font-weight: 700;
    letter-spacing: 0.3px;
}
.gg-topo-info small {
    color: #94a3b8;
    font-size: 0.72rem;
    display: flex;
    align-items: center;
    gap: 5px;
}
.gg-dot-online {
    width: 7px;
    height: 7px;
    background: #22c55e;
    border-radius: 50%;
    display: inline-block;
}
.gg-fechar {
    background: transparent;
    color: #94a3b8;
    font-size: 1.1rem;
    padding: 4px 8px;
    margin: 0;
    border: none;
    cursor: pointer;
}
.gg-fechar:hover { color: #fff; }
.gg-menu-drawer {
    position: absolute;
    top: 56px;
    left: 0;
    right: 0;
    background: #1e293b;
    border-bottom: 1px solid #334155;
    box-shadow: 0 12px 24px rgba(0, 0, 0, 0.25);
    display: none;
    flex-direction: column;
    padding: 8px;
    gap: 4px;
    z-index: 20;
}
.gg-menu-item {
    background: transparent;
    color: #f1f5f9;
    border: none;
    text-align: left;
    padding: 9px 12px;
    border-radius: 6px;
    font-size: 0.83rem;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.gg-menu-item:hover { background: #334155; }
.gg-menu-item span { color: #94a3b8; font-size: 0.72rem; font-weight: 400; }
.gg-menu-div { height: 1px; background: #334155; margin: 4px 0; }

.gg-mensagens {
    flex: 1;
    padding: 14px;
    overflow-y: auto;
    background: #f8fafc;
    display: flex;
    flex-direction: column;
    gap: 10px;
    font-size: 0.88rem;
}
.gg-msg {
    max-width: 86%;
    padding: 10px 13px;
    border-radius: 10px;
    line-height: 1.45;
    word-wrap: break-word;
}
.gg-bot {
    background: #ffffff;
    color: #1e293b;
    align-self: flex-start;
    border: 1px solid #e2e8f0;
    border-bottom-left-radius: 2px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.03);
}
.gg-user {
    background: #0f172a;
    color: #ffffff;
    align-self: flex-end;
    border-bottom-right-radius: 2px;
}

.gg-preview-anexo {
    background: #f1f5f9;
    color: #0f172a;
    padding: 7px 12px;
    font-size: 0.78rem;
    display: none;
    justify-content: space-between;
    align-items: center;
    gap: 6px;
    border-top: 1px solid #cbd5e1;
}
.gg-preview-nome {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    flex: 1;
    font-weight: 600;
}
.gg-mini-btn {
    border: none;
    border-radius: 5px;
    padding: 4px 9px;
    font-size: 0.8rem;
    font-weight: 600;
    cursor: pointer;
    color: #fff;
    white-space: nowrap;
}
.gg-rodape {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 10px;
    background: #ffffff;
    border-top: 1px solid #e2e8f0;
}
.gg-rodape input[type="text"] {
    flex: 1;
    margin: 0;
    padding: 9px 12px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    font-size: 0.88rem;
    background: #f8fafc;
}
.gg-rodape input[type="text"]:focus {
    outline: none;
    border-color: #0f172a;
    background: #fff;
}
.gg-btn-anexo {
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #cbd5e1;
    padding: 8px 11px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 0.88rem;
    font-weight: 700;
    margin: 0;
}
.gg-btn-enviar {
    background: #dc2626;
    color: #fff;
    border: none;
    padding: 9px 14px;
    border-radius: 8px;
    font-size: 0.85rem;
    font-weight: 700;
    cursor: pointer;
}
.gg-box-copiar {
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 8px;
    margin-top: 8px;
    font-family: monospace;
    font-size: 0.83em;
    white-space: pre-wrap;
}
.gg-btn-copiar {
    background: #0f172a;
    color: #fff;
    border: none;
    padding: 5px 10px;
    font-size: 0.76rem;
    font-weight: 600;
    border-radius: 5px;
    margin-top: 6px;
    cursor: pointer;
}
.gg-btn-nav {
    display: inline-block;
    background: #1e293b;
    color: #fff !important;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 0.8rem;
    font-weight: 600;
    text-decoration: none;
    margin: 6px 4px 0 0;
}
.gg-img-chat {
    max-width: 100%;
    max-height: 220px;
    border-radius: 6px;
    margin-top: 8px;
    border: 1px solid #cbd5e1;
    display: block;
}
</style>

<button id="gg-fab" onclick="toggleGG()" title="GG Assistente Corporativo">GG</button>

<div id="gg-janela">
    <div class="gg-topo">
        <div class="gg-topo-esq">
            <button type="button" class="gg-btn-burger" onclick="toggleMenuGG()" title="Menu de Funções">☰</button>
            <div class="gg-topo-info">
                <strong>GG Assistente G3</strong>
                <small><span class="gg-dot-online"></span> Inteligência Operacional</small>
            </div>
        </div>
        <button type="button" class="gg-fechar" onclick="toggleGG()">✕</button>

        <div class="gg-menu-drawer" id="gg-menu-drawer">
            <button type="button" class="gg-menu-item" onclick="acaoMenuGG('Como estão as vendas e o estoque hoje?')">Resumo Operacional de Hoje <span>Vendas e Fila</span></button>
            <button type="button" class="gg-menu-item" onclick="acaoMenuGG('Resumo completo das vendas do mês passado')">Relatório do Mês Passado <span>Ranking e Faturamento</span></button>
            <button type="button" class="gg-menu-item" onclick="acaoMenuGG('Quais motos temos disponíveis no estoque agora?')">Consultar Estoque de Motos <span>Disponíveis</span></button>
            <button type="button" class="gg-menu-item" onclick="acaoMenuGG('Como está a fila da oficina e o estoque de peças?')">Status da Oficina e Peças <span>OS e Alertas</span></button>
            <div class="gg-menu-div"></div>
            <button type="button" class="gg-menu-item" onclick="abrirSeletorImagemGG()">Restaurar Nitidez de Imagem <span>Foto, Print ou Doc</span></button>
            <button type="button" class="gg-menu-item" onclick="acaoMenuGG('limpar')">Limpar Memória do Chat <span>Nova Conversa</span></button>
        </div>
    </div>

    <div class="gg-mensagens" id="gg-mensagens">
        <div class="gg-msg gg-bot">
            <strong>GG Assistente Corporativo</strong><br>
            Pronto para operar. Use o menu <strong>☰</strong> acima para relatórios rápidos ou envie mensagens, prints de estoque e documentos abaixo.
        </div>
    </div>

    <div class="gg-preview-anexo" id="gg-preview-anexo">
        <span class="gg-preview-nome" id="gg-nome-anexo">Arquivo anexado</span>
        <button type="button" id="gg-btn-nitidez" class="gg-mini-btn" style="background:#0f172a; display:none;" onclick="deixarNitidaNoChat()">Deixar Nítida</button>
        <button type="button" id="gg-btn-baixar-chat" class="gg-mini-btn" style="background:#15803d; display:none;" onclick="baixarAnexoAtualGG()">Baixar</button>
        <button type="button" onclick="limparAnexoGG()" style="background:none; border:none; color:#dc2626; padding:0 4px; font-weight:bold; cursor:pointer;">✕</button>
    </div>

    <form class="gg-rodape" onsubmit="enviarMensagemGG(event)">
        <input type="file" id="gg-input-file" accept="image/*,.pdf" style="display:none;" onchange="selecionarAnexoGG(this)">
        <label for="gg-input-file" class="gg-btn-anexo" title="Anexar Arquivo">+</label>
        <input type="text" id="gg-input-texto" placeholder="Digite sua solicitação ou cole (Ctrl+V)..." autocomplete="off">
        <button type="submit" class="gg-btn-enviar" id="gg-btn-enviar">Enviar</button>
    </form>
</div>
<script>
let arquivoSelecionadoGG = null;
let blobNitidoAtualGG = null;

let ggSaudacaoExibida = false;

function toggleGG() {
    const j = document.getElementById('gg-janela');
    const abrindo = (j.style.display !== 'flex');
    j.style.display = abrindo ? 'flex' : 'none';

    if (abrindo) {
        if (!ggSaudacaoExibida) {
            ggSaudacaoExibida = true;
            const hora = new Date().getHours();
            const periodo = hora < 12 ? 'Bom dia' : (hora < 18 ? 'Boa tarde' : 'Boa noite');
            const setor = window.location.pathname.includes('loja') ? 'Loja de Motos' : 'Oficina e Peças';

            const area = document.getElementById('gg-mensagens');
            area.innerHTML = '<div class="gg-msg gg-bot">'
                + '<strong>' + periodo + '. Bem-vindo ao GG Assistente G3.</strong><br><br>'
                + 'Você está no módulo <strong>' + setor + '</strong>. Como posso auxiliar na operação agora?<br>'
                + '<span style="color:#64748b; font-size:0.82rem;">• Use o menu <strong>☰</strong> acima para relatórios rápidos ou envie prints e documentos abaixo.</span>'
                + '</div>';
        }
        document.getElementById('gg-input-texto').focus();
    } else {
        document.getElementById('gg-menu-drawer').style.display = 'none';
    }
}

function toggleMenuGG() {
    const m = document.getElementById('gg-menu-drawer');
    m.style.display = (m.style.display === 'flex') ? 'none' : 'flex';
}

function acaoMenuGG(comando) {
    document.getElementById('gg-menu-drawer').style.display = 'none';
    document.getElementById('gg-input-texto').value = comando;
    enviarMensagemGG(new Event('submit'));
}

function abrirSeletorImagemGG() {
    document.getElementById('gg-menu-drawer').style.display = 'none';
    document.getElementById('gg-input-file').click();
}

function prepararPreviewAnexo(file) {
    arquivoSelecionadoGG = file;
    blobNitidoAtualGG = null;
    const isImg = file.type && file.type.startsWith('image/');
    document.getElementById('gg-nome-anexo').textContent = (isImg ? 'Imagem: ' : 'PDF: ') + file.name;
    document.getElementById('gg-btn-nitidez').style.display = isImg ? 'inline-block' : 'none';
    document.getElementById('gg-btn-baixar-chat').style.display = 'none';
    document.getElementById('gg-preview-anexo').style.display = 'flex';
}

function selecionarAnexoGG(input) {
    if (input.files && input.files[0]) {
        prepararPreviewAnexo(input.files[0]);
    }
}

function limparAnexoGG() {
    arquivoSelecionadoGG = null;
    blobNitidoAtualGG = null;
    document.getElementById('gg-input-file').value = '';
    document.getElementById('gg-preview-anexo').style.display = 'none';
}

document.getElementById('gg-input-texto').addEventListener('paste', function(e) {
    const items = (e.clipboardData || e.originalEvent.clipboardData).items;
    for (let item of items) {
        if (item.type.indexOf('image') === 0) {
            const blob = item.getAsFile();
            const file = new File([blob], 'captura_g3_' + Date.now() + '.png', { type: blob.type });
            prepararPreviewAnexo(file);
        }
    }
});

function ggKernelGaussiano(raio) {
    const r = Math.max(1, Math.ceil(raio * 2));
    const sigma = Math.max(0.4, raio);
    const kernel = new Float32Array(r * 2 + 1);
    let soma = 0;
    for (let i = -r; i <= r; i++) {
        const v = Math.exp(-(i * i) / (2 * sigma * sigma));
        kernel[i + r] = v;
        soma += v;
    }
    for (let i = 0; i < kernel.length; i++) kernel[i] /= soma;
    return { kernel, r };
}

function ggAplicarBlur(src, w, h, kObj) {
    const { kernel, r } = kObj;
    const temp = new Float32Array(w * h);
    const dst = new Float32Array(w * h);
    for (let y = 0; y < h; y++) {
        const row = y * w;
        for (let x = 0; x < w; x++) {
            let acc = 0;
            for (let k = -r; k <= r; k++) {
                const xx = Math.min(w - 1, Math.max(0, x + k));
                acc += src[row + xx] * kernel[k + r];
            }
            temp[row + x] = acc;
        }
    }
    for (let x = 0; x < w; x++) {
        for (let y = 0; y < h; y++) {
            let acc = 0;
            for (let k = -r; k <= r; k++) {
                const yy = Math.min(h - 1, Math.max(0, y + k));
                acc += temp[yy * w + x] * kernel[k + r];
            }
            dst[y * w + x] = acc;
        }
    }
    return dst;
}
function ggDeconvolucaoRL(canal, w, h, raio, iteracoes) {
    const kObj = ggKernelGaussiano(raio);
    const n = w * h;
    let est = new Float32Array(canal);
    for (let it = 0; it < iteracoes; it++) {
        const borrada = ggAplicarBlur(est, w, h, kObj);
        const razao = new Float32Array(n);
        for (let i = 0; i < n; i++) razao[i] = canal[i] / (borrada[i] + 1e-4);
        const corr = ggAplicarBlur(razao, w, h, kObj);
        for (let i = 0; i < n; i++) est[i] = Math.min(255, Math.max(0, est[i] * corr[i]));
    }
    return est;
}

function ggPrepararCanvasSeguro(img, ampliar) {
    const maxOrig = 1600;
    const f0 = Math.min(1, maxOrig / Math.max(img.width, img.height));
    const w0 = Math.round(img.width * f0);
    const h0 = Math.round(img.height * f0);

    const cTmp = document.createElement('canvas');
    cTmp.width = w0;
    cTmp.height = h0;
    const ctx0 = cTmp.getContext('2d');
    ctx0.drawImage(img, 0, 0, w0, h0);

    const d0 = ctx0.getImageData(0, 0, w0, h0).data;
    let top = 0, bottom = h0 - 1;
    for (let y = 0; y < h0; y++) {
        let temCor = false;
        for (let x = 0; x < w0; x += 8) {
            const idx = (y * w0 + x) * 4;
            if (d0[idx] > 18 || d0[idx + 1] > 18 || d0[idx + 2] > 18) { temCor = true; break; }
        }
        if (temCor) { top = Math.max(0, y - 6); break; }
    }
    for (let y = h0 - 1; y > top; y--) {
        let temCor = false;
        for (let x = 0; x < w0; x += 8) {
            const idx = (y * w0 + x) * 4;
            if (d0[idx] > 18 || d0[idx + 1] > 18 || d0[idx + 2] > 18) { temCor = true; break; }
        }
        if (temCor) { bottom = Math.min(h0 - 1, y + 6); break; }
    }

    const cropH = Math.max(40, bottom - top + 1);
    const escala = ampliar ? Math.min(1.8, 2200 / Math.max(w0, cropH)) : 1;
    const w = Math.round(w0 * escala);
    const h = Math.round(cropH * escala);

    const canvas = document.createElement('canvas');
    canvas.width = w;
    canvas.height = h;
    const ctx = canvas.getContext('2d');
    ctx.imageSmoothingEnabled = true;
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(cTmp, 0, top, w0, cropH, 0, 0, w, h);
    return canvas;
}

async function deixarNitidaNoChat() {
    if (!arquivoSelecionadoGG || !arquivoSelecionadoGG.type.startsWith('image/')) return;

    const btn = document.getElementById('gg-btn-nitidez');
    btn.disabled = true;
    btn.textContent = 'Processando...';

    const img = new Image();
    img.src = URL.createObjectURL(arquivoSelecionadoGG);
    await new Promise(res => img.onload = res);

    setTimeout(() => {
        const canvas = ggPrepararCanvasSeguro(img, true);
        const w = canvas.width;
        const h = canvas.height;
        const ctx = canvas.getContext('2d');

        const imgData = ctx.getImageData(0, 0, w, h);
        const data = imgData.data;
        const n = w * h;

        let Y  = new Float32Array(n);
        let Cb = new Float32Array(n);
        let Cr = new Float32Array(n);

        for (let i = 0; i < n; i++) {
            const r = data[i * 4], g = data[i * 4 + 1], b = data[i * 4 + 2];
            Y[i]  =  0.299 * r + 0.587 * g + 0.114 * b;
            Cb[i] = -0.168736 * r - 0.331264 * g + 0.5 * b + 128;
            Cr[i] =  0.5 * r - 0.418688 * g - 0.081312 * b + 128;
        }

        const YOrig = new Float32Array(Y);
        Y = ggDeconvolucaoRL(Y, w, h, 1.25, 3);
        const kSharp = ggKernelGaussiano(0.85);
        const YBlur = ggAplicarBlur(Y, w, h, kSharp);
        const outData = new ImageData(w, h);
        const out = outData.data;

        for (let i = 0; i < n; i++) {
            const det = Y[i] - YBlur[i];
            const ganho = Math.abs(det) > 6 ? 0.9 : 0.12;
            let yF = (Y[i] + det * ganho - 128) * 1.12 + 128;
            yF = Math.min(YOrig[i] + 45, Math.max(YOrig[i] - 45, yF));

            const cb = Cb[i] - 128, cr = Cr[i] - 128;
            out[i * 4]     = Math.min(255, Math.max(0, yF + 1.402 * cr));
            out[i * 4 + 1] = Math.min(255, Math.max(0, yF - 0.344136 * cb - 0.714136 * cr));
            out[i * 4 + 2] = Math.min(255, Math.max(0, yF + 1.772 * cb));
            out[i * 4 + 3] = 255;
        }

        ctx.putImageData(outData, 0, 0);

        canvas.toBlob(blob => {
            blobNitidoAtualGG = blob;
            const nomeNovo = 'nitida_g3_' + Date.now() + '.jpg';
            arquivoSelecionadoGG = new File([blob], nomeNovo, { type: 'image/jpeg' });

            document.getElementById('gg-nome-anexo').textContent = 'Pronta: ' + nomeNovo;
            document.getElementById('gg-btn-baixar-chat').style.display = 'inline-block';
            btn.textContent = 'Concluído';
            btn.disabled = false;

            const urlPreview = URL.createObjectURL(blob);
            const area = document.getElementById('gg-mensagens');
            area.innerHTML += '<div class="gg-msg gg-bot">'
                + '<strong>Imagem restaurada (' + w + '×' + h + 'px)</strong><br>'
                + 'Cores originais preservadas. Clique em <strong>Enviar</strong> para leitura ou baixe abaixo.'
                + '<img src="' + urlPreview + '" class="gg-img-chat">'
                + '<button type="button" class="gg-btn-copiar" style="background:#15803d;" onclick="baixarAnexoAtualGG()">Baixar Alta Resolução</button>'
                + '</div>';
            area.scrollTop = area.scrollHeight;
        }, 'image/jpeg', 0.94);
    }, 30);
}

async function baixarAnexoAtualGG() {
    if (!blobNitidoAtualGG) return;
    const nomeArquivo = 'imagem_nitida_g3_' + Date.now() + '.jpg';
    const file = new File([blobNitidoAtualGG], nomeArquivo, { type: 'image/jpeg' });

    const isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
    if (isMobile && navigator.canShare && navigator.canShare({ files: [file] })) {
        try {
            await navigator.share({ files: [file], title: 'Imagem Nítida G3' });
            return;
        } catch (e) {}
    }

    const url = URL.createObjectURL(blobNitidoAtualGG);
    const a = document.createElement('a');
    a.href = url;
    a.download = nomeArquivo;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(() => URL.revokeObjectURL(url), 10000);
}

function formatarRespostaGG(texto) {
    let html = texto
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');

    html = html.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');

    html = html.replace(/\[COPIAR\]([\s\S]*?)\[\/COPIAR\]/g, function(_, conteudo) {
        const limpo = conteudo.trim();
        const idUnico = 'cop_' + Math.random().toString(36).substr(2, 7);
        return '<div class="gg-box-copiar" id="' + idUnico + '">' + limpo + '</div>'
             + '<button type="button" class="gg-btn-copiar" onclick="copiarTextoGG(\'' + idUnico + '\', this)">Copiar Dados</button>';
    });

    html = html.replace(/\[BOTAO:(.*?)\|(.*?)\]/g, function(_, label, url) {
        return '<a href="' + url.trim() + '" class="gg-btn-nav">' + label.trim() + '</a>';
    });

    html = html.replace(/\n/g, '<br>');
    return html;
}

function copiarTextoGG(idElemento, btn) {
    const texto = document.getElementById(idElemento).innerText;
    navigator.clipboard.writeText(texto).then(() => {
        const orig = btn.textContent;
        btn.textContent = 'Copiado';
        setTimeout(() => btn.textContent = orig, 2000);
    });
}

async function enviarMensagemGG(e) {
    e.preventDefault();
    const input = document.getElementById('gg-input-texto');
    const msg = input.value.trim();
    if (!msg && !arquivoSelecionadoGG) return;

    document.getElementById('gg-menu-drawer').style.display = 'none';
    const area = document.getElementById('gg-mensagens');
    const btn = document.getElementById('gg-btn-enviar');

    let textoUser = msg;
    if (arquivoSelecionadoGG) {
        textoUser = (msg ? msg + '<br>' : '') + '<small><em>Anexo: ' + arquivoSelecionadoGG.name + '</em></small>';
    }
    area.innerHTML += '<div class="gg-msg gg-user">' + textoUser + '</div>';

    let arquivoParaEnvio = arquivoSelecionadoGG;

    if (arquivoParaEnvio && arquivoParaEnvio.type && arquivoParaEnvio.type.startsWith('image/') && !blobNitidoAtualGG) {
        try {
            const imgTmp = new Image();
            imgTmp.src = URL.createObjectURL(arquivoParaEnvio);
            await new Promise(res => imgTmp.onload = res);
            const cAuto = ggPrepararCanvasSeguro(imgTmp, true);
            const blobAuto = await new Promise(res => cAuto.toBlob(res, 'image/jpeg', 0.92));
            if (blobAuto) {
                arquivoParaEnvio = new File([blobAuto], 'print_otimizado.jpg', { type: 'image/jpeg' });
            }
        } catch (errOpt) {}
    }

    const formData = new FormData();
    formData.append('mensagem', msg);
    formData.append('pagina', window.location.pathname + window.location.search);
    if (arquivoParaEnvio) {
        formData.append('anexo', arquivoParaEnvio);
    }

    input.value = '';
    limparAnexoGG();
    btn.disabled = true;
    btn.textContent = '...';

    const idLoading = 'load_' + Date.now();
    area.innerHTML += '<div class="gg-msg gg-bot" id="' + idLoading + '">Processando solicitação...</div>';
    area.scrollTop = area.scrollHeight;

    try {
        const res = await fetch('api_gg.php', { method: 'POST', body: formData });
        const rawText = await res.text();
        const elLoad = document.getElementById(idLoading);

        try {
            const json = JSON.parse(rawText);
            if (json.erro) {
                elLoad.innerHTML = 'Aviso: ' + json.erro;
            } else {
                elLoad.innerHTML = formatarRespostaGG(json.resposta);
            }
        } catch (parseErr) {
            const resumoErro = rawText.replace(/<[^>]*>/g, '').trim().substring(0, 180);
            elLoad.innerHTML = 'Erro de resposta do servidor: ' + (resumoErro || 'Arquivo excedeu o limite.');
        }
    } catch (err) {
        document.getElementById(idLoading).innerHTML = 'Falha de rede ao comunicar com o servidor.';
    } finally {
        btn.disabled = false;
        btn.textContent = 'Enviar';
        area.scrollTop = area.scrollHeight;
    }
}
</script>