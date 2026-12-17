# SPEC.md — Especificação Funcional e Técnica: ERP Alaris

Documento de especificação técnica e de requisitos do **ERP Alaris** (anteriormente Biosp) — plataforma integrada de gestão operacional e financeira para empresas de controle de pragas urbanas, saúde ambiental, dedetização e serviços de higienização.

---

## 1. Visão Geral do Produto

### 1.1. Objetivo
Centralizar e automatizar a operação de ponta a ponta da empresa **Alaris Service**:
- **Ciclo Comercial e Funil de Clientes**: Captação, canais de aquisição, prospecção ativa e follow-up automatizado integrado à agenda.
- **Gestão Operacional de Campo**: Emissão de Ordens de Serviço (OS), rastreamento de equipamentos em comodato (porta-iscas), rotinas de reposição preventiva e atendimento técnico.
- **Engenharia de Estoque e Conversão Fracionada**: Suporte a produtos líquidos, pós e sólidos, com cálculo proporcional exato de custo por dose/fração aplicada.
- **Agenda Geral Unificada**: Ponto focal para o setor de atendimento e comercial, sincronizando visitas técnicas, follow-ups de prospecção e rotinas de manutenção de comodato.
- **Orçamentos e Propostas com Proteção de Margem**: Emissão de propostas limpas para o cliente (apenas serviço e valor final, sem exposição de dosagens, custos de produtos ou diárias).
- **Controladoria Financeira e Formação de Preço**: Composição de custo por visita (produtos + diária/mão de obra + deslocamento + impostos), opção de Nota Fiscal com alíquota parametrizável, fluxo de caixa e relatório gerencial de Lucro Bruto.
- **Perfis de Acesso Segregados**: Separação clara entre Gestor/Administrador e Técnicos de Campo.

### 1.2. Perfis de Usuário (ACL)
1. **Administrador / Gestor Operacional (`admin`)**:
   - Acesso irrestrito a configurações fiscais, margens de lucro, relatórios gerenciais, fluxo de caixa, catálogo de produtos e custos unitários.
   - Gerenciamento de acessos e criação de credenciais de usuários e técnicos.
2. **Técnico de Campo (`tecnico`)**:
   - Acesso estritamente restrito via login individual.
   - Visualização focada na sua própria escala de agendamentos e ordens de serviço designadas.
   - Lançamento de dados técnicos de execução (área tratada, produtos aplicados, doses, equipamentos instalados).
   - **Bloqueio total de visibilidade e sigilo comercial**:
     - Não visualiza relatórios financeiros da empresa, fluxo de caixa, custos de compra de insumos, margens de lucro ou taxas tributárias.
     - Botão e rota de *"Proposta Comercial (Sigilosa)"* estritamente ocultos e bloqueados (`abort(403)`).
     - Alerta de faturamento a receber no modal de finalização de OS rápida exibido exclusivamente para administradores.

---

## 2. Arquitetura de Informação e Módulos

### 2.1. Módulo de Autenticação, Perfis e Segurança
- **Controle de Acesso Baseado em Papéis (RBAC)**: Usuários possuem a coluna `role` (`admin` ou `tecnico`) e opcionalmente uma chave estrangeira `tecnico_id` vinculando ao registro operacional.
- **Auto-Provisionamento de Emergência**:
  - Se a tabela `users` estiver vazia na tela de login, provisiona o administrador padrão: `admin@alaris.com` / `12345678`.
- **Gestão de Usuários**: Aba de Configurações/Perfil permite a criação e manutenção de logins para cada técnico com definição de status ativo/inativo.
- **Políticas de Acesso (Policies/Gates)**:
  - Rotas financeiras (`/financeiro/*`, `/relatorios/*`, `/configuracoes/*`) são protegidas por middleware restrito ao papel `admin`.
  - Técnicos enxergam apenas visitas onde `visitas.tecnico_id == auth()->user()->tecnico_id`.

### 2.2. Módulo de Clientes e Gestão de Prospecção
- **Dados Cadastrais Principais**: Nome/Razão Social, Documento (CPF/CNPJ), E-mail, Telefone/WhatsApp, Endereço completo, Cidade, Estado (UF obrigatória) e Observações de acesso.
- **Canal de Origem / Aquisição (`origem`)**:
  - Identificação de onde o lead veio: `Trafego Pago`, `Indicacao`, `Prospeccao Ativa`, `Redes Sociais`, `Site/Organico`, `Parceria`, `Outros`.
- **Desacoplamento da Periodicidade de Atendimento**:
  - A periodicidade de atendimento foi desacoplada do cadastro de clientes e transferida integralmente para o novo módulo de **Contratos**.
  - A coluna legada `periodicidade` é mantida no banco para compatibilidade histórica, mas removida dos formulários de criação e edição de clientes.
  - Um cliente pode existir sem contratos ou possuir múltiplos contratos vigentes, cada um com condições comerciais, vigências e periodicidades independentes.
- **Funil de Prospecção e Status (`status_prospeccao`)**:
  - `ativo`: Cliente com serviços vigentes ou contratos recorrentes.
  - `em_negociacao`: Proposta enviada aguardando aceite.
  - `prospeccao`: Em fase de qualificação ou sondagem inicial.
  - `retornar_3_meses`: Cliente não fechou de imediato; agendar contato em 90 dias.
  - `contrato_concorrente`: Cliente com contrato ativo em outra empresa; data prevista de encerramento registrada para abordagem estratégica.
  - `inativo`: Cliente cancelado ou sem movimentação.
- **Data de Follow-up (`data_followup`)**:
  - Quando preenchida (ex.: nos casos de retorno futuro ou vencimento do concorrente), injeta automaticamente uma entrada de lembrete na **Agenda Geral Unificada**.
- **Dossiê do Cliente (`clientes.show`)**:
  - Painel com histórico completo: botão de ação direta "+ Novo Contrato", seção dedicada de **Contratos de Prestação de Serviços** com status badges e visualização de itens, visitas realizadas, equipamentos em comodato ativos e histórico de orçamentos.
- **Filtros da Listagem (`clientes.index`)**:
  - Busca textual (nome, CPF/CNPJ, telefone, cidade), filtro por `status_prospeccao` e filtro por `origem`, com botão de limpeza rápida de filtros.

### 2.3. Módulo de Contratos e Reestruturação do Fluxo de Atendimento
- **Novo Fluxo Operacional**:
  $$\text{Cliente} \longrightarrow \text{Contrato} \longrightarrow \text{Visitas Agendadas} \longrightarrow \text{Ordem de Serviço (OS)}$$
- **Identificação do Contrato**:
  - `numero`: Código único sequencial anual (ex.: `CTR-2026-0001`).
  - `cliente_id`: Cliente contratante vinculado.
  - `data_inicio`: Início da vigência do contrato.
  - `data_fim`: Término da vigência (opcional para prazo indeterminado).
  - `tipo_vigencia`: `determinado` ou `indeterminado`.
  - `permite_renovacao`: Booleano para renovação contratual.
- **Situações do Contrato (Máquina de Estados)**:
  - `rascunho`: Contrato em elaboração, sem geração de visitas na agenda.
  - `ativo`: Contrato vigente com visitas agendadas automaticamente.
  - `suspenso`: Temporariamente interrompido; cancela visitas futuras pendentes e libera estoque.
  - `encerrado`: Finalizado formalmente; visitas concluídas permanecem intactas no histórico.
  - `cancelado`: Cancelado; expurga/cancela agendamentos futuros sem afetar histórico executado.
  - `expirado`: Contrato determinado cuja vigência chegou ao fim.
- **Periodicidade e Frequência de Atendimento**:
  - Frequências suportadas: `atendimento_unico`, `semanal`, `quinzenal`, `mensal`, `bimestral`, `trimestral`, `semestral`, `anual`, `personalizado`.
  - Parâmetros de cálculo: `dia_preferencial` (1 a 31), `dia_semana` (0=Domingo a 6=Sábado), `intervalo_dias` (para periodicidade personalizada).
  - **Tratamento de Datas Inexistentes**: Em meses curtos (ex.: 28/29 de Fevereiro, 30 de Abril/Junho/Setembro/Novembro) para contratos configurados no dia 31, o sistema ajusta automaticamente para o último dia válido do mês (`min($diaPreferencial, $mesRef->daysInMonth)`), prevenindo exceções e perdas de agendamento.
- **Itens do Contrato (`contrato_itens`)**:
  - Composição multiproduto/serviço: `tipo_servico` (`controle_pragas`, `limpeza`), `descricao_servico`, `quantidade`, `valor_unitario` e `valor_total`.
  - O valor total do contrato espelha a soma dos itens deduzida de eventuais descontos.
- **Insumos Químicos e Defensivos Planejados (`contrato_produto`)**:
  - Tabela pivot contendo `contrato_id`, `produto_id`, `quantidade` (dose planejada por atendimento) e `custo_proporcional` (custo proporcional calculado por visita).
  - Cálculo automático por visita com base no `fator_conversao` e custo base do produto: $\text{custo} = (\text{dose} / \text{fator\_conversao}) \times \text{preco\_custo\_unitario}$.
  - Integração aos métodos do modelo: `custoInsumosPrevistoPorVisita()` e `custoOperacionalPrevisto()`, compondo a margem de contribuição prevista no contrato.
  - **Despacho Inteligente na O.S. (`visitas.create`)**: Ao emitir uma nova Ordem de Serviço a partir do contrato, os insumos planejados são automaticamente pré-carregados na tela de despacho, otimizando o tempo da operação.
  - **Sigilo no PDF Oficial**: Em conformidade com a Regra de Ouro, exibe apenas os nomes técnicos/comerciais dos defensivos autorizados no escopo de metodologia técnica, ocultando estritamente doses em mL/g, preços de custo de compra e margens internas.
- **Lixeira de Propostas e Contratos (`SoftDeletes`)**:
  - Implementação com coluna `deleted_at` no modelo `Contrato`.
  - Rotas dedicadas: `contratos.lixeira` (`GET /contratos/lixeira`), `contratos.restaurar` (`POST /contratos/{id}/restaurar`), `contratos.force-delete` (`DELETE /contratos/{id}/force-delete`) e `contratos.esvaziar-lixeira` (`POST /contratos/esvaziar-lixeira`).
  - **Invariante de Proteção Contábil**: Bloqueio compulsório de envio à lixeira ou exclusão definitiva para contratos que possuam ordens de serviço executadas ou em andamento (`STATUS_CONCLUIDA`, `STATUS_EM_ANDAMENTO`). Para esses casos, o gestor deve utilizar o Encerramento ou Cancelamento para preservar a rastreabilidade contábil.
  - Registros na lixeira preservam integralmente seus itens, comodatos e pivot de produtos, permitindo restauração fiel.
  - Rota de detalhes com `withTrashed(['show'])` para auditoria do registro na lixeira com badge `Na Lixeira` e botões de ação direta.
- **Informações Comerciais**:
  - `valor_total`, `desconto`, `modelo_cobranca` (`por_visita`, `mensal_fixo`, `anual`), `condicoes_pagamento` e `observacoes_comerciais`.
- **Projeção Dinâmica na Agenda e Emissão de O.S. sob Demanda (Opção A)**:
  - Ao ativar ou criar um contrato, o sistema **não insere dezenas de O.S. vazias no banco de dados**.
  - A **Agenda Geral** projeta dinamicamente os atendimentos previstos para o período visualizado em memória a partir da periodicidade e vigência contratual.
  - O gestor despacha a equipe clicando no evento da Agenda ou no botão **"+ Emitir Ordem de Serviço"** no contrato, definindo o técnico de campo responsável e o horário exato.
  - Ao emitir a O.S., nasce a `Visita` real e a Agenda passa a exibir o evento com o técnico alocado, eliminando duplicações de forma idempotente.
- **Regra de Faturamento da O.S. Vinculada a Contratos (Incluso no Contrato)**:
  - **Mensalidade Fixa (`mensal`, `fixo_anual`, `fechamento_periodo`)**: As O.S. de atendimento têm por padrão o `valor_cobrado = 0,00` exibindo o badge **"Incluso no Contrato"**. A receita pertence à fatura/mensalidade do contrato, impedindo a duplicação indevida de faturamento no Fluxo de Caixa e no DRE a cada atendimento. O campo permanece editável caso haja cobrança de serviços avulsos excedentes fora do escopo.
  - **Por Visita Executada (`por_visita`)**: O `valor_cobrado` da O.S. é pré-preenchido com o valor unitário da visita pactuado no contrato, faturando cada atendimento individualmente no caixa após a conclusão.
- **Alterações Contratuais & Sincronização**:
  - Edição de vigência ou periodicidade reflete imediatamente na Agenda Geral sem sobrecarga no banco.
  - Suspensão ou cancelamento cessa as projeções na Agenda e expurga/cancela com segurança eventuais O.S. agendadas futuras em aberto, preservando atendimentos já executados.

### 2.3. Módulo Técnico: Gestão de Equipamentos, Comodato e O.S.
- **Catálogo & Gestão de Equipamentos (`equipamentos`)**:
  - Cadastro de ativos físicos do patrimônio da empresa (ex.: *Porta-Iscas Túnel*, *Armadilha Luminosa 30W*, *Pulverizador Manual/Motorizado*, *Atomizador Costal*).
  - **Categorias Dinâmicas (`categoria_equipamentos`)**:
    - Gerenciamento direto através do botão "Categorias" no cabeçalho do módulo, abrindo modal interativo.
    - Listagem das categorias cadastradas com contador de equipamentos vinculados.
    - Adição instantânea de novas categorias sem necessidade de recarregar a página.
    - Exclusão permitida apenas para categorias sem equipamentos vinculados.
  - Controle de estoque duplo:
    - **Quantidade Total (`quantidade_total`)**: Estoque patrimonial total adquirido.
    - **Quantidade Disponível (`quantidade_disponivel`)**: Saldo pronto no almoxarifado/depósito para novas alocações.
  - Indicadores no topo do módulo: Total de Modelos, Estoque Físico Total, Quantidade em Comodato (instalados em clientes) e Saldo Disponível para novas alocações.
  - Bloqueio de exclusão quando o equipamento possui contratos de comodato ativos vinculados.
- **Gestão de Comodato (`equipamentos_comodato`)**:
  - Alocação de ativos no endereço do cliente com vínculo obrigatório ou opcional ao catálogo de `equipamentos`.
  - **Validação de Saldo Disponível**: Na criação de um novo comodato, o sistema lista os equipamentos ativos disponíveis e valida tanto no frontend (UX em tempo real com `max` e aviso visual) quanto no backend (`ValidationException`) se a quantidade solicitada não excede a `quantidade_disponivel`.
  - **Baixa e Restituição Atômica no Estoque (`DB::transaction`)**:
    - Ao cadastrar um comodato, a quantidade é deduzida de `quantidade_disponivel`.
    - Ao atualizar a quantidade ou trocar o equipamento do comodato, os saldos são recalculados e ajustados.
    - Ao excluir um comodato, o saldo é restituído integralmente para `quantidade_disponivel`.
  - Vínculo direto ao insumo químico do estoque: Cada equipamento possui um `produto_id` associado (ex.: *Raticida Bloco Parafinado 20g* associado ao *Porta-Iscas*).
  - **Periodicidade de Reposição (`periodicidade_dias`)**: Campo editável que define a frequência de inspeção e substituição das iscas (ex.: a cada 15 dias, a cada 30 dias).
  - Cálculo automático da **Próxima Reposição**: Data da última troca + periodicidade em dias, gerando alerta de reabastecimento na agenda.
- **Ordem de Serviço (OS Operacional)**:
  - Documento de execução para a equipe de campo contendo:
    - Identificação do Cliente, endereço e contatos.
    - Tipo de Serviço: Implantação de Comodato, Manutenção/Reposição de Equipamentos ou Tratamento Químico Geral.
    - Relação de equipamentos a revisar/instalar.
    - **Carga de Produtos**: Quantidade exata de insumos que o técnico deve retirar do estoque e levar para o serviço.

### 2.4. Módulo de Produtos, Estoque e Conversão Fracionada
- **Naturezas e Unidades de Medida**:
  - **Líquidos**: Compra/Armazenamento em Litros (`L`), aplicação dosada em Mililitros (`mL`).
  - **Pós / Sólidos**: Compra/Armazenamento em Quilos (`Kg`), aplicação dosada em Gramas (`g`).
  - **Unidades / Peças**: Peças (`Un`), Frascos, Blocos, Sachês.
- **Seletores Padronizados com `<optgroup>`s**:
  - Os campos de "Unidade Estoque" (`unidade_armazenamento`) e "Unidade Dose" (`unidade_aplicacao`) utilizam elementos `<select>` com agrupamentos por natureza para evitar digitação inconsistente.
  - O sistema calcula e preenche automaticamente o **Fator de Conversão** (`fator_conversao`) com base na combinação selecionada (ex.: Litro -> mL = 1000; Kg -> g = 1000; Un -> Un = 1).
- **Cálculo de Custo Proporcional**:
  - Cada produto armazena seu custo de aquisição por unidade base (`preco_custo_unitario`).
  - A aplicação em campo registra a quantidade na unidade de dose (`mL` ou `g`).
  - O sistema converte automaticamente a dose para a unidade fracionária e calcula o custo consumido:
    $$\text{Custo da Aplicação} = \frac{\text{Dose Utilizada em mL}}{\text{Volume Base em mL}} \times \text{Preço de Custo Base}$$
    *(Exemplo: Frasco de 1.000 mL com custo de R$ 150,00 -> dose de 20 mL gera custo proporcional de R$ 3,00).*
- **Controle de Ponto de Pedido**:
  - Alerta automático quando `quantidade_estoque <= estoque_minimo`.

### 2.5. Módulo de Visitas, Categorização e Agenda Geral Unificada
- **Categorização da Visita (`tipo_visita`)**:
  - `comercial`: Visita de avaliação, vistoria técnica inicial ou apresentação comercial.
  - `tecnica`: Inspeção diagnóstica ou suporte especializado.
  - `demonstracao`: Aplicação teste em cliente estratégico.
  - `execucao`: Execução padrão do serviço contratado.
- **Tipos de Serviço (`tipo_servico`)**:
  - `controle_pragas`: Foco central (Desinsetização, Desratização, Descupinização, Manejo de Pragas).
  - `limpeza`: Higienização, sanitização de ambientes, limpeza de caixas d'água e reservatórios (estruturado para expansão de linha de serviços).
- **Agenda Geral Unificada (`/agendamentos`)**:
  - Visão consolidada em lista/calendário mensal integrando três fontes de eventos:
    1. **Visitas e Ordens de Serviço**: Ordens de serviço e visitas cadastradas com status real (Agendada, Em andamento, Concluída).
       - **Regra de Visibilidade para OS de Comodato**: Se o usuário logado for **Administrador**, ele não visualiza OSs vinculadas a Comodatos (`comodato_id != null`) separadamente na agenda, pois o próprio card do Evento de Comodato agrega e exibe as ordens de serviço geradas. Usuários com perfil **Técnico** visualizam normalmente as OSs atribuídas a si.
    2. **Manutenção e Reposição de Comodato com Projeção Recorrente**: Projeção dinâmica de todos os ciclos de reposição dentro do mês selecionado com base em `data_proxima_reposicao` e `periodicidade_dias` (ex.: comodato com ciclo de 15 dias exibe tanto a âncora original quanto as recorrências subsequentes do mês com o badge `Previsto (Recorrente)`).
    3. **Visitas Contratuais Recorrentes de Clientes Ativos**: Projeção automática de visitas para clientes com periodicidade contratual (`quinzenal`, `mensal`, `bimestral`, `trimestral`, `semestral`, `anual`) quando ainda não há OS física criada para aquele ciclo, com botão direto `Agendar OS` que pré-preenche o cliente e a data estimada. Ao criar a OS real, o item projetado é substituído imediatamente pela OS física correspondente.
    4. **Follow-ups de Prospecção**: Clientes com retorno agendado (ex.: "Retornar em 3 meses", "Vencimento contrato concorrente").
- **Precedência Operacional na Listagem de Visitas & OS (`/visitas`)**:
  - Ordens de serviço e atendimentos com status `agendada` e `em_andamento` possuem ordenação prioritária no topo da listagem de visitas, independentemente da data agendada, garantindo visibilidade imediata das pendências operacionais críticas da equipe.
- **Filtros e Ações da Agenda**:
  - Filtro por mês/ano, categoria de evento (Todos, Visitas, Comodatos, Follow-ups) e técnico responsável.
  - Botão de remoção individual de eventos e agendamento rápido de recorrências.

### 2.6. Módulo de Orçamentos e Propostas (Visão do Cliente)
- **Regra de Ouro — Sigilo de Custos Internos**:
  - Ao gerar a proposta impressa, PDF ou tela de visualização do cliente:
    - **Exibição Permitida**: Descrição do Serviço, Área/Metragem tratada, Garantia técnica, Condições de pagamento e **Valor Final**.
    - **Ocultação Mandatória**: Quantidades exatas de mL ou gramas aplicados, nomes técnicos de defensivos se configurado em sigilo, custos proporcionais de insumos, valor da diária do técnico, custos de transporte e margem de lucro.
  - Os custos internos ficam disponíveis exclusivamente no painel administrativo para os usuários com papel `admin`.

### 2.7. Módulo Financeiro, Formação de Preço, DRE e Fluxo de Caixa
- **Formação de Preço da Visita / OS**:
  - A visita possui uma estrutura detalhada de custos diretos operacionais:
    - **Custo de Produtos**: Somatório automático do custo proporcional de todos os defensivos aplicados.
    - **Mão de Obra / Diária do Técnico**: Remuneração da diária técnica padrão ou personalizada por visita (garantida inclusive quando a OS é aberta a partir de um comodato).
    - **Deslocamento / Transporte (`custo_deslocamento`)**: Custo com combustível, pedágio ou taxa de transporte da equipe.
    - **Gastos Adicionais (`gastos_adicionais`)**: Despesas imprevistas ocorridas na execução de campo (ex.: compra de conectores extras, estacionamento) com justificativa (`motivo_gastos_adicionais`).
    - **Subtotal de Custos Operacionais**:
      $$\text{Custo Operacional} = \text{Produtos} + \text{Mão de Obra} + \text{Deslocamento} + \text{Gastos Adicionais}$$
- **Impostos e Alíquota de Nota Fiscal**:
  - Campo booleano: `exige_nota_fiscal` (`true`/`false`).
  - Se marcado como `true`, o sistema aplica o acréscimo percentual configurável de impostos (ex.: 12% a 14%):
    $$\text{Valor do Imposto} = \text{Valor Bruto} \times \frac{\text{Acréscimo Imposto \%}}{100}$$
  - Parâmetros tributários gerenciáveis na tela de **Configurações Financeiras**.
  - *Nota*: Nesta fase, o sistema não realiza emissão de NFS-e junto à prefeitura/SEFAZ; a rotina é estritamente de controle gerencial e cálculo de margens.
- **Margem e Lucro Bruto por Visita**:
  $$\text{Lucro Bruto da OS} = \text{Valor Cobrado} - (\text{Custo Operacional} + \text{Impostos})$$
- **Tratamento de Contratos sob Preço Fechado / Mensalidade Fixa (Centro de Custos)**:
  - **Unicidade de Receita e Centralização Tributária**: O valor fechado em contrato é global e único. Todos os tributos (alíquota da NFS-e), custos com diárias, logística de deslocamento, defensivos aplicados e gastos extras são absorvidos e debitados da verba do contrato.
  - **Comportamento da Ordem de Serviço (OS)**:
    - Ao abrir ou editar uma OS vinculada a contrato de valor fixado (`mensal`, `fixo_anual`, `fechamento_periodo`), o campo `valor_cobrado` permanece travado em `0,00` com badge visual `Incluso no Contrato`.
    - O checkbox avulso de "Exige Nota Fiscal?" é substituído por um aviso informativo indicando que os tributos são retidos centralizadamente no contrato.
    - O painel em tempo real da OS exibe os custos operacionais do atendimento, identifica a tributação como `Incluso no Contrato` e classifica o resultado como `Atendimento Coberto / Deduzido do Contrato`, eliminando falsos indicadores de prejuízo vermelho.
    - No backend, a OS não gera lançamento de receita de faturamento duplicado no Caixa, mas preserva integralmente a despesa de diária técnica e gastos extras no Contas a Pagar para remunerar os prestadores.
  - **Consolidação Contábil e DRE**:
    - O Relatório de Lucro Bruto (`/financeiro/relatorios` e PDF) apura a receita mensal e os impostos dos contratos ativos paralelamente aos serviços avulsos, confrontando-os com o custo operacional total das OSs executadas.
    - Card executivo e tabela dedicada apresentam a verba líquida e o saldo em tempo real de cada contrato no período analisado:
      $$\text{Saldo da Verba do Contrato} = (\text{Valor Contratual} - \text{Imposto NFS-e}) - \sum \text{Custo das OSs executadas no mês}$$
- **Ações em Massa no Fluxo de Caixa (`financeiro.acoes-massa`)**:
  - Tabela financeira com checkboxes de seleção individual e seleção geral.
  - Barra de ações em lote permitindo que administradores executem em um único clique:
    - **Liquidar Lançamentos**: Marca todas as movimentações selecionadas como pagas (`status = 'paga'`) com data de pagamento atual.
    - **Reabrir Lançamentos**: Retorna movimentações para o status pendente (`status = 'pendente'`).
    - **Excluir Lançamentos**: Remove os registros selecionados em lote sob transação de banco.
- **Sincronização Atômica entre OS e Fluxo de Caixa (`sincronizarMovimentacoesFinanceiras`)**:
  - Ao criar, editar ou finalizar uma OS concluída:
    1. A movimentação de faturamento (receita) é criada ou atualizada com `data_competencia` idêntica à data de execução da OS (`$visita->data_hora->toDateString()`), prevenindo descasamento entre o mês da OS e o fluxo financeiro.
    2. A movimentação de diária técnica e de gastos adicionais é criada ou atualizada sem duplicar registros a cada edição.
    3. Ao cancelar uma OS, lançamentos pendentes são expurgados do fluxo para manter previsões limpas.
    4. Ao excluir uma OS, as movimentações financeiras atreladas são deletadas em transação atômica (`DB::transaction`), evitando registros órfãos que poluiriam despesas fixas gerais da empresa.
- **Painel de Auditoria & Conciliação Cruzada: DRE vs Fluxo de Caixa**:
  - No Relatório de Lucro Bruto (`/financeiro/relatorios`), painel executivo confronta:
    - **Faturamento OS (Competência DRE)** vs **Recebido Efetivo no Caixa** vs **Pendente no Contas a Receber**.
    - **Taxa de Liquidação da Receita (%)**.
    - **Diárias Técnicas Apuradas vs Pagas vs Pendentes**.
    - **Status de Recebimento por OS**: Coluna na tabela de OS indicando se cada serviço foi `Recebido`, está `A Receber`, `Isento` ou `Cancelado`.
  - No Fluxo de Caixa (`/financeiro`), banner superior exibe o resumo de alinhamento de OSs concluídas do mês e botão de atalho direto para auditar o DRE do mesmo período.
- **Exportação do Relatório Gerencial em PDF no Backend**:
  - Rota `GET /financeiro/relatorios/pdf` (`financeiro.relatorio.pdf`) gera documento corporativo em formato A4 Paisagem via DomPDF, contendo cabeçalho Alaris Service, KPIs, painel de conciliação e tabela detalhada de OSs.
- **Seletor de Data Amigável (`<x-month-picker>`)**:
  - Componente Blade reaproveitável com navegação facilitada mês anterior/próximo e trigger automático para atualização do relatório e fluxo de caixa.

### 2.7.1. Módulo Isolado de Contas a Pagar (`contas-pagar`)
- **Finalidade e Integração com o DRE**:
  - Módulo dedicado exclusivamente a contas, boletos, materiais, despesas administrativas e receitas avulsas (`contas_pagar` / `ContaPagar`), **totalmente isolado do Fluxo de Caixa** (`movimentacoes_financeiras`) e sem vínculo com clientes, contratos ou Ordens de Serviço.
  - **Integração ao DRE com Proteção Anti-Duplicidade**: O DRE (`/financeiro/relatorios` e PDF) consolida por competência as despesas e receitas ativas de `contas_pagar` via `ContaPagar::resumoParaDre(Carbon $inicio, Carbon $fim)`. Registros marcados com `ja_contabilizado_dre = true` (padrão automático para a categoria `tributos_nf_faturamento`, com controle manual no formulário) continuam gerenciáveis no Contas a Pagar, mas são excluídos do abatimento no Resultado Líquido para impedir dupla dedução dos impostos já apurados em NFs de O.S. e Contratos.
- **Funcionalidades**:
  - KPIs mensais (Saldo Realizado, Receitas Realizadas/A Receber, Despesas Pagas/A Pagar, Saldo Projetado) e **Radar de Vencimentos & Boletos** (contas vencidas, vencendo hoje e próximos 7 dias).
  - Filtros avançados por busca textual (descrição, fornecedor/favorecido, nº boleto/documento, observações), categoria, meio de pagamento (`meios_pagamento`), tipo (`receita`, `despesa`), status (`pendente`, `pago`, `cancelado`), situação de vencimento (`vencidas`, `vence_hoje`, `a_vencer`), eixo de data (`data_vencimento` ou `data_competencia`) e listagem global (`todos_meses`).
  - Lançamento único, parcelado (`dividir` com ajuste exato de centavos ou `repetir`) e recorrente mensal com ajuste seguro de dias inexistentes (ex.: dia 31 em fevereiro).
  - Ações individuais e em massa (`liquidar`, `reabrir`, `excluir`) com permissões granulares próprias (`contas_pagar.*`) habilitadas por padrão para `admin` e perfil `financeiro`.

### 2.8. Módulo de Notificações, Monitoramento em Tempo Real & Cron
- **Monitoramento Automático Minuto a Minuto**:
  - Comando `php artisan agendamentos:verificar-notificacoes` agendado no Laravel Scheduler (`routes/console.php`) para execução contínua `everyMinute()->withoutOverlapping()->runInBackground()`.
  - Instalador automatizado multiplataforma: `php artisan cron:install` instala a entrada correspondente no crontab (Linux/WSL) ou no Agendador de Tarefas do Windows (`schtasks`).
  - Suporte às opções `--status` para diagnóstico e `--uninstall` para desativação limpa.
- **Tríplice Pilar de Monitoramento do Agendamento**:
  1. **Visitas Iminentes**: Visitas agendadas para os próximos 60 minutos (atribuição direta ao técnico ou aviso global aos gestores).
  2. **Reposições de Comodato**: Equipamentos com vencimento de reposição de iscas programado para hoje ou já em atraso.
  3. **Follow-ups Comerciais**: Leads e clientes com data de retorno programada para a data corrente.
  - **Deduplicação Inteligente**: Registros gerados possuem chave de unicidade diária por evento para evitar notificações duplicadas.
- **Emissão Exclusiva via Navegador Web (Desktop & Mobile)**:
  - Notificações nativas no Sistema Operacional (Windows, macOS, Linux, Android e iOS PWA) emitidas estritamente através da **Web Notifications API** e **Service Worker** (`public/sw.js`).
  - O sistema **não utiliza** popups locais do servidor (PowerShell / Windows Forms); a emissão respeita a arquitetura web padrão através de navegadores modernos (Google Chrome, Firefox, Safari e Edge).
- **Central de Notificações no Header**:
  - Dropdown interativo totalmente integrado ao **Design System ERP Alaris** (suporte aos modos Light e Dark com variáveis `var(--color-surface-*)`).
  - Indicador numérico em tempo real de não-lidas, marcação individual de leitura (`POST /notificacoes/agendamentos/{id}/marcar-lida`) e marcação em lote (`POST /notificacoes/agendamentos/marcar-todas-lidas`).
  - **Ocultação Inteligente de Permissão**: Banners e avisos de solicitação de permissão de notificação são ocultados automaticamente no frontend assim que o usuário concede acesso (`Notification.permission === 'granted'`).

### 2.9. Usabilidade de Entrada: Máscaras de Dados e Persistência Limpa
- **Máscaras Dinâmicas no Frontend**:
  - Enriquecimento progressivo sem dependências pesadas, acionado por atributos `data-mask`:
    - `data-mask="documento"`: Alterna automaticamente entre CPF (`000.000.000-00`) e CNPJ (`00.000.000/0000-00`) de acordo com o comprimento inserido.
    - `data-mask="telefone"`: Alterna entre telefone fixo (`(00) 0000-0000`) e celular (`(00) 00000-0000`) com 9 dígitos.
    - `data-mask="cep"`: Formata automaticamente para `00000-000`.
- **Persistência Backend Limpa (Regra Invariante)**:
  - Todos os campos mascaráveis (`documento`, `telefone`, `cep`) são **estritamente limpos** antes de gravar no banco de dados, mantendo apenas dígitos numéricos (`MascaraHelper::apenasNumeros()`).
  - Garantia dupla através de Mutators nos modelos (`Cliente`, `Tecnico`) e sanitização explícita nos formulários de criação/edição.
  - **Accessors Formatados**: Disponibilização de propriedades calculadas (`$cliente->documento_formatado`, `$cliente->telefone_formatado`, `$cliente->cep_formatado`, `$tecnico->telefone_formatado`) para renderização formatada nas views e relatórios.
  - **Busca Híbrida**: O mecanismo de pesquisa permite localizar registros pesquisando tanto pela string formatada quanto apenas pelos dígitos numéricos.

### 2.10. Módulo de Configurações Empresariais e Emissão Oficial de Documentos em PDF
- **Gestão de Dados Institucionais (`/configuracoes`)**:
  - Painel administrativo que permite ao gestor configurar todos os dados da empresa prestadora de serviços: Razão Social, Nome Fantasia, CNPJ, Inscrição Estadual, Alvará Sanitário / Licença Ambiental, Telefones/WhatsApp, E-mail oficial, Website (`empresa_website`), Slogan e Endereço físico completo da sede.
- **Proposta Comercial e Contrato em PDF (Folha Única A4)**:
  - Geração via rota `GET /contratos/{id}/pdf` (`contratos.pdf`), adaptada para download (`?download=1`) ou visualização em tela.
  - Formatação tipográfica restrita ao layout de 1 folha A4 com tabelas compactas e elegantes.
  - Exibição de:
    - Cabeçalho institucional com marca oficial Alaris Cyan (`#23b4eb`), logotipo, identificação do documento e dados do cliente.
    - Quadro de Serviços Contratados (tipo, descrição, quantidade e periodicidade).
    - Equipamentos em Comodato vinculados ao contrato (quantidade e modelo, omitindo defensivos químicos e custos unitários).
    - Condições financeiras: valor total, parcelamento e meio de pagamento.
    - Cláusulas Adicionais e Descrição Completa registradas no contrato.
    - Campo de data e assinaturas (Contratante e Contratada) com espaçamento superior harmonizado.
    - Rodapé institucional consolidado com Razão Social, CNPJ, Telefone, E-mail, Website, Endereço e Alvará Sanitário.

---

## 3. Modelo de Dados (Data Dictionary Expandido)

### 3.1. Tabela `users`
| Coluna | Tipo | Nulo | Default | Descrição |
| :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | Não | Auto Increment | Identificador único |
| `name` | VARCHAR(255) | Não | - | Nome completo |
| `email` | VARCHAR(255) | Não | - | E-mail corporativo (único) |
| `password` | VARCHAR(255) | Não | - | Hash bcrypt |
| `role` | VARCHAR(20) | Não | `'admin'` | `'admin'` ou `'tecnico'` |
| `tecnico_id` | BIGINT UNSIGNED | Sim | NULL | FK -> `tecnicos.id` se role for técnico |
| `remember_token` | VARCHAR(100) | Sim | NULL | Token de sessão |
| `created_at` / `updated_at` | TIMESTAMP | Sim | NULL | Timestamps de auditoria |

### 3.2. Tabela `clientes`
| Coluna | Tipo | Nulo | Default | Descrição |
| :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | Não | Auto Increment | Identificador único |
| `nome` | VARCHAR(255) | Não | - | Nome ou Razão Social |
| `documento` | VARCHAR(20) | Sim | NULL | CPF ou CNPJ (apenas números) |
| `email` | VARCHAR(255) | Sim | NULL | E-mail de contato |
| `telefone` | VARCHAR(20) | Sim | NULL | Telefone / WhatsApp (apenas números) |
| `endereco` | VARCHAR(255) | Sim | NULL | Endereço formatado/completo legado |
| `logradouro` | VARCHAR(255) | Sim | NULL | Rua, Avenida, Rodovia |
| `numero` | VARCHAR(20) | Sim | NULL | Número do imóvel |
| `bairro` | VARCHAR(100) | Sim | NULL | Bairro ou distrito |
| `complemento` | VARCHAR(100) | Sim | NULL | Complemento (bloco, sala, apto) |
| `cidade` | VARCHAR(100) | Não | - | Cidade |
| `estado` | VARCHAR(2) | Não | - | UF (2 dígitos) |
| `cep` | VARCHAR(10) | Sim | NULL | CEP (apenas números) |
| `origem` | VARCHAR(50) | Sim | `'outros'` | Canal de captação (Trafego Pago, Indicacao, etc.) |
| `periodicidade` | VARCHAR(50) | Sim | `'avulso'` | Frequência de atendimento (legado desacoplado) |
| `status_prospeccao`| VARCHAR(50) | Não | `'ativo'` | `ativo`, `em_negociacao`, `retornar_3_meses`, etc. |
| `data_followup` | DATE | Sim | NULL | Data de retorno futuro na agenda |
| `observacoes` | TEXT | Sim | NULL | Restrições ou detalhes do local |
| `created_at` / `updated_at` | TIMESTAMP | Sim | NULL | Timestamps de auditoria |

### 3.3. Tabela `tecnicos`
| Coluna | Tipo | Nulo | Default | Descrição |
| :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | Não | Auto Increment | Identificador único |
| `nome` | VARCHAR(255) | Não | - | Nome do profissional |
| `telefone` | VARCHAR(20) | Sim | NULL | Contato |
| `email` | VARCHAR(255) | Sim | NULL | E-mail profissional |
| `especialidade` | VARCHAR(255) | Sim | NULL | Ex.: Desinsetização, Roedores, Cupins |
| `valor_diaria_padrao` | DECIMAL(10,2) | Não | `50.00` | Valor padrão de mão de obra por serviço |
| `ativo` | BOOLEAN | Não | `true` | Disponível na escala |
| `created_at` / `updated_at` | TIMESTAMP | Sim | NULL | Timestamps de auditoria |

### 3.4. Tabela `produtos`
| Coluna | Tipo | Nulo | Default | Descrição |
| :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | Não | Auto Increment | Identificador único |
| `nome` | VARCHAR(255) | Não | - | Nome comercial do produto/insumo |
| `natureza` | VARCHAR(20) | Não | `'liquido'` | `'liquido'`, `'solido'`, `'unidade'` |
| `unidade_armazenamento`| VARCHAR(10)| Não | `'L'` | Unidade do estoque principal (`L`, `Kg`, `Un`) |
| `unidade_aplicacao` | VARCHAR(10) | Não | `'mL'` | Unidade fracionada de uso (`mL`, `g`, `Un`) |
| `fator_conversao` | DECIMAL(10,4)| Não | `1000.0000` | Ex.: 1 L = 1000 mL, 1 Kg = 1000 g |
| `quantidade_estoque` | DECIMAL(12,4)| Não | `0.0000` | Saldo físico em estoque |
| `estoque_minimo` | DECIMAL(12,4)| Não | `0.0000` | Limite de alerta de reposição |
| `preco_custo_unitario`| DECIMAL(10,2)| Não | `0.00` | Preço de custo por unidade de armazenamento |
| `descricao` | TEXT | Sim | NULL | Princípio ativo / registro ANVISA |
| `created_at` / `updated_at` | TIMESTAMP | Sim | NULL | Timestamps de auditoria |

### 3.5. Tabela `categoria_equipamentos`
| Coluna | Tipo | Nulo | Default | Descrição |
| :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | Não | Auto Increment | Identificador único da categoria |
| `nome` | VARCHAR(100) | Não | - | Nome exibido (ex.: Porta-Iscas / Túnel, Gaiolas) |
| `slug` | VARCHAR(100) | Não | - | Slug único para identificação técnica |
| `ativo` | BOOLEAN | Não | `true` | Categoria ativa para seleção |
| `created_at` / `updated_at` | TIMESTAMP | Sim | NULL | Timestamps de auditoria |

### 3.6. Tabela `equipamentos`
| Coluna | Tipo | Nulo | Default | Descrição |
| :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | Não | Auto Increment | Identificador único do equipamento |
| `nome` | VARCHAR(255) | Não | - | Nome comercial (ex.: Porta-Iscas Túnel) |
| `modelo` | VARCHAR(255) | Sim | NULL | Modelo / Fabricante |
| `tipo` | VARCHAR(50) | Não | `'porta_iscas'` | Slug da categoria (`categoria_equipamentos.slug`) |
| `quantidade_total` | INT UNSIGNED | Não | `0` | Quantidade total física do patrimônio |
| `quantidade_disponivel` | INT UNSIGNED | Não | `0` | Saldo disponível no almoxarifado para comodato |
| `valor_unitario` | DECIMAL(10,2) | Sim | `0.00` | Custo patrimonial unitário |
| `descricao` | TEXT | Sim | NULL | Especificações técnicas do equipamento |
| `ativo` | BOOLEAN | Não | `true` | Disponível para novos comodatos |
| `created_at` / `updated_at` | TIMESTAMP | Sim | NULL | Timestamps de auditoria |

### 3.7. Tabela `equipamentos_comodato`
| Coluna | Tipo | Nulo | Default | Descrição |
| :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | Não | Auto Increment | Identificador do comodato |
| `cliente_id` | BIGINT UNSIGNED | Não | - | FK -> `clientes.id` (cascade) |
| `contrato_id` | BIGINT UNSIGNED | Sim | NULL | FK -> `contratos.id` (null on delete / vínculo contratual) |
| `equipamento_id` | BIGINT UNSIGNED | Sim | NULL | FK -> `equipamentos.id` (null on delete / restringe se ativo) |
| `produto_id` | BIGINT UNSIGNED | Sim | NULL | FK -> `produtos.id` (insumo químico atrelado à reposição) |
| `nome_equipamento` | VARCHAR(255) | Não | - | Ex.: Porta-Isca Externo Modelo Túnel |
| `quantidade` | INT UNSIGNED | Não | `1` | Número de unidades instaladas |
| `periodicidade_dias`| INT UNSIGNED | Não | `15` | Frequência de reposição (editável) |
| `data_instalacao` | DATE | Não | - | Data de início do comodato |
| `data_ultima_reposicao`| DATE | Sim | NULL | Data em que as iscas foram trocadas |
| `data_proxima_reposicao`| DATE | Não | - | Data programada para retorno e troca |
| `observacoes` | TEXT | Sim | NULL | Localização dos pontos na planta do cliente |
| `created_at` / `updated_at` | TIMESTAMP | Sim | NULL | Timestamps de auditoria |

### 3.8. Tabela `contratos`
| Coluna | Tipo | Nulo | Default | Descrição |
| :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | Não | Auto Increment | Identificador único do contrato |
| `cliente_id` | BIGINT UNSIGNED | Não | - | FK -> `clientes.id` (cascade) |
| `numero` | VARCHAR(50) | Não | - | Código único (ex.: CTR-2026-0001) |
| `titulo` | VARCHAR(255) | Sim | NULL | Título da proposta / contrato |
| `descricao` | TEXT | Sim | NULL | Descrição completa e cláusulas adicionais impressas no PDF |
| `tipo_vigencia` | VARCHAR(20) | Não | `'determinado'` | `'determinado'` ou `'indeterminado'` |
| `data_inicio` | DATE | Não | - | Início da vigência |
| `data_fim` | DATE | Sim | NULL | Fim da vigência (obrigatório se determinado) |
| `permite_renovacao` | BOOLEAN | Não | `true` | Habilita renovação contratual |
| `periodicidade` | VARCHAR(30) | Não | `'mensal'` | Frequência de atendimento |
| `dia_preferencial` | INT UNSIGNED | Sim | NULL | Dia do mês preferencial (1-31) |
| `dia_semana` | INT UNSIGNED | Sim | NULL | Dia da semana (0=Dom, 1=Seg... 6=Sáb) |
| `intervalo_dias` | INT UNSIGNED | Sim | NULL | Intervalo para periodicidade personalizada |
| `status` | VARCHAR(20) | Não | `'rascunho'` | `rascunho`, `ativo`, `suspenso`, `encerrado`, `cancelado`, `expirado` |
| `valor_total` | DECIMAL(10,2) | Não | `0.00` | Valor global do contrato |
| `desconto` | DECIMAL(10,2) | Não | `0.00` | Desconto comercial aplicado |
| `modelo_cobranca` | VARCHAR(30) | Sim | `'mensal'` | `mensal`, `por_visita`, `fechamento_periodo`, `fixo_anual` |
| `exige_nota_fiscal` | BOOLEAN | Não | `false` | Indica se o contrato exige emissão/retenção tributária (NFS-e) |
| `percentual_imposto` | DECIMAL(5,2) | Não | `0.00` | Alíquota tributária retida sobre a receita global do contrato |
| `custo_diaria_padrao` | DECIMAL(10,2) | Não | `0.00` | Diária técnica prévia orçada para atendimentos do contrato |
| `custo_deslocamento_padrao` | DECIMAL(10,2) | Não | `0.00` | Custo de deslocamento/logística prévio orçado para atendimentos |
| `meio_pagamento_id` | BIGINT UNSIGNED | Sim | NULL | FK -> `meios_pagamento.id` (null on delete) |
| `condicoes_pagamento` | VARCHAR(255) | Sim | NULL | Prazos e forma de pagamento acordada |
| `observacoes` | TEXT | Sim | NULL | Instruções gerais |
| `observacoes_comerciais` | TEXT | Sim | NULL | Detalhes e termos comerciais |
| `proxima_geracao_ate` | DATE | Sim | NULL | Limite temporal da última geração de visitas |
| `deleted_at` | TIMESTAMP | Sim | NULL | Timestamp para exclusão lógica (Lixeira / Soft Deletes) |
| `created_at` / `updated_at` | TIMESTAMP | Sim | NULL | Timestamps de auditoria |

### 3.9. Tabela `contrato_produto` (Pivot de Insumos Planejados)
| Coluna | Tipo | Nulo | Default | Descrição |
| :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | Não | Auto Increment | Identificador único da pivot |
| `contrato_id` | BIGINT UNSIGNED | Não | - | FK -> `contratos.id` (cascade) |
| `produto_id` | BIGINT UNSIGNED | Não | - | FK -> `produtos.id` (cascade) |
| `quantidade` | DECIMAL(10,2) | Não | `0.00` | Dose planejada de aplicação por atendimento (mL, g ou Un) |
| `custo_proporcional` | DECIMAL(10,2) | Não | `0.00` | Custo estimado por visita com base no preço de compra e conversão |
| `created_at` / `updated_at` | TIMESTAMP | Sim | NULL | Timestamps de auditoria |

### 3.10. Tabela `contrato_itens`
| Coluna | Tipo | Nulo | Default | Descrição |
| :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | Não | Auto Increment | Identificador único do item |
| `contrato_id` | BIGINT UNSIGNED | Não | - | FK -> `contratos.id` (cascade) |
| `tipo_servico` | VARCHAR(50) | Não | `'controle_pragas'` | Categoria do serviço prestado |
| `descricao_servico` | VARCHAR(255) | Não | - | Descrição específica do escopo contratado |
| `quantidade` | INT UNSIGNED | Não | `1` | Quantidade / unidades de atendimento |
| `valor_unitario` | DECIMAL(10,2) | Não | `0.00` | Preço unitário do serviço |
| `valor_total` | DECIMAL(10,2) | Não | `0.00` | `quantidade * valor_unitario` |
| `created_at` / `updated_at` | TIMESTAMP | Sim | NULL | Timestamps de auditoria |

### 3.10. Tabela `meios_pagamento`
| Coluna | Tipo | Nulo | Default | Descrição |
| :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | Não | Auto Increment | Identificador único |
| `nome` | VARCHAR(100) | Não | - | Nome exibido (Boleto Bancário, PIX, etc.) |
| `codigo` | VARCHAR(50) | Não | - | Código/slug único (boleto, pix, etc.) |
| `descricao` | VARCHAR(255) | Sim | NULL | Descrição detalhada do método |
| `ativo` | BOOLEAN | Não | `true` | Disponível para seleção em contratos |
| `created_at` / `updated_at` | TIMESTAMP | Sim | NULL | Timestamps de auditoria |

### 3.11. Tabela `visitas`
| Coluna | Tipo | Nulo | Default | Descrição |
| :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | Não | Auto Increment | Identificador único |
| `cliente_id` | BIGINT UNSIGNED | Não | - | FK -> `clientes.id` (cascade) |
| `contrato_id` | BIGINT UNSIGNED | Sim | NULL | FK -> `contratos.id` (origem contratual) |
| `tecnico_id` | BIGINT UNSIGNED | Sim | NULL | FK -> `tecnicos.id` |
| `comodato_id` | BIGINT UNSIGNED | Sim | NULL | FK -> `equipamentos_comodato.id` (null on delete) |
| `data_hora` | DATETIME | Não | - | Horário agendado |
| `status` | VARCHAR(20) | Não | `'agendada'` | `agendada`, `em_andamento`, `concluida`, `cancelada` |
| `tipo_visita` | VARCHAR(30) | Não | `'execucao'` | `comercial`, `tecnica`, `demonstracao`, `execucao` |
| `tipo_servico` | VARCHAR(30) | Não | `'controle_pragas'`| `controle_pragas`, `limpeza` |
| `tipo_praga` | VARCHAR(255) | Sim | NULL | Praga-alvo |
| `area_tratada` | VARCHAR(255) | Sim | NULL | Dimensões/cômodos tratados |
| `proxima_visita` | DATETIME | Sim | NULL | Data de retorno preventivo |
| `valor_cobrado` | DECIMAL(10,2) | Não | `0.00` | Preço final cobrado do cliente |
| `custo_produtos` | DECIMAL(10,2) | Não | `0.00` | Custo somado dos insumos aplicados |
| `custo_mao_de_obra`| DECIMAL(10,2) | Não | `0.00` | Diária/remuneração do técnico |
| `custo_deslocamento`| DECIMAL(10,2)| Não | `0.00` | Combustível e transporte |
| `gastos_adicionais` | DECIMAL(10,2)| Não | `0.00` | Gastos operacionais imprevistos/adicionais da visita |
| `motivo_gastos_adicionais` | VARCHAR(255) | Sim | NULL | Descrição/motivo dos gastos adicionais (pedágio, etc.) |
| `exige_nota_fiscal`| BOOLEAN | Não | `false` | Se cliente exige NF |
| `percentual_imposto`| DECIMAL(5,2) | Não | `0.00` | Alíquota de imposto aplicada (ex.: 12.00%) |
| `valor_imposto` | DECIMAL(10,2) | Não | `0.00` | Valor calculado de imposto |
| `lucro_bruto` | DECIMAL(10,2) | Não | `0.00` | Valor cobrado - custos totais - imposto |
| `observacoes` | TEXT | Sim | NULL | Observações de campo |
| `created_at` / `updated_at` | TIMESTAMP | Sim | NULL | Timestamps de auditoria |

### 3.11. Tabela `visita_produto` (Pivot com Custo Fracionado)
| Coluna | Tipo | Nulo | Default | Descrição |
| :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | Não | Auto Increment | Identificador único |
| `visita_id` | BIGINT UNSIGNED | Não | - | FK -> `visitas.id` (cascade) |
| `produto_id` | BIGINT UNSIGNED | Não | - | FK -> `produtos.id` (cascade) |
| `quantidade_aplicada`| DECIMAL(10,2)| Não | - | Dose utilizada na unidade de aplicação (ex.: 25 mL) |
| `custo_proporcional` | DECIMAL(10,2)| Não | `0.00` | Custo calculado da dose aplicada |

### 3.12. Tabela `movimentacoes_financeiras` (Fluxo de Caixa)
| Coluna | Tipo | Nulo | Default | Descrição |
| :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | Não | Auto Increment | Identificador da movimentação |
| `visita_id` | BIGINT UNSIGNED | Sim | NULL | FK -> `visitas.id` (opcional, quando atrelado a OS) |
| `tipo` | VARCHAR(10) | Não | `'receita'` | `'receita'` ou `'despesa'` |
| `categoria` | VARCHAR(50) | Não | - | Ex.: `faturamento_servico`, `compra_estoque`, `diaria_tecnico`, `impostos`, `deslocamento`, `custo_fixo` |
| `descricao` | VARCHAR(255) | Não | - | Detalhamento da operação |
| `valor` | DECIMAL(10,2) | Não | - | Montante monetário |
| `data_competencia` | DATE | Não | - | Data de competência |
| `data_pagamento` | DATE | Sim | NULL | Data de liquidação/recebimento |
| `status` | VARCHAR(20) | Não | `'pendente'` | `'pendente'`, `'pago'`, `'cancelado'` |
| `created_at` / `updated_at` | TIMESTAMP | Sim | NULL | Timestamps de auditoria |

### 3.13. Tabela `configuracoes`
| Coluna | Tipo | Nulo | Default | Descrição |
| :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | Não | Auto Increment | Identificador |
| `chave` | VARCHAR(100) | Não | - | Identificador único (ex.: `aliquota_imposto_padrao`, `empresa_razao_social`, `empresa_website`) |
| `valor` | TEXT | Sim | NULL | Valor armazenado (ex.: `14.0`, `www.alarisservice.com.br`) |
| `descricao` | VARCHAR(255) | Sim | NULL | Explicação do parâmetro |
| `created_at` / `updated_at` | TIMESTAMP | Sim | NULL | Timestamps de auditoria |

*Principais Chaves Parametrizadas*:
- Financeiras: `aliquota_imposto_padrao`, `diaria_tecnico_padrao`, `deslocamento_padrao`.
- Institucionais / Dados da Empresa: `empresa_razao_social`, `empresa_nome_fantasia`, `empresa_cnpj`, `empresa_licenca_sanitaria`, `empresa_telefone`, `empresa_email`, `empresa_website`, `empresa_slogan`, `empresa_endereco`, `empresa_bairro`, `empresa_cidade`, `empresa_estado`, `empresa_cep`.
- Métodos do Modelo: `Configuracao::dadosEmpresa(): array` centraliza a recuperação dos metadados para documentos e relatórios.

### 3.14. Tabela `notificacoes_agendamentos`
| Coluna | Tipo | Nulo | Default | Descrição |
| :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | Não | Auto Increment | Identificador único da notificação |
| `tipo_evento` | VARCHAR(30) | Não | - | Categoria: `visita`, `comodato`, `followup` |
| `evento_id` | BIGINT UNSIGNED | Não | - | ID do registro associado (`visitas.id`, `equipamentos_comodato.id`, etc.) |
| `titulo` | VARCHAR(255) | Não | - | Título curto do alerta (ex.: "Visita Agendada: OS #10") |
| `mensagem` | TEXT | Não | - | Detalhamento da notificação |
| `url` | VARCHAR(255) | Sim | NULL | Link de redirecionamento ao clicar no alerta |
| `data_evento` | DATETIME | Não | - | Momento previsto da ocorrência |
| `data_notificacao` | DATETIME | Não | `now()` | Momento em que o alerta foi processado |
| `enviada_so` | BOOLEAN | Não | `false` | Se já foi emitida ao Sistema Operacional via navegador |
| `lida` | BOOLEAN | Não | `false` | Se foi marcada como lida pelo usuário |
| `user_id` | BIGINT UNSIGNED | Sim | NULL | Usuário destinatário (null = notificação global) |
| `created_at` / `updated_at` | TIMESTAMP | Sim | NULL | Timestamps de auditoria |

### 3.10. Tabela `perfis`
| Coluna | Tipo | Nulo | Default | Descrição |
| :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | Não | Auto Increment | Identificador único |
| `nome` | VARCHAR(100) | Não | - | Nome legível do perfil (ex: Administrador, Gerente Operacional) |
| `slug` | VARCHAR(100) | Não | - | Identificador único padronizado (ex: admin, financeiro) |
| `descricao` | VARCHAR(255) | Sim | NULL | Finalidade e responsabilidade do perfil |
| `is_sistema` | BOOLEAN | Não | `false` | Se é perfil protegido e nativo do sistema (não deletável) |
| `created_at` / `updated_at` | TIMESTAMP | Sim | NULL | Timestamps de auditoria |

### 3.11. Tabela `permissoes`
| Coluna | Tipo | Nulo | Default | Descrição |
| :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | Não | Auto Increment | Identificador único |
| `modulo` | VARCHAR(50) | Não | - | Módulo correspondente (ex: clientes, visitas, financeiro) |
| `nome` | VARCHAR(150) | Não | - | Título descritivo da permissão |
| `chave` | VARCHAR(100) | Não | - | Chave canônica única (ex: clientes.ver, visitas.finalizar) |
| `descricao` | VARCHAR(255) | Sim | NULL | Detalhamento da ação permitida |
| `created_at` / `updated_at` | TIMESTAMP | Sim | NULL | Timestamps de auditoria |

### 3.12. Tabela `perfil_permissao`
| Coluna | Tipo | Nulo | Default | Descrição |
| :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | Não | Auto Increment | Identificador único da relação |
| `perfil_id` | BIGINT UNSIGNED | Não | - | FK -> `perfis.id` (cascadeOnDelete) |
| `permissao_id` | BIGINT UNSIGNED | Não | - | FK -> `permissoes.id` (cascadeOnDelete) |
| `created_at` / `updated_at` | TIMESTAMP | Sim | NULL | Timestamps de auditoria |

---

## 4. Matriz de Rotas e Endpoints

| Método | Rota | Nome da Rota | Controlador & Ação | Perfil Autorizado |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/login` | `login` | `AuthController@showLogin` | Guest |
| `POST` | `/login` | - | `AuthController@login` | Guest |
| `POST` | `/logout` | `logout` | `AuthController@logout` | Autenticado |
| `GET` | `/` | `dashboard` | `DashboardController@index` | Autenticado (visão adaptada por perfil) |
| `GET` | `/notificacoes` | `notificacoes` | `DashboardController@notificacoes` | Autenticado |
| `GET` | `/notificacoes/agendamentos/pendentes` | `notificacoes.agendamentos.pendentes` | `NotificacaoAgendamentoController@pendentes` | Autenticado |
| `POST`| `/notificacoes/agendamentos/{id}/marcar-exibida` | `notificacoes.agendamentos.marcar-exibida` | `NotificacaoAgendamentoController@marcarExibida` | Autenticado |
| `POST`| `/notificacoes/agendamentos/{id}/marcar-lida` | `notificacoes.agendamentos.marcar-lida` | `NotificacaoAgendamentoController@marcarLida` | Autenticado |
| `POST`| `/notificacoes/agendamentos/marcar-todas-lidas` | `notificacoes.agendamentos.marcar-todas-lidas` | `NotificacaoAgendamentoController@marcarTodasLidas` | Autenticado |
| `POST`| `/notificacoes/agendamentos/testar` | `notificacoes.agendamentos.testar` | `NotificacaoAgendamentoController@testar` | Autenticado |
| `GET` | `/agendamentos` | `agendamentos.index` | `AgendamentoController@index` | Autenticado (Agenda Unificada) |
| `RESOURCE` | `/contratos` | `contratos.*` | `ContratoController` | Admin (`withTrashed(['show'])`) |
| `GET` | `/contratos/lixeira` | `contratos.lixeira` | `ContratoController@lixeira` | Admin (`contratos.ver`) |
| `POST` | `/contratos/{id}/restaurar` | `contratos.restaurar` | `ContratoController@restaurar` | Admin (`contratos.deletar`) |
| `DELETE` | `/contratos/{id}/force-delete` | `contratos.force-delete` | `ContratoController@forceDelete` | Admin (`contratos.deletar`) |
| `POST` | `/contratos/esvaziar-lixeira` | `contratos.esvaziar-lixeira` | `ContratoController@esvaziarLixeira` | Admin (`contratos.deletar`) |
| `GET` | `/contratos/{contrato}/pdf` | `contratos.pdf` | `ContratoController@pdf` | Admin (`withTrashed`) |
| `RESOURCE` | `/clientes` | `clientes.*` | `ClienteController` | Admin / Técnico (somente leitura de clientes) |
| `RESOURCE` | `/comodatos` | `comodatos.*` | `ComodatoController` | Admin / Técnico |
| `RESOURCE` | `/tecnicos` | `tecnicos.*` | `TecnicoController` | Admin |
| `RESOURCE` | `/produtos` | `produtos.*` | `ProdutoController` | Admin / Técnico (visão sem custos para técnico) |
| `RESOURCE` | `/visitas` | `visitas.*` | `VisitaController` | Admin / Técnico (escopado para visitas próprias) |
| `GET` | `/visitas/{visita}/os` | `visitas.os` | `VisitaController@ordemServico` | Admin / Técnico |
| `GET` | `/visitas/{visita}/proposta`| `visitas.proposta`| `VisitaController@propostaCliente` | Admin / Comercial (visão sem custos internos) |
| `GET` | `/financeiro/fluxo-caixa` | `financeiro.fluxo` | `FinanceiroController@index` | Admin |
| `POST` | `/financeiro/movimentacoes`| `financeiro.store` | `FinanceiroController@store` | Admin |
| `POST` | `/financeiro/movimentacoes/acoes-em-massa` | `financeiro.acoes-massa` | `FinanceiroController@acoesEmMassa` | Admin (`financeiro.editar` ou `financeiro.deletar`) |
| `GET` | `/financeiro/relatorios` | `financeiro.relatorio` | `FinanceiroController@relatorio` | Admin (DRE e Lucro Bruto Web) |
| `GET` | `/financeiro/relatorios/pdf` | `financeiro.relatorio.pdf` | `FinanceiroController@relatorioPdf` | Admin (Relatório em PDF gerado no Backend) |
| `GET` | `/financeiro/contas-pagar` | `contas-pagar.index` | `ContaPagarController@index` | Admin / Financeiro (`permissao:contas_pagar.ver`) |
| `POST` | `/financeiro/contas-pagar` | `contas-pagar.store` | `ContaPagarController@store` | Admin / Financeiro (`permissao:contas_pagar.criar`) |
| `PATCH` | `/financeiro/contas-pagar/{contaPagar}` | `contas-pagar.update` | `ContaPagarController@update` | Admin / Financeiro (`permissao:contas_pagar.editar`) |
| `PATCH` | `/financeiro/contas-pagar/{contaPagar}/status` | `contas-pagar.status` | `ContaPagarController@updateStatus` | Admin / Financeiro (`permissao:contas_pagar.alterar_status`) |
| `POST` | `/financeiro/contas-pagar/acoes-em-massa` | `contas-pagar.acoes-massa` | `ContaPagarController@acoesEmMassa` | Admin / Financeiro (`contas_pagar.alterar_status\|deletar`) |
| `DELETE` | `/financeiro/contas-pagar/{contaPagar}` | `contas-pagar.destroy` | `ContaPagarController@destroy` | Admin / Financeiro (`permissao:contas_pagar.deletar`) |
| `GET` | `/configuracoes` | `configuracoes.index` | `ConfiguracaoController@index` | Admin |
| `PUT` | `/configuracoes` | `configuracoes.update`| `ConfiguracaoController@update` | Admin |
| `RESOURCE` | `/perfis` | `perfis.*` | `PerfilController` | Admin (`permissao:perfis.ver`) |
| `GET` | `/perfil` | `perfil.edit` | `ProfileController@edit` | Autenticado |
| `PUT` | `/perfil` | `perfil.update` | `ProfileController@update` | Autenticado |

---

## 5. Requisitos Não Funcionais (RNF)

1. **Segurança e Privacidade Comercial (Mandatório)**:
   - Bloqueio estrito no backend e na camada de visualização para garantir que nenhum dado de custo, margem ou diária vaze na proposta impressa ou em telas acessíveis pelo cliente ou por técnicos.
2. **Precisão de Fracionamento**:
   - Campos de estoque e doses utilizam `DECIMAL(12,4)` ou `DECIMAL(10,2)` para suportar fracionamento exato em mililitros e gramas sem arredondamentos distorcidos.
3. **Consistência em Banco de Dados**:
   - Toda alteração de estoque, reposição de comodato e encerramento de visitas com baixa de produtos deve ser executada obrigatoriamente sob `DB::transaction()`.
4. **Tratamento de Datas e Compatibilidade SQLite / MySQL**:
   - Consultas filtrando colunas de datas (`data_followup`, `data_proxima_reposicao`, `data_hora`) devem empregar **obrigatoriamente** o helper `whereDate('coluna', '>=', $data)` e `whereDate('coluna', '<=', $data)`.
   - **Proibição**: Nunca utilizar `where('coluna', '<=', 'YYYY-MM-DD')` ou `whereBetween()` com strings puras em colunas que armazenam datetime/timestamp, pois a comparação lexicográfica em SQLite omite registros no último dia do mês (ex.: 31/10).
5. **Concorrência e Locks em SQLite**:
   - Configuração de `busy_timeout` de no mínimo 5000ms (`config/database.php`) para evitar erros de `database is locked` em sistemas de arquivos compartilhados ou no ambiente de desenvolvimento WSL 2.
6. **Desempenho e Responsividade**:
   - Layout 100% responsivo para operação mobile por técnicos no campo via smartphone.
7. **PWA e Identidade Visual Padronizada (#23b4eb)**:
   - Sistema opera como Progressive Web App instalável (PWA) com manifestos (`manifest.json` e `manifest.webmanifest`), `<meta name="theme-color">`, `background_color` e tokens primários centrados em `#23b4eb`.
   - Para compatibilidade total entre **Android** e **iOS (Safari Web Clip)**, todos os ícones de aplicativo (`apple-touch-icon*.png` em `180x180`, `167x167`, `152x152`, `120x120` e `/icons/icon-*.png`) são gerados em **PNG RGB 24-bit opaco (sem canal alfa)** com preenchimento total (*full-bleed*), referenciados por caminhos relativos à raiz com *cache-busting* (`?v=2`) e suporte a proxies reversos (`trustProxies(at: '*')`), prevenindo bloqueio por *Mixed Content* ou fallback de monograma no iPhone. Favicons de navegador (`favicon*.png`, `favicon.ico`) preservam o recorte circular.
8. **Ergonomia e Layout Nativo Mobile (App-Like UX)**:
   - Navegação inferior fixa no smartphone (`#mobile-bottom-nav`) com 5 destinos, compensação de área segura de gestos (`env(safe-area-inset-bottom)`), rolagem principal com espaçamento seguro (`pb-24`), cabeçalho anti-quebra em linha única e central de notificações confinada à viewport do aparelho.
9. **Tipografia Padrão & Proibição Estrita de `font-mono`**:
   - É expressamente proibido aplicar a classe `font-mono` nos elementos de interface (Blade, componentes e CSS). Todos os textos, tabelas, inputs numéricos, campos monetários, badges e cards de resumo devem utilizar estritamente a tipografia sans-serif padrão do sistema (`Instrument Sans` / `font-sans`), preservando a elegância, clareza e conformidade com o design system corporativo do ERP Alaris.
