const botaoAtualizar = document.getElementById('atualizarFtp');
const botaoCopiarProducao = document.getElementById('copiarProducaoParaLocal');
const resultado = document.getElementById('resultado');
const csrfToken = document.getElementById('csrfToken');

async function executarAcao(botao, url, mensagem, dados = null) {
    botao.disabled = true;
    resultado.textContent = `${mensagem}\n`;

    try {
        const response = await fetch(url, { method: 'POST', body: dados });
        const reader = response.body.getReader();
        const decoder = new TextDecoder();

        while (true) {
            const { value, done } = await reader.read();
            if (done) {
                break;
            }

            resultado.textContent += decoder.decode(value, { stream: true });
            resultado.scrollTop = resultado.scrollHeight;
        }
    } catch (error) {
        resultado.textContent += `\n[ERROR] ${error.message}`;
    } finally {
        botao.disabled = false;
    }
}

if (botaoAtualizar && resultado) {
    botaoAtualizar.addEventListener('click', () => {
        const dados = new FormData();
        dados.append('csrf_token', csrfToken.value);
        executarAcao(botaoAtualizar, '../index.php?r=migrador/atualizarFtp.php', 'Iniciando atualizacao FTP...', dados);
    });
}

if (botaoCopiarProducao && resultado && csrfToken) {
    botaoCopiarProducao.addEventListener('click', () => {
        if (!confirm('Os dados locais do Home Control serao substituidos pelos dados de producao. Continuar?')) {
            return;
        }

        const dados = new FormData();
        dados.append('csrf_token', csrfToken.value);
        executarAcao(botaoCopiarProducao, '../index.php?r=migrador/copiarProducaoParaLocal.php', 'Copiando dados da producao para o banco local...', dados);
    });
}
