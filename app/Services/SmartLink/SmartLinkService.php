<?php

namespace App\Services\SmartLink;

use App\Models\SmartLink\Prospect;
use App\Models\SmartLink\SmartLinkModel;
use App\Models\SmartLink\SmartPage;
use App\Models\SmartLink\SmartPageTemplate;
use Illuminate\Support\Facades\DB;

/** Creates the Prospect -> Smart Link -> Smart Page chain. */
class SmartLinkService
{
    /** Unambiguous alphabet: no 0/O/1/l/I so slugs survive being read aloud. */
    private const ALPHABET = 'abcdefghijkmnopqrstuvwxyz23456789';

    public function createForProspect(
        Prospect $prospect,
        SmartPageTemplate $template,
        array $pageAttributes = []
    ): SmartPage {
        return DB::transaction(function () use ($prospect, $template, $pageAttributes) {
            $link = SmartLinkModel::create([
                'prospect_id' => $prospect->id,
                'slug' => $this->makeSlug(),
                'status' => 'active',
            ]);

            return SmartPage::create($pageAttributes + [
                'prospect_id' => $prospect->id,
                'smart_link_id' => $link->id,
                'template_id' => $template->id,
                'heading' => $prospect->business_name,
                'status' => 'published',
            ]);
        });
    }

    public function makeSlug(): string
    {
        do {
            $slug = '';
            for ($i = 0; $i < 6; $i++) {
                $slug .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (SmartLinkModel::where('slug', $slug)->exists());

        return $slug;
    }
}
