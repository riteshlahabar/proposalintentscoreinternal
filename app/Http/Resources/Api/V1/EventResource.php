<?php

namespace App\Http\Resources\Api\V1;

use App\Models\SmartLink\SmartBooking;
use App\Models\SmartLink\SmartEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** One shape for page events and bookings; the fields that do not apply are null. */
class EventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $row = $this->resource;
        $booking = $row instanceof SmartBooking ? $row : null;
        $event = $row instanceof SmartEvent ? $row : null;
        // The visitor's browser sends the label, so it can be anything.
        $label = $event?->metadata['label'] ?? null;

        return [
            'id' => ($booking ? 'booking-' : 'event-').$row->id,
            'external_id' => $row->prospect->external_id,
            'type' => $event?->event_type ?? 'meeting_booked',
            'section' => $event?->section_type,
            'label' => is_string($label) ? mb_substr($label, 0, 200) : null,
            'duration_ms' => $event?->duration_ms,
            'booking' => $booking ? new BookingResource($booking) : null,
            'occurred_at' => ($event?->occurred_at ?? $row->created_at)->toIso8601String(),
        ];
    }
}
