<?php

namespace App\Http\Resources\Api\V1;

use App\Models\SmartLink\Prospect;
use Illuminate\Http\Request;

class EngagementResource extends ProposalResource
{
    /** @param  array<string, mixed>  $engagement */
    public function __construct(Prospect $prospect, private readonly array $engagement)
    {
        parent::__construct($prospect);
    }

    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'status' => $this->status(),
            ...$this->engagement,
            'bookings' => BookingResource::collection($this->engagement['bookings']),
        ];
    }

    /** Whether the client can open the page: only "published" can be opened. */
    private function status(): string
    {
        return match (true) {
            $this->resource->trashed() => 'deleted',
            ! $this->resource->smartLink->isActive() => 'inactive',
            default => $this->resource->smartPage->status,
        };
    }
}
