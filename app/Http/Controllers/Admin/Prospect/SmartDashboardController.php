<?php

namespace App\Http\Controllers\Admin\Prospect;

use App\Http\Controllers\Controller;
use App\Models\SmartLink\IntentScore;
use App\Models\SmartLink\Prospect;
use App\Models\SmartLink\SmartEvent;
use App\Models\SmartLink\SmartLinkModel;
use App\Models\SmartLink\SmartPageVisit;
use App\Models\User;
use App\Services\Common\AccessService;
use Illuminate\Database\Eloquent\Builder;

/**
 * Smart Links Overview (PDF section 14). Admins see the whole business; any other role
 * given this menu sees its own prospects only, as everywhere else.
 */
class SmartDashboardController extends Controller
{
    public function __construct(private readonly AccessService $access)
    {
    }

    public function index()
    {
        $stats = [
            'prospects' => $this->access->scopeOwned(Prospect::query(), 'salesperson_id')->count(),
            'smart_links' => $this->owned(SmartLinkModel::query())->count(),
            'visits' => $this->owned(SmartPageVisit::query())->count(),
            'returning' => $this->owned(SmartPageVisit::query())->where('is_return_visit', true)->count(),
            'interested' => $this->owned(IntentScore::query())->where('intent_level', 'INTERESTED')->count(),
            'high_intent' => $this->owned(IntentScore::query())->where('intent_level', 'HIGH INTENT')->count(),
        ];

        $salespeople = $this->access->scopeOwned(User::with('roleRecord'), 'id')
            ->orderBy('name')
            ->get()
            ->map(function (User $user) {
                $prospectIds = Prospect::where('salesperson_id', $user->id)->pluck('id');

                return (object) [
                    'name' => $user->name,
                    'role' => $user->roleName(),
                    'prospects' => $prospectIds->count(),
                    'visits' => SmartPageVisit::whereIn('prospect_id', $prospectIds)->count(),
                    'high_intent' => IntentScore::whereIn('prospect_id', $prospectIds)
                        ->where('intent_level', 'HIGH INTENT')->count(),
                ];
            })
            ->filter(fn ($row) => $row->prospects > 0)
            ->values();

        return view('admin.prospects.dashboard', [
            'stats' => $stats,
            'salespeople' => $salespeople,
            'hot' => $this->owned(IntentScore::with('prospect.salesperson'))
                ->where('score', '>', 0)
                ->orderByDesc('score')
                ->limit(10)
                ->get(),
            'recent' => $this->owned(SmartEvent::with('prospect'))
                ->latest('occurred_at')
                ->limit(25)
                ->get(),
        ]);
    }

    /** Limits rows that belong to a prospect to the prospects this user may see. */
    private function owned(Builder $query): Builder
    {
        return $this->access->isSalesperson()
            ? $query->whereIn('prospect_id', Prospect::where('salesperson_id', auth()->id())->select('id'))
            : $query;
    }
}
