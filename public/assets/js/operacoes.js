document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-operacao-form]');
    if (!form) return;
    const nature = form.elements.natureza;
    const field = (name) => form.elements[name]?.closest('label');
    const toggle = (name, visible, required = false) => {
        const wrapper = field(name);
        if (!wrapper) return;
        wrapper.hidden = !visible;
        form.elements[name].required = visible && required;
    };
    const update = () => {
        const value = nature.value;
        const paired = ['transferencia', 'aplicacao', 'resgate', 'emprestimo', 'pagamento_emprestimo', 'pagamento_fatura'].includes(value);
        toggle('id_conta_destino', paired, paired);
        toggle('tipo', value === 'ajuste');
        toggle('id_categoria', ['receita', 'despesa', 'compra_cartao', 'pagamento_emprestimo'].includes(value));
        toggle('juros', value === 'pagamento_emprestimo');
        toggle('id_fatura', value === 'pagamento_fatura');
    };
    nature.addEventListener('change', update);
    update();
});
