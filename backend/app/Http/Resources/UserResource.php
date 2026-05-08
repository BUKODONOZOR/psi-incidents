<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'email'       => $this->email,
            'roles'       => $this->whenLoaded('roles', fn() => $this->roles->pluck('name')),
            'permissions' => $this->when(method_exists($this->resource, 'getAllPermissions'),
                fn() => $this->getAllPermissions()->pluck('name')),
            'created_at'  => $this->created_at,
        ];
    }
}
