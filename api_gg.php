<!-- WIDGET FLUTUANTE GG ASSISTENTE + MOTOR DE NITIDEZ INTEGRADO -->
<style>
#gg-fab {
    position: fixed;
    bottom: 18px;
    right: 18px;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    padding: 0;
    background: linear-gradient(135deg, #d90429, #9b001c);
    color: #fff;
    border: 2px solid #fff;
    font-weight: 900;
    font-size: 0.85em;
    letter-spacing: 0.5px;
    box-shadow: 0 6px 18px rgba(217, 4, 41, 0.45);
    cursor: pointer;
    z-index: 9998;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.2s;
}
#gg-fab:hover { transform: scale(1.08); }

#gg-janela {
    position: fixed;
    bottom: 72px;
    right: 18px;
    width: 390px;
    max-width: calc(100vw - 24px);
    height: 560px;
    max-height: calc(100vh - 95px);
    background: #ffffff;
    border-radius: 14px;
    box-shadow: 0 18px 45px rgba(0, 0, 0, 0.35);
    border-top: 4px solid #d90429;
    display: none;
    flex-direction: column;
    overflow: hidden;
    z-index: 9999;
}
.gg-topo {
    background: #16171a;
    color: #fff;
    padding: 13px 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.gg-topo-info strong { display: block; font-size: 0.98em; }
.gg-topo-info small { color: #4ade80; font-size: 0.76em; }
.gg-fechar {
    background: transparent;
    color: #cbd5e1;
    font-size: 1.3em;
    padding: 2px 8px;
    margin: 0;
    border: none;
    cursor: pointer;
}
.gg-mensagens {
    flex: 1;
    padding: 14px;
    overflow-y: auto;
    background: #f1f5f9;
    display: flex;
    flex-direction: column;
    gap: 10px;
    font-size: 0.9em;
}
.gg-msg {
    max-width: 88%;
    padding: 10px 13px;
    border-radius: 12px;
    line-height: 1.45;
    word-wrap: break-word;
}
.gg-bot {
    background: #ffffff;
    color: #1e293b;
    align-self: flex-start;
    border: 1px solid #e2e8f0;
    border-bottom-left-radius: 2px;
}
.gg-user {
    background: #d90429;
    color: #ffffff;
    align-self: flex-end;
    border-bottom-right-radius: 2px;
}
.gg-atalhos {
    display: flex;
    gap: 6px;
    padding: 8px 12px;
    background: #fff;
    border-top: 1px solid #e2e8f0;
    overflow-x: auto;
    white-space: nowrap;
}
.gg-chip {
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #cbd5e1;
    border-radius: 20px;
    padding: 5px 11px;
    font-size: 0.78em;
    font-weight: 600;
    cursor: pointer;
}
.gg-chip:hover { background: #e2e8f0; }

.gg-preview-anexo {
    background: #eff6ff;
    color: #1e40af;
    padding: 7px 10px;
    font-size: 0.8em;
    display: none;
    justify-content: space-between;
    align-items: center;
    gap: 6px;
    border-top: 1px solid #bfdbfe;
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
    padding: 4px 8px;
    font-size: 0.85em;
    font-weight: 700;
    cursor: pointer;
    color: #fff;
    white-space: nowrap;
}
.gg-rodape {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 10px;
    background: #fff;
    border-top: 1px solid #e2e8f0;
}
.gg-rodape input[type="text"] {
    flex: 1;
    margin: 0;
    padding: 9px 12px;
    border-radius: 20px;
    border: 1px solid #cbd5e1;
    font-size: 0.9em;
}
.gg-btn-anexo {
    background: #e2e8f0;
    color: #1e293b;
    padding: 9px 12px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 1em;
    margin: 0;
}
.gg-btn-enviar {
    background: #d90429;
    color: #fff;
    border: none;
    padding: 9px 14px;
    border-radius: 20px;
    font-size: 0.88em;
    font-weight: 700;
    cursor: pointer;
}
.gg-box-copiar {
    background: #f8fafc;
    border: 1px dashed #64748b;
    border-radius: 6px;
    padding: 8px;
    margin-top: 8px;
    font-family: monospace;
    font-size: 0.85em;
    white-space: pre-wrap;
}
.gg-btn-copiar {
    background: #0f172a;
    color: #fff;
    border: none;
    padding: 5px 10px;
    font-size: 0.78em;
    border-radius: 4px;
    margin-top: 6px;
    cursor: pointer;
}
.gg-btn-nav {
    display: inline-block;
    background: #2563eb;
    color: #fff !important;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 0.82em;
    font-weight: 700;
    text-decoration: none;
    margin: 6px 4px 0 0;
}
.gg-img-chat {
    max-width: 100%;
    max-height: 220px;
    border-radius: 8px;
    margin-top: 6px;
    border: 1px solid #cbd5e1;
    display: block;
}
</style>
<button id="gg-fab" onclick="toggleGG()" title="GG Assistente">GG</button>

<div id="gg-janela">
    <div class="gg-topo">
        <div class="gg-topo-info">
            <strong>🤖 GG Assistente — Recepção G3</strong>
            <small>● Online • Lê Dados, PDFs e Deixa Fotos Nítidas</small>
        </div>
        <button class="gg-fechar" onclick="toggleGG()">✕</button>
    </div>

    <div class="gg-mensagens" id="gg-mensagens">
        <div class="gg-msg gg-bot">
            Olá! Sou o <strong>GG Assistente</strong>.<br><br>
            • Pergunte vendas, meses passados ou estoque.<br>
            • Envie/cole (<strong>Ctrl+V</strong>) prints de motos para lançar no estoque.<br>
            • Anexe qualquer foto ou print embaçado e toque em <strong>✨ Deixar Nítida</strong> para restaurar e baixar em alta resolução!
        </div>
    </div>

    <div class="gg-atalhos">
        <button type="button" class="gg-chip" onclick="enviarAtalhoGG('Como estão as vendas e o estoque hoje?')">📊 Resumo de hoje</button>
        <button type="button" class="gg-chip" onclick="enviarAtalhoGG('Quais motos temos disponíveis no estoque?')">🏍️ Motos disponíveis</button>
        <button type="button" class="gg-chip" onclick="enviarAtalhoGG('Resumo das vendas do mês passado')">📅 Mês passado</button>
        <button type="button" class="gg-chip" onclick="document.getElementById('gg-input-file').click()">✨ Deixar Foto Nítida</button>
    </div>

    <div class="gg-preview-anexo" id="gg-preview-anexo">
        <span class="gg-preview-nome" id="gg-nome-anexo">📎 arquivo.pdf</span>
        <button type="button" id="gg-btn-nitidez" class="gg-mini-btn" style="background:#2563eb; display:none;" onclick="deixarNitidaNoChat()">✨ Deixar Nítida</button>
        <button type="button" id="gg-btn-baixar-chat" class="gg-mini-btn" style="background:#16a34a; display:none;" onclick="baixarAnexoAtualGG()">⬇️ Baixar</button>
        <button type="button" onclick="limparAnexoGG()" style="background:none; border:none; color:#dc2626; padding:0 4px; font-weight:bold; cursor:pointer;">✕</button>
    </div>

    <form class="gg-rodape" onsubmit="enviarMensagemGG(event)">
        <input type="file" id="gg-input-file" accept="image/*,.pdf" style="display:none;" onchange="selecionarAnexoGG(this)">
        <label for="gg-input-file" class="gg-btn-anexo" title="Anexar Foto, Print ou PDF">📎</label>
        <input type="text" id="gg-input-texto" placeholder="Pergunte ou cole (Ctrl+V) uma imagem..." autocomplete="off">
        <button type="submit" class="gg-btn-enviar" id="gg-btn-enviar">Enviar</button>
    </form>
</div>
<script>
let arquivoSelecionadoGG = null;
let blobNitidoAtualGG = null;

function toggleGG() {
    const j = document.getElementById('gg-janela');
    j.style.display = (j.style.display === 'flex') ? 'none' : 'flex';
    if (j.style.display === 'flex') {
        document.getElementById('gg-input-texto').focus();
    }
}

function prepararPreviewAnexo(file) {
    arquivoSelecionadoGG = file;
    blobNitidoAtualGG = null;
    const isImg = file.type && file.type.startsWith('image/');
    document.getElementById('gg-nome-anexo').textContent = (isImg ? '🖼️ ' : '📎 ') + file.name;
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
            const file = new File([blob], 'print_g3_' + Date.now() + '.png', { type: blob.type });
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
async function deixarNitidaNoChat() {
    if (!arquivoSelecionadoGG || !arquivoSelecionadoGG.type.startsWith('image/')) return;

    const btn = document.getElementById('gg-btn-nitidez');
    btn.disabled = true;
    btn.textContent = '⏳ Restaurando...';

    const img = new Image();
    img.src = URL.createObjectURL(arquivoSelecionadoGG);
    await new Promise(res => img.onload = res);

    setTimeout(() => {
        const escala = img.width < 1100 ? 2 : 1;
        const w = Math.min(3200, Math.round(img.width * escala));
        const h = Math.min(3200, Math.round(img.height * escala));

        const canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        const ctx = canvas.getContext('2d');
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(img, 0, 0, w, h);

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

        const kNoise = ggKernelGaussiano(0.6);
        const YSuave = ggAplicarBlur(Y, w, h, kNoise);
        for (let i = 0; i < n; i++) {
            const peso = Math.abs(Y[i] - YSuave[i]) < 15 ? 0.2 : 0.03;
            Y[i] = Y[i] * (1 - peso) + YSuave[i] * peso;
        }

        Y = ggDeconvolucaoRL(Y, w, h, escala === 2 ? 1.5 : 1.25, 4);

        const kSharp = ggKernelGaussiano(0.85);
        const YBlur = ggAplicarBlur(Y, w, h, kSharp);
        const outData = new ImageData(w, h);
        const out = outData.data;

        for (let i = 0; i < n; i++) {
            const det = Y[i] - YBlur[i];
            const ganho = Math.abs(det) > 6 ? 0.85 : 0.12;
            let yF = (Y[i] + det * ganho - 128) * 1.1 + 128;
            yF = Math.min(YOrig[i] + 42, Math.max(YOrig[i] - 42, yF));

            const cb = Cb[i] - 128, cr = Cr[i] - 128;
            out[i * 4]     = Math.min(255, Math.max(0, yF + 1.402 * cr));
            out[i * 4 + 1] = Math.min(255, Math.max(0, yF - 0.344136 * cb - 0.714136 * cr));
            out[i * 4 + 2] = Math.min(255, Math.max(0, yF + 1.772 * cb));
            out[i * 4 + 3] = data[i * 4 + 3];
        }

        ctx.putImageData(outData, 0, 0);

        canvas.toBlob(blob => {
            blobNitidoAtualGG = blob;
            const nomeNovo = 'nitida_g3_' + Date.now() + '.png';
            arquivoSelecionadoGG = new File([blob], nomeNovo, { type: 'image/png' });

            document.getElementById('gg-nome-anexo').textContent = '✨ ' + nomeNovo;
            document.getElementById('gg-btn-baixar-chat').style.display = 'inline-block';
            btn.textContent = '✅ Nítida!';
            btn.disabled = false;

            const urlPreview = URL.createObjectURL(blob);
            const area = document.getElementById('gg-mensagens');
            area.innerHTML += '<div class="gg-msg gg-bot">'
                + '✨ <strong>Imagem restaurada em alta precisão (' + w + '×' + h + 'px)!</strong><br>'
                + 'Cores originais preservadas. Você pode baixar agora ou clicar em <strong>Enviar</strong> para eu ler os dados dela.'
                + '<img src="' + urlPreview + '" class="gg-img-chat">'
                + '<button type="button" class="gg-btn-copiar" style="background:#16a34a;" onclick="baixarAnexoAtualGG()">⬇️ Baixar Imagem Nítida (Alta Res.)</button>'
                + '</div>';
            area.scrollTop = area.scrollHeight;
        }, 'image/png', 1.0);
    }, 30);
}

async function baixarAnexoAtualGG() {
    if (!blobNitidoAtualGG) return;
    const nomeArquivo = 'imagem_nitida_g3_' + Date.now() + '.png';
    const file = new File([blobNitidoAtualGG], nomeArquivo, { type: 'image/png' });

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

function enviarAtalhoGG(texto) {
    document.getElementById('gg-input-texto').value = texto;
    enviarMensagemGG(new Event('submit'));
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
             + '<button type="button" class="gg-btn-copiar" onclick="copiarTextoGG(\'' + idUnico + '\', this)">📋 Copiar Dados</button>';
    });

    html = html.replace(/\[BOTAO:(.*?)\|(.*?)\]/g, function(_, label, url) {
        return '<a href="' + url.trim() + '" class="gg-btn-nav">👉 ' + label.trim() + '</a>';
    });

    html = html.replace(/\n/g, '<br>');
    return html;
}

function copiarTextoGG(idElemento, btn) {
    const texto = document.getElementById(idElemento).innerText;
    navigator.clipboard.writeText(texto).then(() => {
        const orig = btn.textContent;
        btn.textContent = '✅ Copiado!';
        setTimeout(() => btn.textContent = orig, 2000);
    });
}

async function enviarMensagemGG(e) {
    e.preventDefault();
    const input = document.getElementById('gg-input-texto');
    const msg = input.value.trim();
    if (!msg && !arquivoSelecionadoGG) return;

    const area = document.getElementById('gg-mensagens');
    const btn = document.getElementById('gg-btn-enviar');

    let textoUser = msg;
    if (arquivoSelecionadoGG) {
        textoUser = (msg ? msg + '<br>' : '') + '<small>📎 <em>' + arquivoSelecionadoGG.name + '</em></small>';
    }
    area.innerHTML += '<div class="gg-msg gg-user">' + textoUser + '</div>';

    const formData = new FormData();
    formData.append('mensagem', msg);
    formData.append('pagina', window.location.pathname + window.location.search);
    if (arquivoSelecionadoGG) {
        formData.append('anexo', arquivoSelecionadoGG);
    }

    input.value = '';
    limparAnexoGG();
    btn.disabled = true;
    btn.textContent = '...';

    const idLoading = 'load_' + Date.now();
    area.innerHTML += '<div class="gg-msg gg-bot" id="' + idLoading + '">⏳ Analisando...</div>';
    area.scrollTop = area.scrollHeight;

    try {
        const res = await fetch('api_gg.php', { method: 'POST', body: formData });
        const json = await res.json();
        const elLoad = document.getElementById(idLoading);

        if (json.erro) {
            elLoad.innerHTML = '⚠️ ' + json.erro;
        } else {
            elLoad.innerHTML = formatarRespostaGG(json.resposta);
        }
    } catch (err) {
        document.getElementById(idLoading).innerHTML = '⚠️ Erro de comunicação com o servidor.';
    } finally {
        btn.disabled = false;
        btn.textContent = 'Enviar';
        area.scrollTop = area.scrollHeight;
    }
}
</script>