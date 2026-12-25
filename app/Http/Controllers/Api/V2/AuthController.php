<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Api\V1\AuthController as V1;
use App\Http\Resources\V2\UserResource;

class AuthController extends V1
{
    protected string $resource = UserResource::class;
}
