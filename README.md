# Stock ERP

Sistema ERP de gestão de estoque construído com **Laravel 12** (API REST) e **Vue 3** (SPA), desacoplados, containerizados via Docker.

## Stack

| Camada | Tecnologia |
|---|---|
| API | Laravel 12, PHP 8.2, Laravel Sanctum 4 |
| Frontend | Vue 3, Vite 5, Vue Router 4, Axios |
| Banco de dados | PostgreSQL 16 |
| Cache / Filas | Redis 7 |
| Documentação API | L5-Swagger (OpenAPI 3) |
| Testes | PHPUnit 11 |
| Infraestrutura | Docker Compose |

## Estrutura do Projeto

```
/
├── docker-compose.yml
├── setup.sh                        ← inicialização automatizada
├── backend/                        ← Laravel 12 API
│   ├── app/
│   │   ├── Actions/                ← operações atômicas de negócio
│   │   │   ├── CalculateAverageCost.php
│   │   │   ├── CalculateProfit.php
│   │   │   └── UpdateStock.php
│   │   ├── Http/
│   │   │   ├── Controllers/        ← Auth/, Dashboard/, Product/, Purchase/, Sale/
│   │   │   ├── Requests/           ← FormRequests por módulo (validação)
│   │   │   └── Resources/          ← API Resources (formatação JSON)
│   │   ├── Models/                 ← Stock/, Purchase/, Sale/, User, RefreshToken
│   │   └── Services/               ← ProductService, PurchaseService, SaleService
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/
│   └── tests/
│       ├── Unit/Actions/           ← testes das Actions isoladas
│       └── Feature/                ← Auth/, Dashboard/, Product/, Purchase/, Sale/
└── frontend/
    └── src/
        ├── router/                 ← Vue Router com navigation guard
        ├── services/               ← api.js (Axios), authService, …
        ├── stores/                 ← auth.js (estado reativo em memória)
        └── views/                  ← auth/, dashboard/, products/, purchases/, sales/
```

## Decisões Arquiteturais

### Backend

**Separação em Actions, Services e Controllers**

A lógica de negócio é distribuída em três camadas:

- **Actions** — operações atômicas e reutilizáveis sem dependências externas (`CalculateAverageCost`, `CalculateProfit`, `UpdateStock`). São facilmente testadas de forma unitária com mocks de modelo.
- **Services** — orquestram transações de banco de dados usando as Actions e os Models. Cada Service encapsula um aggregate root (produto, compra, venda).
- **Controllers** — delegam integralmente para Services; não contêm lógica de negócio.

**Transações atômicas**

`PurchaseService::create` e `SaleService::create` executam tudo dentro de `DB::transaction`, garantindo consistência entre as tabelas `products`, `purchases`/`sales` e seus itens. `lockForUpdate()` é usado nos produtos para evitar race condition em concorrência.

**Soft Delete em vendas**

`Sale` usa `SoftDeletes`. O cancelamento via `DELETE /api/v1/vendas/{id}` reverte o estoque de todos os itens e faz soft-delete — preservando histórico e integridade referencial.

**Cache de produtos**

`ProductService::listPaginated` armazena a primeira página de produtos no Redis por 5 minutos (chave `products:listing`). Toda operação que altera produtos (criação, compra, venda) invalida esse cache imediatamente via `invalidateCache()`.

**UUIDs para usuários**

O model `User` usa `HasUuids`, expondo IDs não sequenciais para evitar enumeração de recursos por atores externos.

**Documentação automática**

Os Controllers são anotados com atributos PHP 8 da OpenAPI (`#[OA\Get]`, `#[OA\Post]`, etc.) processados pelo L5-Swagger, gerando a especificação em `/api/documentation`.

### Frontend

**Estado de autenticação em memória**

O `access_token` é armazenado exclusivamente em memória (`stores/auth.js` — `reactive()`), nunca em `localStorage` ou `sessionStorage`, mitigando ataques XSS.

**Refresh token via cookie HttpOnly**

O refresh token é trafegado apenas em cookie `HttpOnly; SameSite=Strict`, inacessível ao JavaScript. O Axios é configurado com `withCredentials: true` para enviá-lo automaticamente.

**Renovação silenciosa de token**

O interceptor de resposta do Axios (`services/api.js`) captura respostas `401`, tenta um `POST /api/auth/refresh` automaticamente e repete a requisição original com o novo token. Se o refresh falhar, limpa o estado e redireciona para `/login`.

**Navigation Guard com refresh antecipado**

O `router/index.js` tenta um refresh silencioso na primeira navegação sem token em memória (ex.: após recarregar a página), permitindo sessões persistentes sem guardar o token no storage do browser.

## Autenticação

O fluxo segue o padrão **Access Token + Refresh Token via cookie HttpOnly**:

```
1. POST /api/auth/login
   ← access_token  (JSON, válido por padrão do Sanctum)
   ← Set-Cookie: refresh_token=<hash>; HttpOnly; SameSite=Strict  (7 dias)

2. Requisições autenticadas:
   → Authorization: Bearer <access_token>

3. POST /api/auth/refresh  (cookie enviado automaticamente)
   ← novo access_token
   ← novo cookie refresh_token (rotação de token)

4. POST /api/auth/logout
   → revoga personal_access_token e refresh_token do banco
   ← limpa cookie refresh_token
```

Tokens anteriores são **revogados** a cada login e a cada refresh — sem acumulação de tokens stale no banco.

## Regras de Negócio

### Custo Médio Ponderado (compra)

$$\text{novo\_custo\_medio} = \frac{(\text{estoque\_ant} \times \text{custo\_medio\_ant}) + (\text{qtd} \times \text{preco\_unit})}{\text{estoque\_ant} + \text{qtd}}$$

Calculado **antes** de atualizar o estoque, preservando os valores do momento da compra.

### Lucro por item (venda)

$$\text{lucro\_item} = (\text{preco\_unit\_venda} - \text{custo\_medio\_atual}) \times \text{quantidade}$$

### Estoque insuficiente

Antes de confirmar qualquer venda, o `SaleService` valida `produto.estoque >= quantidade`. Se qualquer item falhar, a transação é abortada integralmente (nenhum estoque é alterado) e a API retorna `HTTP 422`.

## Cobertura de Testes

Os testes rodam com SQLite em memória (configurado no `phpunit.xml`) e não requerem infraestrutura externa.

```bash
cd backend
php artisan test
```

ou com o container rodando

```bash
 docker exec -it backend php artisan test
```

**Resultado atual: 86 testes, 202 assertivas — 0 falhas.**

### Testes Unitários (`tests/Unit/`)

| Classe | Casos cobertos |
|---|---|
| `CalculateProfitTest` | Lucro positivo, zero e negativo; escala com quantidade; arredondamento para 4 casas |
| `CalculateAverageCostTest` | Primeira compra (estoque zero); recálculo ponderado; persistência no DB; proteção contra divisão por zero; arredondamento |
| `UpdateStockTest` | Incremento, decremento, zeragem, persistência, quantidade zero |

### Testes de Feature (`tests/Feature/`)

| Módulo | Casos cobertos |
|---|---|
| **Auth** | Login válido, credenciais inválidas, cookie de refresh, criação de refresh token no DB, renovação de token, token expirado, token inválido, logout, revogação de token |
| **Produtos** | Listagem autenticada, ordem alfabética, paginação, criação com persistência, todas as validações de entrada |
| **Compras** | Listagem, criação, atualização de estoque, custo médio na 1ª compra e recalculado, múltiplos produtos, criação de itens no DB, todas as validações |
| **Vendas** | Listagem, criação, cálculo de total e lucro, múltiplos produtos, estoque insuficiente (atomicidade), cancelamento com reversão de estoque, soft-delete, ausência na listagem após cancelamento, 404 em ID inexistente, todas as validações |
| **Dashboard** | Acesso negado sem auth, estrutura da resposta, zeros sem dados, contagem/soma de vendas, exclusão de vendas canceladas, cálculo de valor do estoque, limite de 10 últimas vendas |

## Endpoints API

### Autenticação (pública)

| Método | Rota | Descrição |
|---|---|---|
| `POST` | `/api/auth/login` | Login com e-mail e senha |
| `POST` | `/api/auth/refresh` | Renova access token via cookie |
| `POST` | `/api/auth/logout` | Encerra sessão (requer Bearer token) |

### Rotas Protegidas (`Authorization: Bearer <token>`)

| Método | Rota | Descrição |
|---|---|---|
| `GET` | `/api/v1/dashboard` | KPIs de vendas, estoque e últimas 10 vendas |
| `GET` | `/api/v1/produtos` | Listagem paginada de produtos |
| `POST` | `/api/v1/produtos` | Cadastrar produto |
| `GET` | `/api/v1/compras` | Listagem paginada de compras |
| `POST` | `/api/v1/compras` | Registrar compra (atualiza estoque e custo médio) |
| `GET` | `/api/v1/vendas` | Listagem paginada de vendas |
| `POST` | `/api/v1/vendas` | Registrar venda (valida estoque, calcula lucro) |
| `DELETE` | `/api/v1/vendas/{id}` | Cancelar venda (reverte estoque, soft delete) |

A documentação interativa completa (Swagger UI) está disponível em `http://localhost:8000/api/documentation`.

## Inicialização

### Pré-requisitos

- Docker e Docker Compose instalados

### Subindo o projeto

```bash
# 1. Copie os arquivos de ambiente
cp backend/.env.example backend/.env
cp frontend/.env.example frontend/.env

# 2. Suba os containers (build + migrations + seed automáticos)
docker compose up --build -d
```

> Ou execute `bash setup.sh` para automatizar os passos acima.

O entrypoint do container backend executa `php artisan migrate --force` e `php artisan db:seed --force` automaticamente na primeira inicialização.

### Credenciais padrão

| Campo | Valor |
|---|---|
| E-mail | `admin@stock.local` |
| Senha | `password` |

### Acesso

| Serviço | URL |
|---|---|
| Frontend | http://localhost:5173 |
| API | http://localhost:8000/api/v1 |
| Swagger UI | http://localhost:8000/api/documentation |
| PostgreSQL | localhost:**5433** (usuário: `stock_user`) |
| Redis | localhost:**6380** |

> As portas do PostgreSQL e Redis no host são **5433** e **6380** respectivamente para evitar conflito com instâncias locais.
