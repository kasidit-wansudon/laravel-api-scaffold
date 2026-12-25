<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'timezone' => $this->timezone,
            'locale' => $this->locale,
            'is_active' => $this->is_active,
            'is_admin' => $this->is_admin,
            'created_at' => $this->created_at,
            $this->mergeWhen($this->mayReadPrivate($request), fn () => [
                'email' => $this->email,
                'last_login_at' => $this->last_login_at,
                'last_login_ip' => $this->last_login_ip,
            ]),
        ];
    }

    /** Colleagues see a name, not an address or where somebody logs in. */
    protected function mayReadPrivate(Request $request): bool
    {
        return $request->user()?->is_admin || $request->user()?->is($this->resource);
    }
}
