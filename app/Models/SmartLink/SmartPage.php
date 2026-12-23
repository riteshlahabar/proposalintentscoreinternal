<?php

namespace App\Models\SmartLink;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SmartPage extends Model
{
    /** Questions in "Your business, in your customers' words"; only the answers change. */
    public const QUESTIONS = [
        'offer' => 'What you offer',
        'serve' => 'Who you serve',
        'value' => 'What customers value',
        'goal' => 'What you want to achieve',
    ];

    public const DEFAULT_ESSENTIALS_PRICE = 1499900;

    public const DEFAULT_PLUS_PRICE = 2499900;

    protected $fillable = [
        'prospect_id', 'smart_link_id', 'template_id', 'heading', 'subheading',
        'personalized_message', 'cta_text', 'cta_url', 'cta_type', 'status',
        'html_path', 'link_url', 'link_embeddable',
        'proposal_answers', 'opportunity', 'essentials_price', 'plus_price',
    ];

    protected $attributes = [
        'essentials_price' => self::DEFAULT_ESSENTIALS_PRICE,
        'plus_price' => self::DEFAULT_PLUS_PRICE,
    ];

    protected function casts(): array
    {
        return [
            'link_embeddable' => 'boolean',
            'proposal_answers' => 'array',
            'essentials_price' => 'integer',
            'plus_price' => 'integer',
        ];
    }

    public function prospect(): BelongsTo
    {
        return $this->belongsTo(Prospect::class, 'prospect_id');
    }

    public function smartLink(): BelongsTo
    {
        return $this->belongsTo(SmartLinkModel::class, 'smart_link_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(SmartPageTemplate::class, 'template_id');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(SmartPageSection::class, 'smart_page_id')->orderBy('display_order');
    }

    /** The uploaded HTML page wins; the link is used when no page was uploaded. */
    public function demoUrl(): ?string
    {
        return $this->html_path ? $this->smartLink->htmlPageUrl() : $this->link_url;
    }

    public function demoCanBeEmbedded(): bool
    {
        return $this->html_path || ($this->link_url && $this->link_embeddable);
    }
}
