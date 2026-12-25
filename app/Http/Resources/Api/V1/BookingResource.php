<?php

namespace App\Http\Resources\Api\V1;

use App\Models\SmartLink\SmartBooking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SmartBooking */
class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'whatsapp' => $this->whatsapp,
            'starts_at' => $this->starts_at->toIso8601String(),
        ];
    }
}
