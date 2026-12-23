<?php

namespace App\Http\Controllers\Frontend\SmartPage;

use App\Http\Controllers\Controller;
use App\Models\SmartLink\SmartLinkModel;
use App\Services\SmartLink\SmartPagePreviewService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class HtmlPageController extends Controller
{
    /**
     * The uploaded page may contain any script, so the sandbox header gives it an origin
     * of its own: it runs normally but cannot reach the portal's cookies or admin pages.
     */
    public function __invoke(SmartLinkModel $link): Response
    {
        abort_unless($link->isActive(), 410, 'This link is no longer active.');

        $page = $link->smartPage;
        $disk = Storage::disk(SmartPagePreviewService::DISK);

        abort_unless(
            $page?->status === 'published' && $page->prospect && $page->html_path && $disk->exists($page->html_path),
            404
        );

        return response($disk->get($page->html_path), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Security-Policy' => 'sandbox allow-scripts allow-forms allow-modals allow-popups allow-popups-to-escape-sandbox',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
