# Roadmap

## Fase 0: fundação

- [x] Monólito modular em `app/Modules`
- [ ] Tenancy single database com identificação pelo usuário
- [ ] Login por sessão
- [ ] Credenciais de IA por tenant (BYOK) e log de uso
- [ ] Esquema de empresas (companies, CNAEs, QSA, snapshots)
- [ ] Editais escopados por tenant e por empresa
- [ ] Testes em PostgreSQL com teste de isolamento entre tenants
- [x] Fila com worker no Compose
- [x] `pdf-service` com endpoint `/pages` (classificação de página)
- [x] Compose e Dockerfile de produção, com `deploy.sh`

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
- [ ] Dados do certame (órgão, modalidade, data da sessão, exclusividade ME/EPP)
- [ ] Extração de lotes e itens via `pdf-service` e normalização com IA
- [ ] Cruzamento checklist × cofre × porte, com validade na data da sessão
- [ ] Avaliação de recall com o gabarito em `docs/evals/`

## Fase 4: proposta

- [ ] Tela de montagem da planilha por lote
- [ ] Validação contra o valor estimado e regras de arredondamento
- [ ] Exportação em XLSX, CSV e PDF
- [ ] Pacote de habilitação em ZIP ou PDF único

## Fase 5: comercial

- [ ] Notificações por WhatsApp e e-mail
- [ ] Sincronização com o PNCP e histórico de preços
- [ ] Declarações padrão preenchidas
- [ ] API pública com webhooks
