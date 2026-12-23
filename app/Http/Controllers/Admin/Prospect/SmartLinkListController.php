<?php

namespace App\Http\Controllers\Admin\Prospect;

use App\Http\Controllers\Controller;
use App\Repositories\SmartLink\SmartLinkRepository;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SmartLinkListController extends Controller
{
    public function __invoke(Request $request, SmartLinkRepository $smartLinks): View
    {
        $sort = $request->string('sort', 'created_at')->toString();
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';

        return view('admin.smart-links.index', [
            'prospects' => $smartLinks->paginate($request->string('q')->toString(), $sort, $direction),
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }
}
