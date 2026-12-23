<?php

namespace App\Http\Controllers\Frontend\SmartPage;

use App\Http\Controllers\Controller;
use App\Models\Setting\Setting;
use App\Support\WhyChooseUs;
use Illuminate\View\View;

class WhyChooseUsPageController extends Controller
{
    public function __invoke(): View
    {
        $page = WhyChooseUs::decode(Setting::value(WhyChooseUs::PAGE_KEY));
        abort_unless($page !== null, 404);

        return view('frontend.smart-page.why-choose-us', [
            'page' => $page,
            'company' => Setting::value('company_name') ?: 'Turnkey Infotech',
        ]);
    }
}
