<?php

namespace App\Http\Controllers\Admin\Prospect;

use App\Http\Controllers\Controller;
use App\Repositories\SmartLink\BookingRepository;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingListController extends Controller
{
    public function __invoke(Request $request, BookingRepository $bookings): View
    {
        $sort = $request->string('sort', 'created_at')->toString();
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';

        return view('admin.bookings.index', [
            'bookings' => $bookings->paginate($request->string('q')->toString(), $sort, $direction),
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }
}
