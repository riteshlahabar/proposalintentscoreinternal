<?php

namespace App\Models\SmartLink;

use Illuminate\Database\Eloquent\Model;

class SmartPageTemplate extends Model
{
    protected $fillable = ['name', 'slug', 'industry', 'description', 'design', 'sections', 'is_active'];

    protected function casts(): array
    {
        return ['sections' => 'array', 'is_active' => 'boolean'];
    }

    public const SECTION_LABELS = [
        'demo' => 'Website Demo',
        'understanding' => 'Your Business',
        'online_presence' => 'Website Benefits',
        'benefits' => 'Why Turnkey',
        'timeline' => 'Our Journey',
        'solution' => 'Proposed Solution',
        'pricing' => 'Investment',
        'journey' => 'How We Move Forward',
        'contact' => 'Contact',

        // Retired sections: visits recorded on the older designs still name them.
        'intro' => 'Personalized Introduction',
        'website_audit' => 'Website Audit',
        'google_audit' => 'Google Business Audit',
        'instagram_audit' => 'Instagram Audit',
        'free_tools' => 'Free Tools',
        'portfolio' => 'Portfolio / Examples',
        'cta' => 'CTA',
    ];

    public static function sectionLabel(string $type): string
    {
        return self::SECTION_LABELS[$type] ?? ucwords(str_replace('_', ' ', $type));
    }

    /** Each design is a Blade view in frontend/smart-page/designs. The first is the fallback. */
    public const DESIGNS = ['proposal'];

    public static function viewFor(?string $design): string
    {
        return 'frontend.smart-page.designs.'.(in_array($design, self::DESIGNS, true) ? $design : self::DESIGNS[0]);
    }

    public const DEFAULTS = [
        [
            'name' => 'Digital Growth Proposal',
            'slug' => 'digital-growth-proposal',
            'industry' => 'General',
            'description' => 'Turnkey proposal with the client\'s website demo, pricing and online meeting booking.',
            'design' => 'proposal',
            'sections' => ['demo', 'understanding', 'online_presence', 'benefits', 'timeline', 'solution', 'pricing', 'journey', 'contact'],
            'is_active' => true,
        ],
    ];
}
