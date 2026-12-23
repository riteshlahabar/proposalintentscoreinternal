<?php

namespace App\Http\Controllers\Admin\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Setting\BookingMessageRequest;
use App\Models\Setting\Setting;
use App\Support\BookingMessages;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** WhatsApp Scan QR page: the QR card, and the form for the booking messages below it. */
class BookingMessageController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.whatsapp', [
            'alertNumber' => Setting::value(BookingMessages::ALERT_NUMBER),
            'clientMessage' => BookingMessages::text(BookingMessages::CLIENT),
            'alertMessage' => BookingMessages::text(BookingMessages::ALERT),
        ]);
    }

    public function update(BookingMessageRequest $request): RedirectResponse
    {
        foreach ($request->validated() as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['group' => 'company', 'value' => $value]);
        }

        return back()->with('success', 'WhatsApp messages updated.');
    }
}
