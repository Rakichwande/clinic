<?php

namespace App\Http\Controllers;

use App\Actions\Consultations\AddDiagnosis;
use App\Actions\Laboratory\OrderAndSendToLab;
use App\Models\Icd11Code;
use App\Models\Visit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class DiagnosisController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermissionTo('consultations.record'), 403);
        $term = trim((string) $request->query('q'));

        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $escaped = fn (string $value): string => addcslashes($value, '%_\\');

        return response()->json(Icd11Code::query()
            ->where(fn ($query) => $query
                ->where('code', 'like', $escaped($term).'%')
                ->orWhere(function ($query) use ($term, $escaped): void {
                    foreach (preg_split('/\s+/', $term) ?: [] as $word) {
                        $query->where('title', 'like', '%'.$escaped($word).'%');
                    }
                }))
            ->orderByRaw('code = ? desc', [$term])
            ->orderByRaw('length(title)')
            ->limit(20)
            ->get(['code', 'title']));
    }

    public function store(Request $request, Visit $visit, AddDiagnosis $action): RedirectResponse
    {
        abort_unless($request->user()->can('consultations.record', $visit), 403);
        $data = $request->validate([
            'diagnosis' => ['required', 'string', 'max:1000'],
            'icd_code' => ['nullable', 'string', Rule::exists('icd11_codes', 'code')],
            'type' => ['required', 'in:provisional,confirmed'],
        ]);
        $action->handle($request->user(), $visit, $data, $request);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Diagnosis added.']);

        return to_route('visits.consultations.show', $visit);
    }

    public function orderAndSend(Request $request, Visit $visit, OrderAndSendToLab $action): RedirectResponse
    {
        abort_unless($request->user()->can('orders.create', $visit), 403);
        $data = $request->validate([
            'service_ids' => ['required', 'array', 'min:1', 'max:30'],
            'service_ids.*' => ['required', 'uuid', 'distinct'],
        ]);
        $action->handle($request->user(), $visit, $data['service_ids'], $request);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tests ordered and patient sent on.']);

        return to_route('consultations.index');
    }
}
