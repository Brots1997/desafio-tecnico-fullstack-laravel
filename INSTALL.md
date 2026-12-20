# Instalação e execução

## Instalação com Docker (recomendado)

Requisito único: **Docker** (com Compose v2) em execução. Nada de PHP, Composer, Node ou MySQL na máquina: as dependências são instaladas dentro da imagem (PHP 8.3) e o banco é um container MySQL 8.

Um comando faz tudo, na ordem: constrói a imagem, **roda os testes em um container isolado**, **derruba esse container de teste** e só então sobe a aplicação (banco + web + worker). Se os testes falharem, a aplicação não sobe.

Linux / macOS:

```sh
./scripts/run.sh
```

Windows (PowerShell):

```powershell
.\scripts\run.ps1
```

Ao terminar: **http://localhost:8000** (login `ana@example.com` / `password`). O banco é migrado e populado pelos seeders automaticamente.

Outros comandos (mesmos nos dois scripts):

| Comando | O que faz |
|---|---|
| `run.sh` / `run.ps1` | testes → derruba o container de teste → sobe tudo |
| `run.sh test` | só roda os testes |
| `run.sh down` | para a aplicação, mantendo os dados do banco |
| `run.sh reset` | para a aplicação e apaga os dados do banco |

Serviços (`docker-compose.yml`): `db` (MySQL), `app` (servidor em :8000), `worker` (`queue:work`, obrigatório: sem ele nada é processado) e `test` (só no perfil de teste).

Observações:
- Os testes usam SQLite em memória e **não tocam no banco do compose**. O container de teste propositalmente não recebe variáveis `DB_*`.
- A `APP_KEY` do compose é uma chave de desenvolvimento. Para usar outra: `APP_KEY=base64:... ./scripts/run.sh`.
- Comandos dentro dos containers: `docker compose exec app php artisan tinker`, `docker compose logs -f worker`.

## Instalação manual (sem Docker)

Requisitos: PHP 8.2+ (o desafio pede 8.3+) com `pdo_mysql` e `pdo_sqlite`, Composer 2, MySQL 8, Node 18+.

```powershell
composer install
copy .env.example .env
php artisan key:generate
```

Crie um banco vazio, ajuste `DB_*` no `.env` e rode:

```powershell
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Em outro terminal, o worker (obrigatório):

```powershell
php artisan queue:work
```

Se o seu `.env` tiver `CACHE_STORE=redis` sem a extensão Redis, troque para `CACHE_STORE=database` (o `.env.example` já vem assim); senão o `queue:work` falha com `Class "Redis" not found`.

## Dados de demonstração (seeders)

`php artisan migrate:fresh --seed` recria o banco com:

| Usuário | E-mail | Senha |
|---|---|---|
| Ana Souza | ana@example.com | password |
| Bruno Lima | bruno@example.com | password |

e 4 departamentos mais 5 solicitações em estados diferentes:

| # | Dono | Estado | Para quê |
|---|---|---|---|
| 1 | Ana | rascunho incompleto | retomar rascunho |
| 2 | Ana | rascunho completo | enviar e ver o worker processar |
| 3 | Ana | processada | exemplo do README: 1350 / 650 / 700, 3 aprovadas, 1 reprovada |
| 4 | Bruno | processada | os 3 motivos de reprovação |
| 5 | Bruno | falha | testar o reprocessamento manual |

O seeder é idempotente: rodar `php artisan db:seed` de novo não duplica as solicitações.

## Fila

O processamento é assíncrono: o envio só muda o status para `pending` e põe um Job na fila. **Sem worker rodando, nada é processado.** A fila usa o driver `database`.

Configuração do Job (`app/Jobs/ProcessReimbursementJob.php`): 3 tentativas, intervalo de 10s e depois 60s, timeout de 120s.

## Endpoints (JSON, sessão autenticada)

Todos exigem login (Breeze, em `/login`; o cadastro em `/register` pede nome, e-mail, **CPF** e senha). `perPage` (1 a 100) pagina a listagem; sem ele devolve tudo. Valor de tipo errado em filtro ou corpo responde 422. Principais:

| Método | Rota | O que faz |
|---|---|---|
| GET/POST | `/reimbursements` | lista (filtros `status`, `processed_at`, `perPage`) / cria rascunho |
| GET/PUT/DELETE | `/reimbursements/{id}` | consulta / edita / exclui (só rascunho) |
| POST | `/reimbursements/{id}/steps/{1|2|3}` | valida só aquela etapa do wizard (200, ou 422 com os erros); não altera nada |
| POST | `/reimbursements/{id}/submit` | envia para a fila (202) |
| POST | `/reimbursements/{id}/reprocess` | reprocessa uma solicitação com falha (202) |
| GET/POST | `/expenses` | lista (`reimbursement_request_id`) / cria despesa |
| GET/PUT/DELETE | `/expenses/{id}` | consulta / edita / exclui (só em rascunho) |
| CRUD | `/departments`, `/users` | cadastros. Usuário exige `password` (mín. 8) e `cpf` válido; o CPF é gravado só com dígitos e **nunca é devolvido** nas respostas. Cada usuário só acessa o próprio cadastro (403 nos demais) |

Status: `draft` → `pending` → `processing` → `processed` ou `failed`.
Solicitação de outro usuário responde 404; alterar algo já enviado responde 409.

## Telas

Entre em `http://localhost:8000`, faça login e use o menu:

| Tela | URL | O que tem |
|---|---|---|
| Solicitações | `/app/reimbursements` | listagem, filtros (situação e período de criação), paginação, atualização automática enquanto houver item em processamento, "Continuar" nos rascunhos, "Reprocessar" nas falhas |
| Nova solicitação | `/app/reimbursements/new` | wizard de 3 etapas (identificação, despesas, revisão). O rascunho é salvo no banco; `/app/reimbursements/{id}/wizard` retoma de onde parou |
| Detalhes | `/app/reimbursements/{id}` | resultado da análise, totais consolidados, motivo de cada reprovação, histórico de tentativas, acompanhamento em tempo real |
| Departamentos | `/app/departments` | cadastro (criar, editar, excluir; não exclui departamento em uso) |

As telas são Blade + Alpine.js e chamam, por `fetch`, as mesmas rotas JSON da tabela acima. O CPF só aparece mascarado (`***.***.247-25`).

## Testes

```powershell
php vendor/bin/phpunit
```

(ou `php artisan test`; com Docker, `./scripts/run.sh test`). Os testes usam SQLite em memória (`phpunit.xml`) e a fila `sync`: **não tocam no seu MySQL**.

## Como reproduzir uma falha técnica

Falha técnica é um erro do sistema (banco, exceção), diferente de despesa reprovada, que é regra de negócio e termina em `processed`. Para forçar uma de verdade, com o worker real:

0. Comece de um banco limpo, pois a solicitação 2 precisa estar em rascunho (Docker: `docker compose exec app php artisan migrate:fresh --seed --force`).

1. Pare o worker (no Docker: `docker compose stop worker`) para a solicitação ficar na fila sem ser pega.

2. Envie a solicitação 2 (rascunho completo da Ana) e **quebre o banco** antes de o worker pegá-la (no Docker: `docker compose exec app php artisan tinker`):

   ```php
   auth()->setUser(App\Models\User::where('email', 'ana@example.com')->first());
   app(App\Services\Contracts\ReimbursementSubmissionServiceInterface::class)->submit(2);
   DB::statement('RENAME TABLE expenses TO expenses_tmp');
   ```

3. Suba o worker de novo (`docker compose start worker`, ou `php artisan queue:work`). Resultado esperado:
   - tentativa 1 falha → status volta a `pending`;
   - tentativas 2 e 3 após 10s e 60s;
   - esgotadas as 3, a solicitação vira `failed`;
   - `processing_attempts` guarda as 3 tentativas com a mensagem de erro (`Table '...expenses' doesn't exist`) e o log registra cada uma (Docker: `docker compose logs worker`; manual: `storage/logs/laravel.log`).

4. Conserte o problema e reprocesse:

   ```php
   DB::statement('RENAME TABLE expenses_tmp TO expenses');
   auth()->setUser(App\Models\User::where('email', 'ana@example.com')->first());
   app(App\Services\Contracts\ReimbursementSubmissionServiceInterface::class)->reprocess(2);
   ```

   (ou `POST /reimbursements/2/reprocess` logado como Ana). O worker processa, a tentativa 4 fica `succeeded` e a solicitação vira `processed`.

Sem MySQL, o mesmo comportamento é coberto pelo teste `test_falha_tecnica_registra_tentativas_e_permite_reprocessar`, que troca o analisador por um que lança exceção.

## Garantias de consistência (RF07)

- **Idempotência:** o Job só reserva a solicitação se ela estiver `pending` (com `lockForUpdate`); rodar duas vezes ou com dois workers não duplica resultado nem tentativa.
- **Transação:** despesas, totais e status final são gravados juntos; se algo falha, nada parcial fica salvo.
- **Envio duplo:** o `submit` trava a linha e só aceita `draft`; o segundo envio recebe 409.
- **Despacho após commit:** o Job só entra na fila depois que o status `pending` foi confirmado no banco.
