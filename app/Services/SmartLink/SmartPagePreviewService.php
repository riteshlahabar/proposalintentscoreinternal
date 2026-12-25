<?php

namespace App\Services\SmartLink;

use App\Models\SmartLink\SmartPage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/** Saves the uploaded HTML page and the link a client can open from the Smart Page. */
class SmartPagePreviewService
{
    public const DISK = 'local';

    public function __construct(private LinkEmbedChecker $embedChecker)
    {
    }

    /** @param  UploadedFile|string|null  $html  An upload from the admin form, or the page as text from the private API. */
    public function save(SmartPage $page, UploadedFile|string|null $html, ?string $link): void
    {
        $oldPath = null;

        if ($html !== null) {
            $oldPath = $page->html_path;
            // Kept outside /public: it is only served through the sandboxed route.
            $page->html_path = $this->store('smart-pages/'.$page->id, $html);
        }

        if ($link !== $page->link_url) {
            $page->link_url = $link;
            $page->link_embeddable = $link !== null && $this->embedChecker->isEmbeddable($link);
        }

        $page->save();

        if ($oldPath) {
            // Inside a transaction the old file stays until the new path is really saved.
            DB::afterCommit(fn () => Storage::disk(self::DISK)->delete($oldPath));
        }
    }

    private function store(string $folder, UploadedFile|string $html): string
    {
        $name = Str::uuid().'.html';

        if ($html instanceof UploadedFile) {
            return $html->storeAs($folder, $name, self::DISK);
        }

        // put() answers false instead of failing, for example when the disk is full.
        throw_unless(Storage::disk(self::DISK)->put($folder.'/'.$name, $html), RuntimeException::class, 'The HTML page could not be saved.');

        return $folder.'/'.$name;
    }
}
