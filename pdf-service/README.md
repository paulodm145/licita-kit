# pdf-service

Serviço interno em Python para o que o PHP não faz bem com PDF: classificar páginas,
extrair tabelas, OCR e juntar arquivos. Não tem banco nem estado e não fica exposto fora da
rede do Compose.

O Laravel envia o caminho do arquivo **relativo ao disco privado** (`storage/app/private`),
montado aqui em `PDF_ROOT` (`/data`) somente para leitura.

## Endpoints

| Método | Rota | Descrição |
| --- | --- | --- |
| GET | `/health` | Verificação de saúde |
| POST | `/pages` | Classifica cada página: texto, escaneada (precisa de OCR) ou em branco |

Exemplo:

```bash
curl -X POST http://pdf-service:8001/pages \
  -H 'Content-Type: application/json' \
  -d '{"path": "tenants/1/editais/edital.pdf"}'
```

## Testes

```bash
pip install -r requirements-dev.txt
python -m pytest
```

Bibliotecas com licença AGPL (como PyMuPDF) não entram neste serviço.
