<?php

namespace App\Http\Controllers\Admin\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Setting\WhyChooseUsRequest;
use App\Models\Setting\Setting;
use App\Support\WhyChooseUs;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class WhyChooseUsController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.why-choose-us', [
            'page' => WhyChooseUs::decode(Setting::value(WhyChooseUs::PAGE_KEY)),
            'link' => Setting::value(WhyChooseUs::LINK_KEY),
        ]);
    }

    public function update(WhyChooseUsRequest $request): RedirectResponse
    {
        $page = $request->page();

        foreach ([
            WhyChooseUs::PAGE_KEY => $page ? json_encode($page, JSON_UNESCAPED_UNICODE) : null,
            WhyChooseUs::LINK_KEY => $request->validated('why_choose_us_url'),
        ] as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['group' => 'company', 'value' => $value]);
        }

        return back()->with('success', 'Why Choose Us page updated.');
    }
}
