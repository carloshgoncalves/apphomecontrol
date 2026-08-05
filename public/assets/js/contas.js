document.addEventListener('DOMContentLoaded', () => {
    const banco = document.querySelector('[data-conta-banco]');
    const agencias = document.querySelector('[data-conta-agencias]');

    if (!banco || !agencias) return;

    const atualizarAgencias = () => {
        agencias.innerHTML = '';
        const opcoes = window.contaAgenciasPorBanco?.[banco.value] || [];

        opcoes.forEach((agencia) => {
            const option = document.createElement('option');
            option.value = agencia;
            agencias.append(option);
        });
    };

    banco.addEventListener('change', atualizarAgencias);
    atualizarAgencias();
});
