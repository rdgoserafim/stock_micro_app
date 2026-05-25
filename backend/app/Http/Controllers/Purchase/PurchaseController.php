<?php

namespace App\Http\Controllers\Purchase;

use App\Http\Controllers\Controller;
use App\Http\Requests\Purchase\StorePurchaseRequest;
use App\Http\Resources\PurchaseResource;
use App\Services\PurchaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class PurchaseController extends Controller
{
    public function __construct(private readonly PurchaseService $purchaseService) {}

    #[OA\Get(
        path: '/compras',
        operationId: 'purchaseIndex',
        summary: 'Listar compras paginadas',
        tags: ['Compras'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Lista de compras',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Purchase')),
                    new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
                ]),
            ),
            new OA\Response(response: 401, description: 'Nao autenticado'),
        ],
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        $purchases = $this->purchaseService->listPaginated(15);

        return PurchaseResource::collection($purchases);
    }

    #[OA\Post(
        path: '/compras',
        operationId: 'purchaseStore',
        summary: 'Registrar compra',
        tags: ['Compras'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['fornecedor', 'produtos'],
                properties: [
                    new OA\Property(property: 'fornecedor', type: 'string', example: 'Distribuidora ABC'),
                    new OA\Property(property: 'produtos', type: 'array',
                        items: new OA\Items(properties: [
                            new OA\Property(property: 'id',             type: 'integer', example: 1),
                            new OA\Property(property: 'quantidade',     type: 'integer', example: 10),
                            new OA\Property(property: 'preco_unitario', type: 'number',  format: 'float', example: 120.50),
                        ], type: 'object'),
                    ),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 201, description: 'Compra registrada',
                content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Purchase')]),
            ),
            new OA\Response(response: 422, description: 'Dados invalidos', content: new OA\JsonContent(ref: '#/components/schemas/ErrorValidation')),
            new OA\Response(response: 401, description: 'Nao autenticado'),
        ],
    )]
    public function store(StorePurchaseRequest $request): JsonResponse
    {
        $purchase = $this->purchaseService->create($request->validated());

        return (new PurchaseResource($purchase))
            ->response()
            ->setStatusCode(201);
    }
}
