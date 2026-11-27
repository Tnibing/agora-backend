<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Resources\UserResource;
use App\Services\Contracts\AuthServiceInterface;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\JsonResponse;

class AuthController extends Controller
{
    public function __construct(private AuthServiceInterface $authService) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        $tokenData = $this->authService->login($data['email'], $data['password']);

        return response()->json([
            'message' => 'Sesión iniciada',
            'user' => new UserResource($tokenData['user']),
            'token' => $tokenData['token'],
        ], 200);
    }

    public function logout(Request $request): JsonResponse
    {
        // Revoke the token used for this request so it can no longer be used.
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesión cerrada']);
    }
}
