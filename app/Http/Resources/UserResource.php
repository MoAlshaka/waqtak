<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'timezone' => $this->timezone,
            'locale' => $this->locale,
            'role' => $this->role,
            'status' => $this->status,
            'plan' => $this->plan,
            'plan_expires_at' => $this->plan_expires_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'last_active_at' => $this->last_active_at?->toIso8601String(),
        ];
    }
}
