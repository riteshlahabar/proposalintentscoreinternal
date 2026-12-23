<?php

namespace App\Http\Controllers\Admin\Prospect;

use App\Http\Controllers\Controller;
use App\Models\Setting\Setting;
use App\Models\SmartLink\Prospect;
use App\Models\SmartLink\SmartPage;
use App\Models\SmartLink\SmartPageTemplate;
use Illuminate\View\View;

/** Gallery of the page designs, with a live preview rendered from sample data. */
class SmartTemplateController extends Controller
{
    public function index(): View
    {
        return view('admin.templates.index', [
            'templates' => SmartPageTemplate::orderBy('name')->get(),
        ]);
    }

    public function preview(SmartPageTemplate $template): View
    {
        $prospect = new Prospect(['business_name' => 'Sample Business']);

        $page = new SmartPage([
            'personalized_message' => 'Sample Business helps local customers with reliable, friendly service.',
            'proposal_answers' => [
                'offer' => 'Your products and services.',
                'serve' => 'Your main customers.',
                'value' => 'Why customers choose you.',
                'goal' => 'More enquiries and a stronger online presence.',
            ],
        ]);
        $page->setRelation('prospect', $prospect);

        return view(SmartPageTemplate::viewFor($template->design), [
            'page' => $page,
            'prospect' => $prospect,
            'settings' => Setting::pluck('value', 'key'),
            'preview' => true,
        ]);
    }
}
