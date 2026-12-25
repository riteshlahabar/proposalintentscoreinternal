<?php

namespace App\Http\Resources\Api\V1;

use App\Models\SmartLink\Prospect;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Prospect */
class ProposalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'external_id' => $this->external_id,
            'reference' => $this->smartLink->reference(),
            'url' => $this->smartLink->publicUrl(),
        ];
    }
}
