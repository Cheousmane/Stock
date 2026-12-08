<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'invoice_id' => $this->invoice_id,
            'pos_sale_id' => $this->pos_sale_id,
            'invoice' => $this->whenLoaded('invoice', fn() => [
                'id' => $this->invoice->id,
                'number' => $this->invoice->number,
                'status' => $this->invoice->status,
                'total_xof' => $this->invoice->total_xof,
                'balance_due_xof' => $this->invoice->balance_due_xof,
                'customer' => $this->invoice->relationLoaded('customer') && $this->invoice->customer ? [
                    'id' => $this->invoice->customer->id,
                    'name' => $this->invoice->customer->name,
                ] : null,
            ]),
            'pos_sale' => $this->whenLoaded('posSale', fn() => $this->posSale ? [
                'id' => $this->posSale->id,
                'number' => $this->posSale->number ?? null,
            ] : null),
            'customer' => $this->whenLoaded('customer', fn() => $this->customer ? [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
            ] : null),
            'creator' => $this->whenLoaded('creator', fn() => $this->creator ? [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
            ] : null),
            'method' => $this->method,
            'reference' => $this->reference,
            'amount_xof' => $this->amount_xof,
            'status' => $this->status,
            'payment_date' => $this->payment_date?->toIso8601String(),
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
