# Football Hub

Aplicação full stack para consulta de campeonatos, partidas futuras
e resultados recentes de futebol.

O ambiente local foi inicializado com Docker Compose. A consulta a
campeonatos e partidas ainda não está implementada.

## Stack verificada neste ambiente

| Componente | Versão observada |
|---|---|
| PHP | 8.5.13 |
| Laravel Framework | 13.45.0 |
| Composer | 2.11.3 |
| Node.js | 24.23.0 |
| Vue.js | 3.5.46 |
| Vite | 8.4.1 |
| TypeScript | 6.0.3 |
| Tailwind CSS | 4.3.5 |
| MySQL | 8.4.13 |
| Pest | 4.7.8 |
| Laravel Pint | 1.32.3 |

## Pré-requisitos

- Docker Engine
- Docker Compose

Não é necessário PHP, Composer, Node.js ou MySQL instalados no host.

## Configuração inicial

```powershell
cd D:\Projetos\Football-hub
copy backend\.env.example backend\.env
```

Em seguida, gere a chave da aplicação após os containers subirem:

```powershell
docker compose exec backend php artisan key:generate
```

O arquivo `backend/.env.example` não contém credenciais de API externa.
As senhas locais do MySQL são apenas para o ambiente Docker deste projeto.

## Inicialização

```powershell
docker compose up -d
docker compose exec backend php artisan migrate
```

Aguarde o backend ficar `healthy` e o frontend responder em HTTP.

## Endereços locais

- Frontend: http://127.0.0.1:15173
- Backend: http://127.0.0.1:18081
- Saúde da API: http://127.0.0.1:18081/api/health
- MySQL: somente na rede interna do Compose (`database:3306`)

O Vite encaminha `/api` para o backend.

## Testes e verificações

```powershell
docker compose exec backend php artisan test
docker compose exec backend vendor/bin/pint --test
docker compose exec frontend npm run typecheck
docker compose exec frontend npm run lint
docker compose exec frontend npm run build
```

Os testes automatizados usam SQLite em memória e não alteram o banco
de desenvolvimento.

## Encerramento

```powershell
docker compose down
```

Os dados do MySQL permanecem no volume Docker `football-hub_football_hub_mysql`,
salvo se o volume for removido explicitamente.

## Status

Bootstrap do ambiente concluído. Integração com a API de futebol,
persistência de domínio e interface funcional ainda não foram
implementadas.
