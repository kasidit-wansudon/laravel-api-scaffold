<?php

namespace App\Http\Resources\V2;

use App\Http\Resources\UserResource as V1;
use Illuminate\Http\Request;

class UserResource extends V1
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'role' => $this->is_admin ? 'admin' : 'member',
            'status' => $this->is_active ? 'active' : 'disabled',
            'preferences' => ['timezone' => $this->timezone, 'locale' => $this->locale],
            'created_at' => $this->created_at,
            $this->mergeWhen($this->mayReadPrivate($request), fn () => [
                'email' => $this->email,
                'last_login' => $this->last_login_at
                    ? ['at' => $this->last_login_at, 'ip' => $this->last_login_ip]
                    : null,
            ]),
        ];
    }
}
