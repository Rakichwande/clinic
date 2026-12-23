<?php

namespace App\Http\Controllers;

use App\Actions\Consultations\AddClinicalEntry;
use App\Actions\Consultations\RemoveClinicalEntry;
use App\Http\Requests\StoreClinicalEntryRequest;
use App\Models\Visit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ClinicalEntryController extends Controller
{
    public function store(StoreClinicalEntryRequest $request, Visit $visit, AddClinicalEntry $action): RedirectResponse
    {
        $data = $request->validated();

        $action->handle($request->user(), $visit, $data['category'], $data['body'], $request);

        return back();
    }

    public function destroy(Request $request, Visit $visit, string $entry, RemoveClinicalEntry $action): RedirectResponse
    {
        $this->authorize('consultations.record', $visit);

        $action->handle($request->user(), $visit, $entry, $request);

        return back();
    }
}
