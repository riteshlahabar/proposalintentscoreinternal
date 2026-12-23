<?php

namespace App\Services\SmartLink;

use App\Models\SmartLink\SmartPage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Saves the uploaded HTML page and the link a client can open from the Smart Page. */
class SmartPagePreviewService
{
    public const DISK = 'local';

    public function __construct(private LinkEmbedChecker $embedChecker)
    {
    }

    public function save(SmartPage $page, ?UploadedFile $html, ?string $link): void
    {
        $oldPath = null;

        if ($html) {
            $oldPath = $page->html_path;
            // Kept outside /public: it is only served through the sandboxed route.
            $page->html_path = $html->storeAs('smart-pages/'.$page->id, Str::uuid().'.html', self::DISK);
        }

        if ($link !== $page->link_url) {
            $page->link_url = $link;
            $page->link_embeddable = $link !== null && $this->embedChecker->isEmbeddable($link);
        }

        $page->save();

        if ($oldPath) {
            Storage::disk(self::DISK)->delete($oldPath);
        }
    }
}
