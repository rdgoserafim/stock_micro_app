<?php

namespace App\Http\Controllers\Product;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Resources\ProductResource;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class ProductController extends Controller
{
    public function __construct(private readonly ProductService $productService) {}

    #[OA\Get(
        path: '/produtos',
        operationId: 'productIndex',
        summary: 'Listar produtos paginados',
        tags: ['Produtos'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Lista de produtos',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Product')),
                    new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
                ]),
            ),
            new OA\Response(response: 401, description: 'Nao autenticado'),
        ],
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        $page     = (int) $request->query('page', 1);
        $products = $this->productService->listPaginated($page);

        return ProductResource::collection($products);
    }

    #[OA\Post(
        path: '/produtos',
        operationId: 'productStore',
        summary: 'Criar produto',
        tags: ['Produtos'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['nome', 'preco_venda'],
                properties: [
                    new OA\Property(property: 'nome',        type: 'string', example: 'Teclado Mecanico'),
                    new OA\Property(property: 'preco_venda', type: 'number', format: 'float', example: 199.90),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 201, description: 'Produto criado',
                content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Product')]),
            ),
            new OA\Response(response: 422, description: 'Dados invalidos', content: new OA\JsonContent(ref: '#/components/schemas/ErrorValidation')),
            new OA\Response(response: 401, description: 'Nao autenticado'),
        ],
    )]
    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = $this->productService->create($request->validated());

        return (new ProductResource($product))
            ->response()
            ->setStatusCode(201);
    }
}
