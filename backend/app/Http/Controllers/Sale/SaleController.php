<?php

namespace App\Http\Controllers\Sale;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sale\StoreSaleRequest;
use App\Http\Resources\SaleResource;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class SaleController extends Controller
{
    public function __construct(private readonly SaleService $saleService) {}

    #[OA\Get(
        path: '/vendas',
        operationId: 'saleIndex',
        summary: 'Listar vendas paginadas',
        tags: ['Vendas'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Lista de vendas',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Sale')),
                    new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
                ]),
            ),
            new OA\Response(response: 401, description: 'Nao autenticado'),
        ],
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        $sales = $this->saleService->listPaginated(15);

        return SaleResource::collection($sales);
    }

    #[OA\Post(
        path: '/vendas',
        operationId: 'saleStore',
        summary: 'Registrar venda',
        tags: ['Vendas'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['cliente', 'produtos'],
                properties: [
                    new OA\Property(property: 'cliente', type: 'string', example: 'Fulano da Silva'),
                    new OA\Property(property: 'produtos', type: 'array',
                        items: new OA\Items(properties: [
                            new OA\Property(property: 'id',             type: 'integer', example: 1),
                            new OA\Property(property: 'quantidade',     type: 'integer', example: 2),
                            new OA\Property(property: 'preco_unitario', type: 'number',  format: 'float', example: 199.90),
                        ], type: 'object'),
                    ),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 201, description: 'Venda registrada',
                content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Sale')]),
            ),
            new OA\Response(response: 422, description: 'Dados invalidos / estoque insuficiente', content: new OA\JsonContent(ref: '#/components/schemas/ErrorValidation')),
            new OA\Response(response: 401, description: 'Nao autenticado'),
        ],
    )]
    public function store(StoreSaleRequest $request): JsonResponse
    {
        $sale = $this->saleService->create($request->validated());

        return (new SaleResource($sale))
            ->response()
            ->setStatusCode(201);
    }

    #[OA\Delete(
        path: '/vendas/{id}',
        operationId: 'saleDestroy',
        summary: 'Cancelar venda',
        description: 'Cancela (soft-delete) a venda e reverte o estoque dos itens.',
        tags: ['Vendas'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Venda cancelada',
                content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Venda cancelada com sucesso.')]),
            ),
            new OA\Response(response: 404, description: 'Venda nao encontrada'),
            new OA\Response(response: 401, description: 'Nao autenticado'),
        ],
    )]
    public function destroy(int $id): JsonResponse
    {
        $this->saleService->cancel($id);

        return response()->json(['message' => 'Venda cancelada com sucesso.']);
    }
}
