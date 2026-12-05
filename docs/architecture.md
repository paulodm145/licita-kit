# Arquitetura

Este documento registra as decisões do licita-kit e o motivo de cada uma. Quando uma decisão
mudar, atualize a seção correspondente no mesmo commit da mudança.

## Objetivo

Ajudar uma empresa a participar de licitações sem se perder na documentação:

1. buscar o cadastro da empresa pelo CNPJ e avaliar o porte (ME, EPP ou demais);
2. ler o edital e montar a lista de documentos de habilitação, com trecho e página de origem;
3. cruzar essa lista com o cofre de certidões, considerando a validade na data da sessão;
4. extrair lotes e itens com valor estimado e montar a planilha de proposta;
5. exportar a proposta (PDF, XLSX, CSV) e o pacote de habilitação.

## Princípios

- **Baixo custo:** um VPS, Docker Compose, PostgreSQL e Redis. Nada de serviço gerenciado pago
  enquanto o volume não pedir.
- **Manutenção simples:** um monólito modular em Laravel e um único serviço auxiliar em Python.
- **BYOK:** cada tenant cadastra a própria chave de IA. O custo de IA é do cliente e fica visível
  para ele no log de uso.
- **Pronto para crescer:** módulos isolados e comunicação por eventos, para que qualquer módulo
  possa virar serviço próprio sem reescrita.

## Monólito modular

```text
app/Modules/
├── Tenancy/        tenant, login, CurrentTenant, BelongsToTenant, fila por tenant
├── Ai/             credenciais BYOK, TenantAi
├── Notifications/  rotas de alerta, canais e-mail, Telegram e ntfy
├── Radar/          buscas salvas no PNCP, agenda cron, alertas
├── Edital/         ingestão, item e página por trecho, agentes, EditalCatalog
├── Insight/        faixa de lance, prazos, pontos de atenção verificados
├── Pdf/            cliente do pdf-service
├── Company/        (Fase 1) empresas, CNAEs, QSA, snapshots de CNPJ
├── Vault/          (Fase 2) cofre de certidões
└── Pricing/        (Fase 4) lotes, itens, planilha, exportação
```

Regras:

- Um módulo não consulta tabelas de outro. Usa eventos ou a interface pública do módulo
  (`Actions/`, `Contracts/`).
- Eventos de domínio levam `tenant_id`. Listeners que fazem trabalho pesado são enfileirados.
- Jobs são idempotentes: reprocessar um evento não duplica dados nem cobra IA de novo.

## Multi-tenancy

- Camada própria e fina no módulo `Tenancy`, em **single database**. A decisão inicial era o
  `stancl/tenancy`, mas em single database ele se resume a um escopo global e à propagação do
  tenant para a fila. Com o Packagist indisponível no ambiente de desenvolvimento, a camada própria
  saiu mais simples de manter. Se um dia o pacote voltar, a troca fica restrita ao módulo.
- `CurrentTenant` (singleton) guarda o tenant da requisição ou do job.
- Identificação: middleware `tenant` (`InitializeTenancyByUser`), depois do `auth`. Organização
  suspensa recebe 403.
- Toda tabela do tenant tem `tenant_id` direto (inclusive tabelas filhas), com o trait
  `BelongsToTenant`: escopo global por tenant e preenchimento automático na criação.
- **Fail-closed:** sem tenant ativo, consultas Eloquent não devolvem nada e gravações lançam
  `MissingTenantException`.
- Fila: o payload de todo job leva `tenant_id`, e o worker restaura esse tenant antes de executar
  (e o anterior depois, o que cobre a fila `sync`).
- Pontos de atenção: `DB::` e SQL cru não são escopados; regras `unique` e `exists` precisam do
  filtro de `tenant_id`; índices únicos incluem `tenant_id`.
- Organizações e usuários são criados com `php artisan tenant:create "Nome" email@dominio`.
- Defesa em profundidade: teste de isolamento obrigatório (`tests/Feature/Tenancy`). Row Level
  Security do PostgreSQL fica como evolução.

## BYOK e IA

- `ai_credentials` guarda provedor, chave (cast `encrypted`), modelos e dimensão de embedding.
- `TenantAiProvider` registra um provedor com nome próprio por tenant (`tenant_{id}_openai`) e o
  passa ao SDK em `prompt(provider:)` e `generate(provider:)`. Como o nome inclui o tenant, a
  instância em cache no worker nunca é compartilhada entre tenants.
- A `APP_KEY` decifra todas as chaves. Ela tem backup separado do banco.
- `ai_usage_logs` registra tokens e custo estimado por operação.
- O cache de embeddings do SDK usa driver, modelo e conteúdo como chave, não o nome do provedor.
  Para editais (documentos públicos) isso é aceitável e economiza a chave do cliente. Documentos
  privados do cofre geram embeddings **sem** `->cache()`.
- Enquanto a coluna for `vector(1536)`, só são aceitos modelos de embedding com 1536 dimensões.

## Notificações

- Cada usuário cadastra rotas (`notification_routes`): e-mail da conta, Telegram ou ntfy.
- Sem rota cadastrada, o alerta vai para o e-mail da conta.
- Alertas estendem `AlertNotification`: o conteúdo é escrito uma vez (`AlertContent`) e cada canal
  formata o seu. Todos vão para a fila.
- **Telegram:** um bot da plataforma. O vínculo usa deep link com código de uso único (24 h) e o
  webhook `POST /webhooks/telegram`, autenticado pelo cabeçalho secreto do Telegram.
- **ntfy (push):** tópico aleatório por usuário, que funciona como senha no ntfy.sh. Sem conta e
  sem dependência nova; dá para hospedar o próprio servidor ntfy depois.

## Radar de editais

- Fonte: API pública de consultas do PNCP (`/v1/contratacoes/proposta`), que exige a modalidade e
  não tem busca por texto nem filtro de valor.
- Por isso a busca salva consulta modalidade × local (município, UF ou Brasil) e filtra no código:
  palavras-chave (basta uma), exclusões, faixa de valor e município. Comparação sem acento.
  Edital com orçamento sigiloso passa no filtro de valor, para o usuário decidir.
- Agenda por expressão cron no horário de Brasília, com intervalo mínimo de 60 minutos para não
  sobrecarregar a API pública.
- `radar:dispatch-due` (a cada 5 minutos pelo agendador) enfileira as buscas vencidas, cada uma no
  seu tenant. Cada edital é avisado uma vez por busca.

## Insight

- Calculadoras sem IA: faixa de lance (50% do valor orçado para bens e serviços, IN 73/2022;
  75% para engenharia, art. 59, § 4º; o percentual do edital prevalece) e prazos em dias úteis
  (art. 164, art. 165 e art. 183), com feriados nacionais, Sexta-feira Santa e feriados locais
  informados pelo usuário.
- Pontos de atenção: o agente `EditalRiskAnalyst` varre o edital e cada ponto passa pelo
  `CitationVerifier`, que confere o trecho literal no texto, corrige a página e calcula o item.
  Pontos sem prova são descartados e contados em `discarded_count`.
- A ingestão guarda o item (`clause`) de cada trecho, herdando o item anterior quando o texto
  continua na página seguinte.

## Empresas

- Um tenant tem várias empresas (`companies`), cada uma com `unique(tenant_id, cnpj)`.
- Consulta de CNPJ: BrasilAPI com fallback para CNPJá aberta. O JSON bruto vai para
  `company_snapshots` com a data, para auditoria e troca de fonte.
- Porte para regras de ME/EPP: `size` do cadastro mais `declared_revenue_range`, confirmado pelo
  usuário.
- QSA guarda nome, qualificação e documento mascarado. Nada de CPF completo.

## Processamento de PDF

| Tarefa | Ferramenta |
| --- | --- |
| Texto por página | `pdftotext -layout` (PHP via `Process`) |
| Classificação de página (texto ou imagem) | `pdf-service` com pdfplumber |
| Tabelas de lotes e itens | `pdf-service` com Camelot e pdfplumber |
| OCR | `pdf-service` com ocrmypdf e Tesseract (português) |
| Juntar e ordenar o pacote | `pdf-service` com pypdf |

Bibliotecas com licença AGPL (como PyMuPDF) ficam de fora, porque o produto será SaaS fechado.
O `pdf-service` recebe o caminho do arquivo num volume compartilhado e devolve JSON.

## Infraestrutura

| | Mínimo | Ideal |
| --- | --- | --- |
| vCPU | 2 | 4 |
| RAM | 4 GB + 2 GB swap | 8 GB + 2 GB swap |
| Disco | 60 GB NVMe | 100 a 160 GB NVMe |
| Sistema | Ubuntu 24.04 LTS | Ubuntu 24.04 LTS |

Containers de produção: `app` (PHP-FPM e Caddy), `worker` (filas `default`, `ai` e `ocr`),
`scheduler`, `pdf-service`, `db`, `redis`. Banco e Redis sem porta pública. Backup diário do
banco e dos arquivos para fora do VPS, com teste de restauração.

## Evolução

1. Monólito modular com eventos Laravel e fila Redis (agora).
2. Contratos de eventos versionados; notificações e sincronização com o PNCP em processos
   separados (primeiros clientes).
3. Módulos de IA e exportação em deploys próprios quando precisarem escalar sozinhos.
