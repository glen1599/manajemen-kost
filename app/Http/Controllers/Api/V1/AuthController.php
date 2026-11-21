<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Autentikasi token (Laravel Sanctum) untuk aplikasi mobile.
 */
class AuthController extends Controller
{
    /**
     * @throws ValidationException
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $token = $user->createToken(
            $request->validated('nama_perangkat') ?? 'aplikasi-mobile',
            [$user->role->value],
            now()->addMinutes((int) config('sanctum.expiration')),
        );

        return ApiResponse::success([
            'token' => $token->plainTextToken,
            'tipe_token' => 'Bearer',
            'kedaluwarsa_pada' => $token->accessToken->expires_at?->toIso8601String(),
            'pengguna' => (new UserResource($user->load('tenant.activeContract.room')))->resolve($request),
        ], 'Berhasil masuk.');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::success(message: 'Berhasil keluar. Token sudah dicabut.');
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(new UserResource($request->user()->load('tenant.activeContract.room')));
    }
}
