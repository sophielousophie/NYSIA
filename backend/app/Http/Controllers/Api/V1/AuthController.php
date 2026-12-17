<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\VerifyEmailRequest;
use App\Http\Resources\UserResource;
use App\Services\AccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    public function __construct(private readonly AccountService $accounts) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->accounts->register($request->safe()->only(['name', 'email', 'password']));

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $token = $this->accounts->login($request->validated('email'), $request->validated('password'));

        return response()->json(['data' => [
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at->toIso8601String(),
            'user' => new UserResource($token->accessToken->tokenable),
        ]])->header('Cache-Control', 'no-store');
    }

    public function logout(Request $request): Response
    {
        $this->accounts->logout($request->user());

        return response()->noContent();
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $this->accounts->sendVerification($request->user());

        return response()->json(['message' => 'Si nécessaire, un lien de vérification a été envoyé.'], 202);
    }

    public function verifyEmail(VerifyEmailRequest $request): Response
    {
        $this->accounts->verifyEmail($request->validated('email'), $request->validated('token'));

        return response()->noContent();
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $this->accounts->forgotPassword($request->validated('email'));

        return response()->json(['message' => 'Si ce compte existe, un lien de réinitialisation a été envoyé.'], 202);
    }

    public function resetPassword(ResetPasswordRequest $request): Response
    {
        $this->accounts->resetPassword($request->validated());

        return response()->noContent();
    }
}
