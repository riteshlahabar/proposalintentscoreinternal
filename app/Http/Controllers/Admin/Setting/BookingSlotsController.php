<?php

namespace App\Http\Controllers\Admin\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Setting\BookingSlotsRequest;
use App\Models\Setting\Setting;
use App\Support\BookingSlots;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BookingSlotsController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.booking-slots', ['slots' => BookingSlots::current()]);
    }

    public function update(BookingSlotsRequest $request): RedirectResponse
    {
        Setting::updateOrCreate(['key' => BookingSlots::KEY], [
            'group' => 'company',
            'value' => json_encode($request->slots()),
        ]);

        return back()->with('success', 'Booking slots updated.');
    }
}
