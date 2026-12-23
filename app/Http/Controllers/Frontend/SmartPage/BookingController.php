<?php

namespace App\Http\Controllers\Frontend\SmartPage;

use App\Actions\SmartLink\BookMeeting;
use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\BookingRequest;
use App\Models\SmartLink\SmartLinkModel;
use Illuminate\Http\JsonResponse;

class BookingController extends Controller
{
    public function __invoke(BookingRequest $request, SmartLinkModel $link, BookMeeting $bookMeeting): JsonResponse
    {
        $data = $request->validated();
        $bookMeeting->handle($link->livePageOrFail(), $data['name'], $data['whatsapp'], $request->startsAt());

        return response()->json(['ok' => true], 201);
    }
}
