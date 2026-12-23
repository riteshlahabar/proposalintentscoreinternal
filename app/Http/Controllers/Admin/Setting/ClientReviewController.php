<?php

namespace App\Http\Controllers\Admin\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Setting\ClientReviewRequest;
use App\Models\Setting\Setting;
use App\Support\ClientReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ClientReviewController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.client-review', [
            'review' => ClientReview::decode(Setting::value(ClientReview::KEY)),
        ]);
    }

    public function update(ClientReviewRequest $request): RedirectResponse
    {
        $review = $request->review();

        Setting::updateOrCreate(['key' => ClientReview::KEY], [
            'group' => 'company',
            'value' => $review ? json_encode($review, JSON_UNESCAPED_UNICODE) : null,
        ]);

        return back()->with('success', 'Client review updated.');
    }
}
