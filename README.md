# Football Hub

Aplicação full stack do desafio técnico DataBite: consulta de campeonatos, próximas partidas e resultados recentes, com pesquisa de times.

O frontend consome exclusivamente a API REST própria (Laravel). A Football-Data.org v4 é chamada só pelo backend, com cache, cota e fallback para o MySQL.

Repositório: [https://github.com/andsous/football-hub](https://github.com/andsous/football-hub)

## Objetivo

Permitir que um avaliador, com Docker e um token gratuito, suba o ambiente, escolha um campeonato ou um time e veja fixtures e resultados com data em Brasília, placar quando encerrado e indicação quando os dados estiverem desatualizados.

## Funcionalidades

- Listar e selecionar os campeonatos configurados.
- Ver próximas partidas e resultados recentes do campeonato.
- Pesquisar time por nome (parcial); se houver várias correspondências, a escolha é explícita.
- Ver próximas partidas e resultados do time.
- Mandante, visitante, data/hora, competição, placar final e estádio quando a API fornecer.
- Filtros locais de período e, no contexto de time, mando de campo (sem nova chamada HTTP).
- Navegação persistente na URL (`championship`, `team`, `view`, `period`, `venue`).
- Aviso de dados desatualizados (`stale`) e de cobertura incompleta (`complete`).

Não há autenticação de usuário, painel administrativo nem classificação de tabela.

## Stack (versões observadas neste ambiente)

| Componente | Versão |
|---|---|
| PHP | 8.5.13 (imagem Docker) |
| Laravel Framework | 13.45.0 |
| Vue.js | 3.5.46 |
| TypeScript | 6.0.3 |
| Vite | 8.4.1 |
| Tailwind CSS | 4.3.5 |
| Node.js | 24.23.0 |
| MySQL | 8.4.13 |
| Pest | 4.7.8 |
| Laravel Pint | 1.32.3 |
| Vitest | 5.1.2 |
| Playwright | 1.65.2 (Chromium) |
| Docker Compose | projeto `football-hub` |

## Arquitetura

Monólito em um repositório, dois processos:

- `backend/` — Laravel 13. Controllers HTTP, Form Requests, Resources, `Integrations/Football` (cliente v4) e `Services/Football` (sincronização, cache, classificação, fallback).
- `frontend/` — Vue 3 + TypeScript strict. Consome `/api` via proxy do Vite. Sem Vue Router, Pinia ou Axios.
- `compose.yaml` — `database` (MySQL, sem porta no host), `backend` (`127.0.0.1:18081`) e `frontend` (`127.0.0.1:15173`). O serviço `playwright` existe só no perfil `e2e` e não sobe no `up` padrão.

Identificadores públicos da API própria são os `id` internos do Eloquent, não o `external_id` da Football-Data.org.

## Pré-requisitos

- Docker Engine e Docker Compose.
- Token gratuito da [Football-Data.org](https://www.football-data.org/client/register).

PHP, Composer, Node.js e MySQL **não** precisam estar instalados no host.

## Instalação

```bash
git clone https://github.com/andsous/football-hub.git
cd football-hub
cp backend/.env.example backend/.env
```

No Windows (PowerShell): `Copy-Item backend\.env.example backend\.env`.

Edite `backend/.env` e preencha **somente**:

```env
FOOTBALL_API_TOKEN=seu_token
```

As senhas MySQL do `.env.example` servem ao Compose deste projeto. Não altere `DB_HOST=database` se for usar o Docker.

```bash
docker compose up -d --build
docker compose exec backend php artisan key:generate
docker compose exec backend php artisan migrate
```

Aguarde o backend ficar `healthy`. O frontend instala dependências com `npm ci` na primeira subida, se o volume ainda não tiver o Vite.

Não há seeders: campeonatos, times e partidas entram pela sincronização sob demanda com a API externa.

## Endereços

| Serviço | URL |
|---|---|
| Interface | http://127.0.0.1:15173 |
| API Laravel | http://127.0.0.1:18081 |
| Saúde da aplicação (HTML 200) | http://127.0.0.1:18081/up |
| Saúde da API | http://127.0.0.1:18081/api/health |

O Vite encaminha `/api` do frontend para `http://backend:8000`. O MySQL não é publicado no host.

## Token da Football-Data.org

1. Cadastre-se em [football-data.org/client/register](https://www.football-data.org/client/register).
2. Copie o token do painel (plano gratuito).
3. Grave em `FOOTBALL_API_TOKEN` no `backend/.env` (nunca no frontend, no Git ou no README).
4. Recrie o processo do backend se o token for definido depois do `up`: `docker compose restart backend`.

O cliente envia o header `X-Auth-Token`. Sem token válido, a primeira sincronização falha; se já houver snapshot no MySQL, a API própria devolve esses dados com `stale: true`.

## API REST

Prefixo: `/api`. Envelope padrão: `{ "data": ..., "meta": { "stale", "source", "last_synced_at", "complete", ... } }`.

`source` pode ser `live`, `cache` ou `database`. Respostas de partidas incluem `window_from` e `window_to` (janela UTC da última sincronização). Endpoints de time incluem `meta.team`.

| Método | Rota | Função |
|---|---|---|
| GET | `/api/championships` | Campeonatos persistidos da cobertura configurada |
| GET | `/api/championships/{id}/fixtures` | Próximas partidas (`SCHEDULED` / `TIMED` e data futura) |
| GET | `/api/championships/{id}/results` | Resultados (`FINISHED`) |
| GET | `/api/teams/search?q=` | Pesquisa (1–64 caracteres, até 20 itens) |
| GET | `/api/teams/{id}/fixtures` | Próximas partidas do time |
| GET | `/api/teams/{id}/results` | Resultados do time |
| GET | `/api/health` | `{ "status": "ok" }` |

`{id}` é o identificador interno. HTTP 200 inclui lista vazia válida. 404: campeonato/time fora do catálogo. 422: `q` inválido. 503: fornecedor indisponível e sem snapshot utilizável.

Exemplo — listagem (trecho ilustrativo; `id` muda por instalação):

```http
GET /api/championships
```

```json
{
  "data": [
    {
      "id": 1,
      "name": "Campeonato Brasileiro Série A",
      "code": "BSA",
      "country": "Brazil",
      "emblem_url": "https://crests.football-data.org/bsa.png"
    }
  ],
  "meta": {
    "stale": false,
    "source": "cache",
    "last_synced_at": "2026-12-03T14:46:44Z",
    "complete": true
  }
}
```

Os `id` acima foram observados nesta instalação; em outro banco eles podem diferir. `country` pode vir `null` (ex.: Premier League neste snapshot). A La Liga aparece como `Primera Division` (`PD`), nome devolvido pelo fornecedor.

Exemplo — pesquisa e partida:

```http
GET /api/teams/search?q=United
GET /api/championships/2/results
```

```json
{
  "id": 89,
  "championship": { "id": 2, "name": "Premier League", "code": "PL" },
  "home_team": {
    "id": 36,
    "name": "AFC Bournemouth",
    "crest_url": "https://crests.football-data.org/bournemouth.png"
  },
  "away_team": {
    "id": 37,
    "name": "Brighton & Hove Albion FC",
    "crest_url": "https://crests.football-data.org/397.png"
  },
  "scheduled_at": "2026-12-02T20:15:00Z",
  "status": "FINISHED",
  "venue": null,
  "score": { "home": 0, "away": 0 }
}
```

Exemplo observado em `GET /api/championships/2/results` nesta instalação (03/12/2026). `venue` nulo e placar `0` são valores reais do contrato.

`venue` vem `null` quando o fornecedor não envia estádio nas listagens utilizadas. Placar `0` é valor válido; `null` significa ausência.

## Testes

Nenhuma suíte chama a Football-Data.org. O Playwright intercepta a API própria (`page.route`); requisições `/api` não previstas falham o teste.

| Camada | Ferramenta | Isolamento | Resultado observado |
|---|---|---|---|
| Domínio e REST | Pest | SQLite `:memory:`, `Http::fake`, token `test-token` | 88 testes, 398 assertions |
| Persistência | Pest suíte `Mysql` | somente `football_hub_testing` | 10 testes |
| Frontend | Vitest | jsdom, relógio controlado | 39 testes (substitui `verify-filters` / `verify-navigation`) |
| Navegador | Playwright Chromium | API simulada, sem MySQL de desenvolvimento | 16 testes |

Playwright com interceptação **não** substitui uma instalação limpa Vue↔Laravel.

```bash
docker compose exec backend vendor/bin/pint --test
docker compose exec backend php artisan test
docker compose exec backend php artisan test --testsuite=Mysql
docker compose exec frontend npm run typecheck
docker compose exec frontend npm run lint
docker compose exec frontend npm run format:check
docker compose exec frontend npm test
docker compose exec frontend npm run build
docker compose --profile e2e run --rm playwright
```

CI: `.github/workflows/ci.yml` (push/pull_request, `contents: read`). **Ainda não houve execução na plataforma GitHub.** Sem deploy automático. Sem credenciais reais no workflow (`FOOTBALL_API_TOKEN=test-token`).

## Persistência, cache e disponibilidade

Tabelas: `championships`, `teams`, `matches`, `resource_syncs`, mais o cache database do Laravel. Partidas, times e campeonatos têm `external_id` **único**; sincronização faz upsert por esse identificador (atualiza status, placar e horário sem duplicar).

Cache (marcador de validade, não a coleção JSON):

| Recurso | TTL padrão |
|---|---|
| Campeonatos | 86400 s (24 h) |
| Catálogo de times por competição | 86400 s |
| Partidas por campeonato | 600 s (10 min) |
| Partidas por time | 600 s |

Locks de sincronização: 30 s, espera máxima 1 s. Cota local: **10 tentativas por 60 s** no cliente HTTP, alinhada ao plano gratuito. HTTP 429 não é retentado imediatamente.

Se o fornecedor falhar e existir snapshot, a API responde 200 com `stale: true` e `source: database`. Sem snapshot: 503. Lista vazia após sincronização bem-sucedida **não** é erro.

Datas: gravadas e classificadas em UTC; a API serializa ISO-8601 com `Z`; a interface converte para `America/Sao_Paulo`.

## Campeonatos suportados

Configuração: `FOOTBALL_SUPPORTED_COMPETITIONS` (padrão `BSA,PL,PD,BL1,SA`).

| Código | Competição |
|---|---|
| BSA | Campeonato Brasileiro Série A |
| PL | Premier League |
| PD | La Liga |
| BL1 | Bundesliga |
| SA | Serie A (Itália) |

A cobertura é só configuração (`config/football.php` / `.env`). Incluir outro código exige que o plano da Football-Data.org libere `/competitions/{code}/teams` e `/matches` nesse recurso. O catálogo `GET /competitions` do fornecedor lista mais itens; o Hub persiste apenas os códigos configurados.

## Limitações

- Plano gratuito: cerca de **10 requisições por minuto**. A aplicação impõe o mesmo teto localmente.
- Estádios frequentemente ausentes nas respostas de listagem usadas; a UI omite o campo.
- Sincronização de partidas na janela `now(UTC) ± 30 dias` (`FOOTBALL_PAST_DAYS` / `FOOTBALL_FUTURE_DAYS`). Fora dessa janela o banco não é um arquivo histórico completo.
- É legítimo não haver próximas partidas (intervalo sem jogos, janela esgotada ou calendário ainda não publicado).
- Somente os cinco códigos configurados.
- `/?team=` usa o `id` interno desta instalação; não copie a URL entre bancos diferentes.
- Partidas em andamento não entram em resultados (RN01/RN02).
- GitHub Actions está no repositório, mas o workflow **não** foi executado remotamente nesta entrega.

## Encerramento

```bash
docker compose down
```

O volume `football_hub_mysql` permanece, a menos que seja removido explicitamente (`docker compose down -v` apaga os dados — não use isso no fluxo normal de avaliação).
