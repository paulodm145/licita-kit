# Especificação: módulo Insight (inteligência do certame)

Status: proposta. Fase 5 do [roadmap](../roadmap.md).

## Contexto

Ganhar uma licitação vai além de juntar documentos. O licitante precisa saber até onde pode
baixar o lance sem ser desclassificado, que cláusulas escondidas podem derrubá-lo e como reagir
quando um concorrente vence com preço suspeito.

Caso real que motivou o módulo: num pregão de serviços, a vencedora ofertou menos de 50% do valor
estimado, o terceiro colocado recorreu por inexequibilidade, e a nossa proposta também estava
abaixo de 50%. Nenhum dos envolvidos tinha a prova de exequibilidade pronta.

## Objetivo

Dar ao usuário, antes e depois da sessão, dicas acionáveis e verificáveis sobre o edital, os
lances e os recursos, sempre com o item e a página de origem.

## Funções

### 1. Faixa de lance

Entradas: valor estimado (quando o orçamento não for sigiloso), critério de inexequibilidade do
edital e custo real do licitante (planilha de composição de custos do módulo `Pricing`).

Saída por item ou lote:

| Zona | Regra |
| --- | --- |
| Verde | Lance acima do limite de inexequibilidade e acima do custo mais a margem mínima |
| Amarela | Abaixo do limite, mas acima do custo: exige prova de exequibilidade pronta |
| Vermelha | Abaixo do custo |

Limites de referência, quando o edital não definir outro:

- bens e serviços em geral: 50% do valor orçado, como indício (IN SEGES/ME 73/2022, art. 34);
- obras e serviços de engenharia: 75% do valor orçado (Lei 14.133/2021, art. 59, § 4º).

Os dois casos são presunção relativa: a Administração deve permitir que o licitante demonstre a
exequibilidade. O critério do edital sempre prevalece sobre o padrão.

### 2. Kit de exequibilidade

O sistema gera a planilha de composição de custos e reúne as provas do cofre (notas fiscais,
contratos anteriores, convenções coletivas). O kit fica pronto **antes** da sessão, para que a
diligência seja respondida dentro do prazo.

### 3. Varredura profunda do edital

Pontos de atenção, cada um com item, página e trecho literal:

- critério de aceitabilidade e de inexequibilidade, e prazo de diligência;
- exigências de habilitação técnica (atestados, quantitativos mínimos, visita técnica);
- prazos de início, de entrega e de vigência, multas e garantias;
- forma de pagamento, reajuste, subcontratação, amostras;
- exclusividade ou cota para ME/EPP;
- contradições entre edital, Termo de Referência e minuta do contrato;
- cláusulas possivelmente restritivas, com o prazo de impugnação (3 dias úteis antes da abertura,
  art. 164).

### 4. Pós-sessão e recursos

- Registro dos lances da ata, com marcação de quem ficou abaixo do limite.
- Sugestão de recurso ou contrarrazões, com rascunho baseado no edital e na lei.
- Controle de prazos: intenção de recorrer imediata na sessão, razões e contrarrazões em 3 dias
  úteis (art. 165).

### 5. Histórico de preços

Valores homologados no PNCP para objetos parecidos, usados para calibrar a faixa de lance.

## Regras de projeto

1. **Citação verificável.** Toda dica traz o trecho literal, o item e a página. Antes de exibir,
   o código confere que o trecho existe naquela página. Se não confere, a dica é descartada.
2. **IA explica, código calcula.** Limites, prazos, datas e faixas são calculados por código a
   partir da lei e do edital. A IA localiza cláusulas, resume e redige.
3. **Numeração de cláusulas.** A ingestão guarda a numeração dos itens (por exemplo, `9.4.1`) em
   cada pedaço do texto, junto com a página. Pré-requisito entregue na Fase 3.
4. **Aviso.** Toda tela do módulo informa que o conteúdo é apoio à decisão e não substitui
   orientação jurídica.
5. **Custo de IA do tenant.** A varredura profunda roda sob demanda, em fila, com estimativa de
   custo exibida antes de começar.

## Fora do escopo inicial

- Previsão do lance dos concorrentes.
- Envio automático de recursos ou lances ao portal de compras.
