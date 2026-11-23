document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-extrato-form]');
    if (!form) return;

    const banco = form.querySelector('[data-extrato-banco]');
    const agencia = form.querySelector('[data-extrato-agencia]');
    const conta = form.querySelector('[data-extrato-conta]');
    const layout = form.querySelector('[data-extrato-layout]');
    const arquivo = form.querySelector('[data-extrato-arquivo]');
    const tipoDocumento = form.querySelector('[data-extrato-tipo-documento]');
    const faturaWrapper = form.querySelector('[data-extrato-fatura-wrapper]');
    const fatura = form.querySelector('[data-extrato-fatura]');
    const contas = window.extratoContas || [];
    const layoutsFatura = ['fatura_csv_v01', 'fatura_bb_ofx_v01'];
    const isFatura = () => tipoDocumento?.value === 'fatura';
    const layoutsDisponiveis = () => (window.extratoLayouts[banco.value] || []).filter((item) => isFatura() ? layoutsFatura.includes(item.codigo) : !layoutsFatura.includes(item.codigo));
    const atualizarFaturas = () => {
        if (!fatura) return;
        const contaId = conta.value;
        let primeira = '';
        [...fatura.options].forEach((option) => {
            if (!option.value) return;
            option.hidden = option.dataset.conta !== contaId;
            option.disabled = option.hidden;
            if (!option.hidden && !primeira) primeira = option.value;
        });
        if (!fatura.value || fatura.selectedOptions[0]?.hidden) fatura.value = primeira;
    };
    const selecionarLayoutPorArquivo = () => {
        const arquivoSelecionado = arquivo?.files?.[0];
        const extensao = arquivoSelecionado?.name.split('.').pop()?.toLowerCase();
        const layouts = layoutsDisponiveis();
        const layoutCompativel = layouts.find(item => item.extensoes.includes(extensao));

        layout.value = layoutCompativel?.codigo || '';
    };
    const preencherContas = () => {
        const agenciaSelecionada = agencia.value === '__sem_agencia__' ? '' : agencia.value;
        const contasDaAgencia = contas.filter(item => item.id_banco === Number(banco.value) && item.agencia === agenciaSelecionada && (!isFatura() || item.tipo === 'cartao_credito'));
        conta.innerHTML = '<option value="">Selecione a conta</option>';
        conta.disabled = !banco.value || !agencia.value;
        contasDaAgencia.forEach(item => {
            const option = document.createElement('option');
            option.value = item.id;
            option.textContent = item.nome;
            conta.append(option);
        });
        if (contasDaAgencia.length === 1) {
            conta.value = String(contasDaAgencia[0].id);
        }
        atualizarFaturas();
    };
    const preencherAgencias = () => {
        const agencias = [...new Set(contas.filter(item => item.id_banco === Number(banco.value) && (!isFatura() || item.tipo === 'cartao_credito')).map(item => item.agencia))];
        agencia.innerHTML = '<option value="">Selecione a agencia</option>';
        agencia.disabled = !banco.value || agencias.length === 0;
        agencias.forEach(item => {
            const option = document.createElement('option');
            option.value = item || '__sem_agencia__';
            option.textContent = item || 'Sem agencia cadastrada';
            agencia.append(option);
        });
        if (agencias.length === 1) {
            agencia.value = agencias[0] || '__sem_agencia__';
        }
        preencherContas();
    };
    const atualizar = () => {
        const bancoId = banco.value;
        layout.disabled = !bancoId;
        layout.innerHTML = '<option value="">Selecione o layout</option>';
        layoutsDisponiveis().forEach(item => {
            const option = document.createElement('option');
            option.value = item.codigo;
            option.textContent = item.nome;
            layout.append(option);
        });
        if (!layoutsDisponiveis().length) {
            layout.innerHTML = '<option value="">Nenhum layout disponivel</option>';
            layout.disabled = true;
        }
        selecionarLayoutPorArquivo();
        preencherAgencias();
    };
    banco.addEventListener('change', atualizar);
    agencia.addEventListener('change', preencherContas);
    conta.addEventListener('change', atualizarFaturas);
    arquivo.addEventListener('change', selecionarLayoutPorArquivo);
    tipoDocumento?.addEventListener('change', () => {
        const faturaAtiva = isFatura();
        faturaWrapper.hidden = !faturaAtiva;
        fatura.disabled = !faturaAtiva;
        fatura.required = faturaAtiva;
        atualizar();
    });
    form.addEventListener('submit', () => {
        if (agencia.value === '__sem_agencia__') agencia.value = '';
    });
    if (tipoDocumento) tipoDocumento.dispatchEvent(new Event('change'));

    document.querySelectorAll('[data-lote-dialog-open]').forEach((button) => {
        button.addEventListener('click', () => {
            document.getElementById(button.dataset.loteDialogOpen)?.showModal();
        });
    });

    document.querySelectorAll('[data-lote-edicao]').forEach((form) => {
        const loteBanco = form.querySelector('[data-lote-banco]');
        const loteAgencia = form.querySelector('[data-lote-agencia]');
        const loteConta = form.querySelector('[data-lote-conta]');

        const preencherContasLote = () => {
            const agenciaSelecionada = loteAgencia.value === '__sem_agencia__' ? '' : loteAgencia.value;
            const contasDaAgencia = contas.filter((item) => item.id_banco === Number(loteBanco.value) && item.agencia === agenciaSelecionada);
            loteConta.innerHTML = '';
            contasDaAgencia.forEach((item) => {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = item.nome;
                loteConta.append(option);
            });

            const contaAtual = loteConta.dataset.currentConta;
            if (contasDaAgencia.some((item) => String(item.id) === contaAtual)) {
                loteConta.value = contaAtual;
            } else if (contasDaAgencia.length === 1) {
                loteConta.value = String(contasDaAgencia[0].id);
            }
        };

        const preencherAgenciasLote = () => {
            const agencias = [...new Set(contas.filter((item) => item.id_banco === Number(loteBanco.value)).map((item) => item.agencia))];
            loteAgencia.innerHTML = '';
            agencias.forEach((item) => {
                const option = document.createElement('option');
                option.value = item || '__sem_agencia__';
                option.textContent = item || 'Sem agencia cadastrada';
                loteAgencia.append(option);
            });

            const agenciaAtual = loteAgencia.dataset.currentAgencia;
            if (agencias.includes(agenciaAtual)) {
                loteAgencia.value = agenciaAtual || '__sem_agencia__';
            } else if (agencias.length === 1) {
                loteAgencia.value = agencias[0] || '__sem_agencia__';
            }
            preencherContasLote();
        };

        loteBanco.addEventListener('change', () => {
            loteAgencia.dataset.currentAgencia = '';
            loteConta.dataset.currentConta = '';
            preencherAgenciasLote();
        });
        loteAgencia.addEventListener('change', () => {
            loteConta.dataset.currentConta = '';
            preencherContasLote();
        });
        form.addEventListener('submit', () => {
            if (loteAgencia.value === '__sem_agencia__') loteAgencia.value = '';
        });
        preencherAgenciasLote();
    });

    document.querySelectorAll('[data-lote-dialog-close]').forEach((button) => {
        button.addEventListener('click', () => button.closest('dialog')?.close());
    });
});
