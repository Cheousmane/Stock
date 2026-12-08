<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'code' => $this->code,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'city' => $this->city,
            'country' => $this->country,
            'tax_number' => $this->tax_number,
            'registration_number' => $this->registration_number,
            'credit_limit_xof' => $this->credit_limit_xof,
            'balance_xof' => $this->balance_xof,
            'notes' => $this->notes,
            'is_active' => $this->is_active,
            'last_invoice_at' => $this->last_invoice_at,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
