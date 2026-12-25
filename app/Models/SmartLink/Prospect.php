<?php

namespace App\Models\SmartLink;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Prospect extends Model
{
    use SoftDeletes;

    public const STATUSES = ['new', 'contacted', 'follow_up', 'meeting', 'won', 'lost'];

    /** Standard address format, in display order. */
    public const ADDRESS_FIELDS = [
        'address' => 'Address',
        'area' => 'Area / Locality',
        'city' => 'City / Village',
        'landmark' => 'Landmark',
        'district' => 'District',
        'state' => 'State',
        'pincode' => 'Pincode',
    ];

    protected $fillable = [
        'business_name', 'contact_name', 'website', 'email', 'phone',
        'industry', 'address', 'area', 'city', 'landmark', 'district', 'state', 'pincode',
        'offer', 'salesperson_id', 'status', 'external_id', 'external_payload_hash',
    ];

    public function fullAddress(): string
    {
        return implode(', ', array_filter($this->only(array_keys(self::ADDRESS_FIELDS)), 'filled'));
    }

    public function salesperson(): BelongsTo
    {
        return $this->belongsTo(User::class, 'salesperson_id');
    }

    public function smartLink(): HasOne
    {
        return $this->hasOne(SmartLinkModel::class, 'prospect_id');
    }

    public function smartPage(): HasOne
    {
        return $this->hasOne(SmartPage::class, 'prospect_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(SmartEvent::class, 'prospect_id');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(SmartPageVisit::class, 'prospect_id');
    }

    public function intentScore(): HasOne
    {
        return $this->hasOne(IntentScore::class, 'prospect_id');
    }

    public function salesActivities(): HasMany
    {
        return $this->hasMany(SalesActivity::class, 'prospect_id');
    }

    public function websiteAudits(): HasMany
    {
        return $this->hasMany(WebsiteAudit::class, 'prospect_id');
    }

    /** Each strategy keeps its own latest result, so re-running one never hides the other. */
    public function latestAuditFor(string $strategy): ?WebsiteAudit
    {
        return $this->websiteAudits()->where('strategy', $strategy)->latest('id')->first();
    }

    public function instagramAudits(): HasMany
    {
        return $this->hasMany(InstagramAudit::class, 'prospect_id');
    }

    /**
     * The newest audit that actually has something to show. A queued audit deliberately
     * does not count: while the worker PC is fetching a refresh, the card should keep
     * showing the numbers from last time rather than emptying itself.
     *
     * 'partial' counts because it does have something to show - follower, following and
     * post counts - it just has no engagement figures, and the card says so.
     */
    public function latestInstagramAudit(): ?InstagramAudit
    {
        return $this->instagramAudits()->whereIn('status', ['completed', 'partial', 'failed'])->latest('id')->first();
    }

    public function pendingInstagramAudit(): ?InstagramAudit
    {
        return $this->instagramAudits()->where('status', 'pending')->latest('id')->first();
    }
}
