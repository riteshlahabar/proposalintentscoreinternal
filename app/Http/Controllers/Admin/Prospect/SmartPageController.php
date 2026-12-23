<?php

namespace App\Http\Controllers\Admin\Prospect;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Prospect\SmartPageContentRequest;
use App\Models\SmartLink\Prospect;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Edit Page Content: the parts of the proposal that differ for each client. */
class SmartPageController extends Controller
{
    public function edit(Prospect $prospect): View
    {
        $this->authorize('update', $prospect);

        return view('admin.prospects.page', [
            'prospect' => $prospect,
            'page' => $prospect->smartPage()->firstOrFail(),
        ]);
    }

    public function update(SmartPageContentRequest $request, Prospect $prospect): RedirectResponse
    {
        $data = $request->validated();

        $prospect->smartPage()->firstOrFail()->update(SmartPageContentRequest::pageAttributes($data) + [
            'personalized_message' => $data['personalized_message'] ?? null,
            'status' => $data['status'],
        ]);

        return redirect()->route('admin.prospects.page.edit', $prospect)->with('success', 'Page content saved.');
    }
}
