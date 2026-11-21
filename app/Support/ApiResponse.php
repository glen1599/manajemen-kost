<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Bentuk respons JSON yang sama untuk semua endpoint REST API:
 *
 *   sukses: { "success": true,  "message": "...", "data": ..., "meta": {...}? }
 *   gagal : { "success": false, "message": "...", "errors": {...}? }
 */
final class ApiResponse
{
    /**
     * @param  JsonResource|array<mixed>|null  $data
     * @param  array<string, mixed>  $meta
     */
    public static function success(JsonResource|array|null $data = null, string $message = 'Berhasil.', int $status = 200, array $meta = []): JsonResponse
    {
        if ($data instanceof ResourceCollection && $data->resource instanceof LengthAwarePaginator) {
            $paginator = $data->resource;
            $meta += [
                'halaman' => $paginator->currentPage(),
                'per_halaman' => $paginator->perPage(),
                'total' => $paginator->total(),
                'halaman_terakhir' => $paginator->lastPage(),
            ];
        }

        $payload = [
            'success' => true,
            'message' => $message,
            'data' => $data instanceof JsonResource ? $data->resolve(request()) : $data,
        ];

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }

    /**
     * @param  array<string, list<string>>  $errors
     */
    public static function error(string $message, int $status, array $errors = []): JsonResponse
    {
        $payload = ['success' => false, 'message' => $message];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }
}
