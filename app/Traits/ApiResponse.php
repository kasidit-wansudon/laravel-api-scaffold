<?php

namespace App\Traits;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

trait ApiResponse
{
    protected function success(mixed $data = null, int $status = 200, array $meta = []): JsonResponse
    {
        return new JsonResponse(
            ['success' => true, 'data' => $data] + ($meta ? ['meta' => $meta] : []),
            $status,
            options: JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }

    protected function error(string $message, int $status, array $errors = [], array $headers = [], array $extra = []): JsonResponse
    {
        return new JsonResponse(
            ['success' => false, 'message' => $message] + ($errors ? ['errors' => $errors] : []) + $extra,
            $status,
            $headers,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }

    /** @param class-string<JsonResource> $resource */
    protected function page(LengthAwarePaginator|CursorPaginator $page, string $resource): JsonResponse
    {
        $pagination = $page instanceof CursorPaginator
            ? [
                'per_page' => $page->perPage(),
                'next_cursor' => $page->nextCursor()?->encode(),
                'prev_cursor' => $page->previousCursor()?->encode(),
            ]
            : [
                'total' => $page->total(),
                'per_page' => $page->perPage(),
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
            ];

        return $this->success($resource::collection($page->items()), meta: ['pagination' => $pagination]);
    }
}
