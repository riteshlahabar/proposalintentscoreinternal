<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListEventsRequest;
use App\Http\Resources\Api\V1\EventResource;
use App\Repositories\Api\EventFeedRepository;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EventController extends Controller
{
    public function __invoke(ListEventsRequest $request, EventFeedRepository $feed): AnonymousResourceCollection
    {
        $page = $feed->after(...$request->cursor());

        return EventResource::collection($page['items'])->additional([
            'next_after' => $page['next_after'],
            'has_more' => $page['has_more'],
        ]);
    }
}
