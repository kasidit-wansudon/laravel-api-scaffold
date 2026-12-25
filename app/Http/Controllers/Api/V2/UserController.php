<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Api\V1\UserController as V1;
use App\Http\Resources\V2\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Only what changed since v1: another shape of the user, and lists that are read by cursor. */
class UserController extends V1
{
    protected string $resource = UserResource::class;

    public function index(Request $request): JsonResponse
    {
        return $this->page($this->paginateByCursor($request, User::query()), $this->resource);
    }
}
