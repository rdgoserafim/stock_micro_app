<?php

namespace App;

use OpenApi\Attributes as OA;

/**
 * Arquivo dedicado às anotações globais do OpenAPI 3.0.
 * Usado pelo l5-swagger para gerar a documentação da API.
 */
#[OA\Info(
    title: 'Stock ERP — API',
    version: '1.0.0',
    description: 'API REST da aplicação Stock ERP. Todas as rotas (exceto /auth) exigem Bearer token Sanctum.',
    contact: new OA\Contact(email: 'suporte@stockerp.dev'),
)]
#[OA\Server(url: '/api/v1', description: 'API v1')]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT',
    description: 'Token Sanctum. Obtenha via POST /api/auth/login.',
)]

// ─── Schemas reutilizáveis ───────────────────────────────────────────────────

#[OA\Schema(
    schema: 'PaginationMeta',
    properties: [
        new OA\Property(property: 'current_page', type: 'integer', example: 1),
        new OA\Property(property: 'last_page',    type: 'integer', example: 5),
        new OA\Property(property: 'per_page',     type: 'integer', example: 15),
        new OA\Property(property: 'total',        type: 'integer', example: 70),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'ErrorValidation',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
        new OA\Property(property: 'errors',  type: 'object'),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'Product',
    properties: [
        new OA\Property(property: 'id',          type: 'integer', example: 1),
        new OA\Property(property: 'nome',        type: 'string',  example: 'Teclado Mecânico'),
        new OA\Property(property: 'custo_medio', type: 'number',  format: 'float', example: 120.50),
        new OA\Property(property: 'preco_venda', type: 'number',  format: 'float', example: 199.90),
        new OA\Property(property: 'estoque',     type: 'integer', example: 42),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'PurchaseItem',
    properties: [
        new OA\Property(property: 'product_id',     type: 'integer', example: 1),
        new OA\Property(property: 'nome',           type: 'string',  example: 'Teclado Mecânico'),
        new OA\Property(property: 'quantidade',     type: 'integer', example: 10),
        new OA\Property(property: 'preco_unitario', type: 'number',  format: 'float', example: 120.50),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'Purchase',
    properties: [
        new OA\Property(property: 'id',          type: 'integer', example: 1),
        new OA\Property(property: 'fornecedor',  type: 'string',  example: 'Distribuidora ABC'),
        new OA\Property(property: 'data_compra', type: 'string',  format: 'date', example: '2026-05-23'),
        new OA\Property(property: 'total',       type: 'number',  format: 'float', example: 1205.00),
        new OA\Property(property: 'itens',       type: 'array',
            items: new OA\Items(ref: '#/components/schemas/PurchaseItem'),
        ),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'SaleItem',
    properties: [
        new OA\Property(property: 'product_id',     type: 'integer', example: 1),
        new OA\Property(property: 'nome',           type: 'string',  example: 'Teclado Mecânico'),
        new OA\Property(property: 'quantidade',     type: 'integer', example: 2),
        new OA\Property(property: 'preco_unitario', type: 'number',  format: 'float', example: 199.90),
        new OA\Property(property: 'subtotal',       type: 'number',  format: 'float', example: 399.80),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'Sale',
    properties: [
        new OA\Property(property: 'id',         type: 'integer', example: 1),
        new OA\Property(property: 'cliente',    type: 'string',  example: 'Fulano da Silva'),
        new OA\Property(property: 'data_venda', type: 'string',  format: 'date', example: '2026-05-23'),
        new OA\Property(property: 'total',      type: 'number',  format: 'float', example: 399.80),
        new OA\Property(property: 'lucro',      type: 'number',  format: 'float', example: 158.80),
        new OA\Property(property: 'itens',      type: 'array',
            items: new OA\Items(ref: '#/components/schemas/SaleItem'),
        ),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
    ],
    type: 'object',
)]
class OpenApiSpec
{
    // Arquivo reservado para anotações globais do OpenAPI — não instanciar.
}
