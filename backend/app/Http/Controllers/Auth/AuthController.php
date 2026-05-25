<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\RefreshToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class AuthController extends Controller
{
    private const REFRESH_TOKEN_COOKIE   = 'refresh_token';
    private const REFRESH_TOKEN_TTL_DAYS = 7;

    #[OA\Post(
        path: '/api/auth/login',
        operationId: 'authLogin',
        summary: 'Autenticar usuário',
        description: 'Autentica com e-mail e senha. Retorna access_token e seta cookie HttpOnly com refresh_token.',
        tags: ['Auth'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'password'],
                properties: [
                    new OA\Property(property: 'email',    type: 'string', format: 'email',    example: 'admin@example.com'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'secret'),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Login bem-sucedido',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'access_token', type: 'string', example: '1|abc...'),
                        new OA\Property(property: 'user', type: 'object', properties: [
                            new OA\Property(property: 'name',  type: 'string', example: 'Admin'),
                            new OA\Property(property: 'email', type: 'string', example: 'admin@example.com'),
                        ]),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Credenciais invalidas', content: new OA\JsonContent(ref: '#/components/schemas/ErrorValidation')),
        ],
    )]
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => ['Credenciais invalidas.'],
            ]);
        }

        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Revoga todos os tokens anteriores deste usuario
        $user->tokens()->delete();
        $user->refreshTokens()->delete();

        $accessToken  = $user->createToken('access-token')->plainTextToken;
        $refreshPlain = $this->issueRefreshToken($user->id);

        return response()
            ->json([
                'access_token' => $accessToken,
                'user'         => ['name' => $user->name, 'email' => $user->email],
            ])
            ->withCookie($this->refreshCookie($refreshPlain));
    }

    #[OA\Post(
        path: '/api/auth/refresh',
        operationId: 'authRefresh',
        summary: 'Renovar access token',
        description: 'Usa o cookie refresh_token (HttpOnly) para emitir um novo access_token.',
        tags: ['Auth'],
        responses: [
            new OA\Response(response: 200, description: 'Token renovado',
                content: new OA\JsonContent(properties: [new OA\Property(property: 'access_token', type: 'string', example: '2|xyz...')]),
            ),
            new OA\Response(response: 401, description: 'Refresh token ausente ou invalido'),
        ],
    )]
    public function refresh(Request $request): JsonResponse
    {
        $plain = $request->cookie(self::REFRESH_TOKEN_COOKIE);

        if (! $plain) {
            return response()->json(['message' => 'Refresh token ausente.'], 401);
        }

        $hashed = hash('sha256', $plain);
        $record = RefreshToken::valid()->where('token', $hashed)->first();

        if (! $record) {
            return response()->json(['message' => 'Refresh token invalido ou expirado.'], 401);
        }

        $user = $record->user;

        // Revoga tokens anteriores e emite novos
        $user->tokens()->delete();
        $record->delete();

        $accessToken  = $user->createToken('access-token')->plainTextToken;
        $refreshPlain = $this->issueRefreshToken($user->id);

        return response()
            ->json([
                'access_token' => $accessToken,
                'user'         => ['name' => $user->name, 'email' => $user->email],
            ])
            ->withCookie($this->refreshCookie($refreshPlain));
    }

    #[OA\Post(
        path: '/api/auth/logout',
        operationId: 'authLogout',
        summary: 'Encerrar sessao',
        tags: ['Auth'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Sessao encerrada',
                content: new OA\JsonContent(properties: [new OA\Property(property: 'message', type: 'string', example: 'Sessao encerrada com sucesso.')]),
            ),
            new OA\Response(response: 401, description: 'Nao autenticado'),
        ],
    )]
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        $user->currentAccessToken()->delete();
        $user->refreshTokens()->delete();

        return response()
            ->json(['message' => 'Sessao encerrada com sucesso.'])
            ->withCookie(cookie()->forget(self::REFRESH_TOKEN_COOKIE));
    }

    // -------------------------------------------------------------------------

    private function issueRefreshToken(string $userId): string
    {
        $plain  = Str::random(64);
        $hashed = hash('sha256', $plain);

        RefreshToken::create([
            'user_id'    => $userId,
            'token'      => $hashed,
            'expires_at' => now()->addDays(self::REFRESH_TOKEN_TTL_DAYS),
        ]);

        return $plain;
    }

    private function refreshCookie(string $plain): \Symfony\Component\HttpFoundation\Cookie
    {
        return cookie(
            self::REFRESH_TOKEN_COOKIE,
            $plain,
            60 * 24 * self::REFRESH_TOKEN_TTL_DAYS,
            '/',
            null,
            (bool) env('SESSION_SECURE_COOKIE', false),
            true,
            false,
            'Strict'
        );
    }
}
