<?php

namespace App\Repositories\SmartLink;

use App\Models\SmartLink\Prospect;
use App\Models\SmartLink\SmartPage;
use App\Models\SmartLink\SmartPageTemplate;
use App\Models\User;
use App\Services\Common\AccessService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SmartLinkRepository
{
    private const OWN_COLUMNS = [
        'business_name', 'contact_name', 'phone', 'email', 'website',
        'industry', 'address', 'offer', 'created_at',
    ];

    public function __construct(private AccessService $access)
    {
    }

    public function paginate(?string $search, string $sort, string $direction): LengthAwarePaginator
    {
        $query = Prospect::with(['smartLink.prospect', 'smartPage.template', 'salesperson'])->whereHas('smartLink');

        $this->access->scopeOwned($query, 'salesperson_id');

        if ($search = trim((string) $search)) {
            $query->where(function ($q) use ($search) {
                foreach (['business_name', 'contact_name', 'phone', 'email', 'industry', 'address', 'area', 'city', 'district', 'state', 'pincode'] as $column) {
                    $q->orWhere($column, 'like', "%{$search}%");
                }
            });
        }

        $orderBy = match (true) {
            in_array($sort, self::OWN_COLUMNS, true) => $sort,
            $sort === 'salesperson' => User::select('name')->whereColumn('users.id', 'prospects.salesperson_id'),
            $sort === 'template' => SmartPageTemplate::select('smart_page_templates.name')
                ->join('smart_pages', 'smart_pages.template_id', '=', 'smart_page_templates.id')
                ->whereColumn('smart_pages.prospect_id', 'prospects.id')->limit(1),
            $sort === 'page_status' => SmartPage::select('status')->whereColumn('smart_pages.prospect_id', 'prospects.id')->limit(1),
            default => 'created_at',
        };

        return $query->orderBy($orderBy, $direction === 'asc' ? 'asc' : 'desc')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();
    }
}
