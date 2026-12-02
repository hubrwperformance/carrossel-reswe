# Criador de Carrossel · reswe

Sistema para criar carrosséis de Instagram (1080×1350) com IA: logo, identidade visual em texto, referências em imagem, link com texto, prévia editável, download em PNG/ZIP e legenda pronta.

## Como o servidor atualiza

O projeto roda no VPS da Hostinger (Docker + Traefik), projeto `carrossel-reswe`.
Um serviço puxa este repositório do GitHub a cada 60 segundos.
**Fez commit na branch `main`? Em até 1 minuto o site está atualizado.**

Endereços:
- https://carrossel.srv2188891.hstgr.cloud
- https://carrossel.reswedigital.com (quando o DNS apontar para o VPS: registro A `carrossel` → `189.24.8.36`)

## Chave da IA e senha (não ficam no GitHub)

hPanel → VPS → Docker Manager → projeto `carrossel-reswe` → variáveis de ambiente:

- `ANTHROPIC_API_KEY`: chave criada em console.anthropic.com → API Keys
- `APP_PASSWORD`: senha que a equipe digita para entrar
- `MODEL`: modelo da IA (padrão `claude-sonnet-5-5`)

Depois de salvar, reinicie o projeto.

## Arquivos

- `index.html` — a página do sistema
- `api.php` — chama a IA no servidor (a chave fica escondida aqui)
- `vendor/` — bibliotecas para gerar PNG e ZIP
- `docker-compose.yml` — como o projeto roda no VPS
- `config.example.php` — alternativa para hospedagem comum (sem Docker)

## Custos

Cada carrossel gerado usa a API da Anthropic e é cobrado na conta dona da chave.
