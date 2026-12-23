<?php

namespace App\Http\Controllers\Frontend\SmartPage;

use App\Http\Controllers\Controller;
use App\Models\Setting\Setting;
use App\Models\SmartLink\SmartLinkModel;
use App\Models\SmartLink\SmartPageTemplate;
use App\Services\SmartLink\ProposalViewNotifier;
use App\Services\SmartLink\SmartTrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicSmartPageController extends Controller
{
    /**
     * Public Smart Page at /{link}/{name}.
     *
     * The name segment is cosmetic — it is not used to find the record. If it does not
     * match the prospect's current business name (renamed prospect, hand-edited URL,
     * link shared after a rename) the visitor is sent to the canonical address instead
     * of being shown a 404, so links already in a client's inbox keep working.
     */
    public function show(SmartLinkModel $link, string $name): View|RedirectResponse
    {
        $page = $link->livePageOrFail();

        if ($name !== $link->nameSlug()) {
            return redirect()->to($link->publicUrl(), 301);
        }

        return view(SmartPageTemplate::viewFor($page->template?->design), [
            'page' => $page,
            'prospect' => $page->prospect,
            'settings' => Setting::pluck('value', 'key'),
        ]);
    }

    /**
     * Legacy /s/{slug} address, kept because links in that form are already with
     * clients. Redirects permanently to the /{id}/{name} form.
     */
    public function legacy(string $slug): RedirectResponse
    {
        $link = SmartLinkModel::with('prospect')->where('slug', $slug)->firstOrFail();

        return redirect()->to($link->publicUrl(), 301);
    }

    public function track(Request $request, SmartLinkModel $link, SmartTrackingService $tracking, ProposalViewNotifier $notifier): JsonResponse
    {
        $page = $link->livePageOrFail();

        $data = $request->validate([
            'session_id' => ['required', 'uuid'],
            'visitor_id' => ['nullable', 'uuid'],
            'event_type' => ['required', 'string', 'max:60'],
            'section_type' => ['nullable', 'string', 'max:60'],
            'duration_ms' => ['nullable', 'integer', 'min:0', 'max:1800000'],
            'metadata' => ['nullable', 'array'],
        ]);

        if ($tracking->track($page, $request, $data)) {
            $notifier->pageEvent($link, $request, $data['session_id']);
        }

        return response()->json(['ok' => true]);
    }
}
