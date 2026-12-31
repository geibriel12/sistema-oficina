<!-- WIDGET FLUTUANTE GG ASSISTENTE -->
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
    bottom: 80px;
    right: 20px;
    width: 390px;
    max-width: calc(100vw - 24px);
    height: 560px;
    max-height: calc(100vh - 100px);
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
    padding: 14px 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.gg-topo-info strong { display: block; font-size: 1em; letter-spacing: 0.4px; }
.gg-topo-info small { color: #4ade80; font-size: 0.78em; }
.gg-fechar {
    background: transparent;
    color: #cbd5e1;
    font-size: 1.3em;
    padding: 2px 8px;
    margin: 0;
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
    padding: 6px 12px;
    font-size: 0.8em;
    display: none;
    justify-content: space-between;
    align-items: center;
    border-top: 1px solid #bfdbfe;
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
    padding: 9px 14px;
    border-radius: 20px;
    font-size: 0.88em;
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
    padding: 4px 10px;
    font-size: 0.78em;
    border-radius: 4px;
    margin-top: 6px;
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
</style>

<button id="gg-fab" onclick="toggleGG()" title="GG Assistente">GG</button>

<div id="gg-janela">
    <div class="gg-topo">
        <div class="gg-topo-info">
            <strong>🤖 GG Assistente — Recepção G3</strong>
            <small>● Online • Lê PDFs, Prints e Dados do Sistema</small>
        </div>
        <button class="gg-fechar" onclick="toggleGG()">✕</button>
    </div>

    <div class="gg-mensagens" id="gg-mensagens">
        <div class="gg-msg gg-bot">
            Olá! Sou o <strong>GG Assistente</strong>, seu recepcionista aqui no Sistema G3.<br><br>
            Como posso agilizar seu trabalho agora? Você pode me pedir números da loja/oficina, pedir para abrir uma tela ou <strong>me enviar/colar qualquer PDF ou print</strong> que eu leio e organizo para você copiar!
        </div>
    </div>

    <div class="gg-atalhos">
        <button type="button" class="gg-chip" onclick="enviarAtalhoGG('Como estão as vendas e o estoque hoje?')">📊 Resumo de hoje</button>
        <button type="button" class="gg-chip" onclick="enviarAtalhoGG('Quais motos temos disponíveis no estoque?')">🏍️ Motos disponíveis</button>
        <button type="button" class="gg-chip" onclick="enviarAtalhoGG('Quero lançar uma ordem de serviço na oficina')">🔧 Abrir OS Oficina</button>
        <button type="button" class="gg-chip" onclick="enviarAtalhoGG('Quero lançar uma venda de moto')">💰 Lançar Venda</button>
    </div>

    <div class="gg-preview-anexo" id="gg-preview-anexo">
        <span id="gg-nome-anexo">📎 arquivo.pdf</span>
        <button type="button" onclick="limparAnexoGG()" style="background:none; color:#dc2626; padding:0 4px; font-weight:bold;">✕</button>
    </div>

    <form class="gg-rodape" onsubmit="enviarMensagemGG(event)">
        <input type="file" id="gg-input-file" accept="image/*,.pdf" style="display:none;" onchange="selecionarAnexoGG(this)">
        <label for="gg-input-file" class="gg-btn-anexo" title="Anexar PDF ou Print">📎</label>
        <input type="text" id="gg-input-texto" placeholder="Pergunte ou cole (Ctrl+V) um print..." autocomplete="off">
        <button type="submit" class="gg-btn-enviar" id="gg-btn-enviar">Enviar</button>
    </form>
</div>
<script>
let arquivoSelecionadoGG = null;

function toggleGG() {
    const j = document.getElementById('gg-janela');
    j.style.display = (j.style.display === 'flex') ? 'none' : 'flex';
    if (j.style.display === 'flex') {
        document.getElementById('gg-input-texto').focus();
    }
}

function selecionarAnexoGG(input) {
    if (input.files && input.files[0]) {
        arquivoSelecionadoGG = input.files[0];
        document.getElementById('gg-nome-anexo').textContent = '📎 ' + arquivoSelecionadoGG.name;
        document.getElementById('gg-preview-anexo').style.display = 'flex';
    }
}

function limparAnexoGG() {
    arquivoSelecionadoGG = null;
    document.getElementById('gg-input-file').value = '';
    document.getElementById('gg-preview-anexo').style.display = 'none';
}

document.getElementById('gg-input-texto').addEventListener('paste', function(e) {
    const items = (e.clipboardData || e.originalEvent.clipboardData).items;
    for (let item of items) {
        if (item.type.indexOf('image') === 0) {
            const blob = item.getAsFile();
            arquivoSelecionadoGG = new File([blob], 'print_colado.png', { type: blob.type });
            document.getElementById('gg-nome-anexo').textContent = '🖼️ Print colado da tela';
            document.getElementById('gg-preview-anexo').style.display = 'flex';
        }
    }
});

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
        return `<div class="gg-box-copiar" id="${idUnico}">${limpo}</div>
                <button type="button" class="gg-btn-copiar" onclick="copiarTextoGG('${idUnico}', this)">📋 Copiar Dados</button>`;
    });

    html = html.replace(/\[BOTAO:(.*?)\|(.*?)\]/g, function(_, label, url) {
        return `<a href="${url.trim()}" class="gg-btn-nav">👉 ${label.trim()}</a>`;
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
    area.innerHTML += `<div class="gg-msg gg-user">${textoUser}</div>`;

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
    area.innerHTML += `<div class="gg-msg gg-bot" id="${idLoading}">⏳ Analisando...</div>`;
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