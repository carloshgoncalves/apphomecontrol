(function () {
    const painel = document.querySelector('[data-extrato-itens]');

    if (!painel) {
        return;
    }

    document.addEventListener('submit', async function (event) {
        const form = event.target.closest('[data-validar-item]');

        if (!form) {
            return;
        }

        event.preventDefault();

        if (form.dataset.enviando === 'true') {
            return;
        }

        const botao = form.querySelector('button[type="submit"], button:not([type])');
        const linha = form.closest('[data-extrato-item]');
        const textoOriginal = botao.textContent;

        form.dataset.enviando = 'true';
        botao.disabled = true;
        botao.textContent = 'Validando...';

        try {
            const resposta = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const tipoConteudo = resposta.headers.get('content-type') || '';
            const dados = tipoConteudo.includes('application/json')
                ? await resposta.json()
                : { success: false, message: await resposta.text() };

            if (!resposta.ok || !dados.success) {
                throw new Error(dados.message || 'Nao foi possivel validar o item.');
            }

            linha.remove();

            const quantidadeValidada = document.querySelector('[data-validado-qtde]');
            const saldoValidado = document.querySelector('[data-validado-saldo]');

            quantidadeValidada.textContent = dados.totais.validado_qtde;
            saldoValidado.textContent = dados.totais.validado_saldo;
            saldoValidado.classList.toggle('positive', dados.totais.validado_saldo_positivo);
            saldoValidado.classList.toggle('negative', !dados.totais.validado_saldo_positivo);
        } catch (erro) {
            form.dataset.enviando = 'false';
            botao.disabled = false;
            botao.textContent = textoOriginal;
        }
    });
})();
