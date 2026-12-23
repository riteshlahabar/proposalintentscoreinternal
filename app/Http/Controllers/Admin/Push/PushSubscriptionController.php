<?php

namespace App\Http\Controllers\Admin\Push;

use App\Actions\Push\SavePushSubscription;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Push\SubscribeRequest;
use App\Http\Requests\Admin\Push\UnsubscribeRequest;
use App\Services\Push\PushDevice;
use App\Support\PushConfig;
use Illuminate\Http\Response;

class PushSubscriptionController extends Controller
{
    public function store(SubscribeRequest $request, SavePushSubscription $save, PushDevice $device): Response
    {
        abort_unless(PushConfig::ready(), 404);

        $save->handle($request->user(), $request->validated());
        $device->remember($request->user(), $request->validated('endpoint'));

        return response()->noContent();
    }

    public function destroy(UnsubscribeRequest $request, PushDevice $device): Response
    {
        $device->forget($request->user(), $request->validated('endpoint'));

        return response()->noContent();
    }
}
