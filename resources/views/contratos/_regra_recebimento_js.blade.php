<script>
    function formatarDataBr(isoDate) {
        if (!isoDate || !/^\d{4}-\d{2}-\d{2}$/.test(isoDate)) return '—';
        const [y, m, d] = isoDate.split('-');
        return `${d}/${m}/${y}`;
    }

    function obterMesAnoBr(isoDate) {
        if (!isoDate || !/^\d{4}-\d{2}-\d{2}$/.test(isoDate)) return '—';
        const [y, m] = isoDate.split('-');
        return `${m}/${y}`;
    }

    function atualizarRegraRecebimentoUI() {
        const wrapper = document.getElementById('wrapper-regra-recebimento');
        if (!wrapper) return;

        const modelo = document.getElementById('modelo_cobranca')?.value || 'mensal';
        const periodicidade = document.getElementById('periodicidade')?.value || 'mensal';
        const ocultaRegra = modelo === 'parcelado' || (modelo === 'por_visita' && periodicidade !== 'atendimento_unico');

        wrapper.classList.toggle('hidden', ocultaRegra);
        wrapper.querySelectorAll('select, input').forEach(el => {
            if (el.id !== 'reabrir_lancamento_pago') {
                el.disabled = ocultaRegra;
            }
        });

        if (ocultaRegra) {
            return;
        }

        const regra = document.getElementById('regra_recebimento')?.value || 'inicio_contrato';
        const wrapDias = document.getElementById('wrapper-prazo-recebimento-dias');
        const inputDias = document.getElementById('prazo_recebimento_dias');
        const wrapData = document.getElementById('wrapper-data-recebimento-prevista');
        const inputData = document.getElementById('data_recebimento_prevista');
        const wrapHint = document.getElementById('wrapper-hint-regra-recebimento');

        const usaDias = regra === 'dias_apos_inicio' || regra === 'dias_apos_termino';
        const usaData = regra === 'data_especifica';

        wrapDias?.classList.toggle('hidden', !usaDias);
        if (inputDias) {
            inputDias.required = usaDias;
            inputDias.disabled = !usaDias;
        }

        wrapData?.classList.toggle('hidden', !usaData);
        if (inputData) {
            inputData.required = usaData;
            inputData.disabled = !usaData;
            if (usaData && !inputData.value) {
                const dataFim = document.getElementById('data_fim')?.value;
                const dataInicio = document.getElementById('data_inicio')?.value;
                inputData.value = dataFim || dataInicio || '';
            }
        }

        if (wrapHint) {
            wrapHint.className = (usaDias || usaData)
                ? 'sm:col-span-1'
                : 'sm:col-span-2';
        }

        atualizarPreviewRecebimento();
    }

    function atualizarPreviewRecebimento() {
        const badge = document.getElementById('badge-preview-recebimento');
        const textoHint = document.getElementById('texto-hint-regra-recebimento');
        if (!badge || !textoHint) return;

        const regra = document.getElementById('regra_recebimento')?.value || 'inicio_contrato';
        const tipoVigencia = document.getElementById('tipo_vigencia')?.value || 'indeterminado';
        const dataInicio = document.getElementById('data_inicio')?.value || '';
        const dataFim = document.getElementById('data_fim')?.value || '';
        const diaPref = parseInt(document.getElementById('dia_preferencial')?.value || '0', 10);
        const dias = Math.max(0, parseInt(document.getElementById('prazo_recebimento_dias')?.value || '0', 10) || 0);
        const dataEsp = document.getElementById('data_recebimento_prevista')?.value || '';

        const hints = {
            inicio_contrato: 'Lança a receita no mês de início do contrato/ciclo (comportamento padrão).',
            termino_servico: 'Lança a receita apenas na data de término do serviço/contrato — ideal para serviços que começam em um mês e são pagos somente na conclusão.',
            dias_apos_inicio: 'Soma o prazo informado em dias à data inicial de cada ciclo ou do contrato.',
            dias_apos_termino: 'Soma o prazo informado em dias após a data de término do serviço/ciclo.',
            data_especifica: 'Fixa o vencimento e a competência exatamente na data escolhida (para contratos recorrentes, os ciclos seguintes seguem o mesmo dia nos meses subsequentes).'
        };

        let msgExtra = '';
        if ((regra === 'termino_servico' || regra === 'dias_apos_termino') && tipoVigencia !== 'determinado') {
            msgExtra = ' Atenção: selecione "Prazo Determinado" e informe a Data de Término na seção 2.';
        }
        textoHint.innerText = (hints[regra] || '') + msgExtra;

        let dataPrev = '';
        if (regra === 'inicio_contrato' && dataInicio) {
            const [y, m, d] = dataInicio.split('-').map(Number);
            const ultimoDia = new Date(y, m, 0).getDate();
            const diaAlvo = Math.min(diaPref > 0 ? diaPref : d, ultimoDia);
            dataPrev = `${y}-${String(m).padStart(2, '0')}-${String(diaAlvo).padStart(2, '0')}`;
        } else if (regra === 'termino_servico') {
            if (tipoVigencia === 'determinado' && dataFim) {
                dataPrev = dataFim;
            }
        } else if (regra === 'dias_apos_inicio' && dataInicio) {
            dataPrev = typeof adicionarDiasIso === 'function' ? adicionarDiasIso(dataInicio, dias) : dataInicio;
        } else if (regra === 'dias_apos_termino') {
            if (tipoVigencia === 'determinado' && dataFim) {
                dataPrev = typeof adicionarDiasIso === 'function' ? adicionarDiasIso(dataFim, dias) : dataFim;
            }
        } else if (regra === 'data_especifica') {
            dataPrev = dataEsp;
        }

        if (dataPrev) {
            badge.className = 'badge badge-info text-[11px] shrink-0 self-start';
            badge.innerText = `1º Recebimento: ${formatarDataBr(dataPrev)} (Comp. ${obterMesAnoBr(dataPrev)})`;
        } else {
            badge.className = 'badge badge-warning text-[11px] shrink-0 self-start';
            badge.innerText = 'Defina a data base para calcular';
        }
    }
</script>
