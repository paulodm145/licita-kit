# Roadmap

## Fase 0: fundação

- [x] Monólito modular em `app/Modules`
- [x] Tenancy single database com identificação pelo usuário
- [x] Login por sessão
- [x] Credenciais de IA por tenant (BYOK)
- [ ] Log de uso de IA por tenant
- [ ] Esquema de empresas (companies, CNAEs, QSA, snapshots)
- [x] Editais escopados por tenant
- [ ] Editais vinculados a uma empresa
- [x] Testes em PostgreSQL com teste de isolamento entre tenants
- [x] Fila com worker no Compose
- [x] `pdf-service` com endpoint `/pages` (classificação de página)
- [x] Compose e Dockerfile de produção, com `deploy.sh`

## Radar e alertas (antecipado)

- [x] Notificações por e-mail, Telegram e push (ntfy)
- [x] Buscas salvas no PNCP com filtros e agenda cron
- [x] Alerta de editais novos
- [ ] Tela do radar e das notificações no front-end
- [ ] Importar o PDF do edital direto do PNCP para análise

## Fase 1: empresa

- [ ] Consulta de CNPJ (BrasilAPI com fallback) e snapshot
- [ ] Porte e confirmação da faixa de faturamento
- [ ] Alerta de CNAE incompatível com o objeto do lote

## Fase 2: cofre de documentos

- [ ] Upload de certidões e documentos com tipo, emissão e validade
- [ ] Extração de validade com confirmação do usuário
- [ ] OCR para documentos escaneados
- [ ] Links de emissão das certidões
- [ ] Alertas de vencimento

## Fase 3: edital

- [ ] Ingestão e análise em fila, com progresso na interface
- [x] Numeração das cláusulas (item e página) guardada em cada pedaço do texto
- [ ] Dados do certame (órgão, modalidade, data da sessão, exclusividade ME/EPP)
- [ ] Extração de lotes e itens via `pdf-service` e normalização com IA
- [ ] Cruzamento checklist × cofre × porte, com validade na data da sessão
- [ ] Avaliação de recall com o gabarito em `docs/evals/`

## Fase 4: proposta

- [ ] Tela de montagem da planilha por lote
- [ ] Validação contra o valor estimado e regras de arredondamento
- [ ] Exportação em XLSX, CSV e PDF
- [ ] Pacote de habilitação em ZIP ou PDF único

## Fase 5: inteligência do certame

Especificação em [docs/specs/insight.md](specs/insight.md).

- [x] Faixa de lance (verde, amarela, vermelha) a partir do custo e do critério do edital
- [ ] Kit de exequibilidade pronto antes da sessão
- [x] Varredura profunda do edital com item, página e trecho verificados
- [x] Calculadora de prazos (impugnação, recurso, contrarrazões) em dias úteis
- [ ] Registro de lances da ata e sugestão de recurso
- [ ] Telas do Insight no front-end
- [ ] Histórico de preços homologados no PNCP

## Fase 6: comercial

- [ ] Notificações por WhatsApp
- [ ] Declarações padrão preenchidas
- [ ] API pública com webhooks
