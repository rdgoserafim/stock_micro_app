<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Sale\Sale;
use App\Models\Stock\Product;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class DashboardController extends Controller
{
    #[OA\Get(
        path: '/dashboard',
        operationId: 'dashboardIndex',
        summary: 'Resumo do sistema',
        description: 'Retorna KPIs de vendas (total, receita, lucro), resumo do estoque (quantidade e valor) e as ultimas 10 vendas.',
        tags: ['Dashboard'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Dados do dashboard',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'object', properties: [
                            new OA\Property(property: 'vendas', type: 'object', properties: [
                                new OA\Property(property: 'total_vendas',  type: 'integer', example: 120),
                                new OA\Property(property: 'receita_total', type: 'number',  format: 'float', example: 24500.00),
                                new OA\Property(property: 'lucro_total',   type: 'number',  format: 'float', example: 8200.00),
                            ]),
                            new OA\Property(property: 'estoque', type: 'object', properties: [
                                new OA\Property(property: 'quantidade_total', type: 'integer', example: 340),
                                new OA\Property(property: 'valor_total',      type: 'number',  format: 'float', example: 41800.00),
                            ]),
                            new OA\Property(property: 'ultimas_vendas', type: 'array', items: new OA\Items(ref: '#/components/schemas/Sale')),
                        ]),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Nao autenticado'),
        ],
    )]
    public function index(): JsonResponse
    {
        // Resumo de vendas (excluindo soft-deleted)
        $vendasResumo = Sale::query()
            ->selectRaw('COUNT(*) as total_vendas, COALESCE(SUM(total), 0) as receita_total, COALESCE(SUM(lucro), 0) as lucro_total')
            ->first();

        // Resumo do estoque
        $estoqueResumo = Product::query()
            ->selectRaw('COALESCE(SUM(estoque), 0) as quantidade_total, COALESCE(SUM(estoque * custo_medio), 0) as valor_total')
            ->first();

        // Ultimas 10 vendas
        $ultimasVendas = Sale::query()
            ->orderByDesc('created_at')
            ->limit(10)
            ->get(['id', 'cliente', 'data_venda', 'total', 'lucro', 'created_at'])
            ->map(fn ($s) => [
                'id'         => $s->id,
                'cliente'    => $s->cliente,
                'data_venda' => $s->data_venda?->format('Y-m-d'),
                'total'      => (float) $s->total,
                'lucro'      => (float) $s->lucro,
            ]);

        return response()->json([
            'data' => [
                'vendas' => [
                    'total_vendas'  => (int) $vendasResumo->total_vendas,
                    'receita_total' => (float) $vendasResumo->receita_total,
                    'lucro_total'   => (float) $vendasResumo->lucro_total,
                ],
                'estoque' => [
                    'quantidade_total' => (int) $estoqueResumo->quantidade_total,
                    'valor_total'      => (float) $estoqueResumo->valor_total,
                ],
                'ultimas_vendas' => $ultimasVendas,
            ],
        ]);
    }
}
