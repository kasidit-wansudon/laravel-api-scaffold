<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    protected string $resource = UserResource::class;

    public function index(Request $request): JsonResponse
    {
        return $this->page($this->paginate($request, User::query()), $this->resource);
    }

    public function show(User $user): JsonResponse
    {
        return $this->success(new $this->resource($user));
    }

    public function store(UserRequest $request): JsonResponse
    {
        return $this->success(new $this->resource(User::create($request->validated())), 201);
    }

    public function update(UserRequest $request, User $user): JsonResponse
    {
        $user->fill($request->validated());

        DB::transaction(function () use ($user) {
            if ($user->isDirty(['is_admin', 'is_active']) && ! ($user->is_admin && $user->is_active)) {
                $this->keepAnAdmin($user);
            }

            // A new password or a disabled account ends all sessions of that user.
            if ($user->isDirty('password') || ! $user->is_active) {
                $user->tokens()->delete();
            }

            $user->save();
        });

        return $this->success(new $this->resource($user));
    }

    public function destroy(User $user): JsonResponse
    {
        DB::transaction(function () use ($user) {
            $this->keepAnAdmin($user);
            $user->tokens()->delete();
            $user->delete();
        });

        return $this->success();
    }

    /** Locks all administrators: two of them who remove each other at the same moment have to queue. */
    private function keepAnAdmin(User $leaving): void
    {
        $admins = User::where(['is_admin' => true, 'is_active' => true])->orderBy('id')->lockForUpdate()->pluck('id');

        abort_if($admins->all() === [$leaving->id], 409, __('api.last_admin'));
    }
}
