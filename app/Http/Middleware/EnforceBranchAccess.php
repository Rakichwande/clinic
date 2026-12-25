<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** One gate for branches: the signed-in branch, and every record opened by link. */
class EnforceBranchAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $branchId = $request->hasSession() ? $request->session()->get('branch_id') : null;

        if (! $user instanceof User || ! is_string($branchId)) {
            return $next($request);
        }

        // Access removed while signed in ends the session at the next click.
        if (! $user->canAccessBranch($branchId)) {
            // A branch that was never theirs to see is simply not found.
            abort_unless(Branch::withoutGlobalScope('facility')->where('facility_id', $user->facility_id)->whereKey($branchId)->exists(), 404);

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', 'Your access to that branch has been removed.');
        }

        foreach ($request->route()?->parameters() ?? [] as $record) {
            if (! $record instanceof Model || $record->getAttribute('facility_id') !== $user->facility_id) {
                continue;
            }

            // Patient records are shared across branches; everything done for them is not.
            $recordBranch = match (class_basename($record)) {
                'Patient', 'User' => null,
                'InvoiceItem' => $record->getRelationValue('invoice')?->branch_id,
                'Charge', 'Payment' => $record->getRelationValue($record->getTable() === 'charges' ? 'visit' : 'invoice')?->branch_id,
                default => $record->getAttribute('branch_id'),
            };

            abort_if($recordBranch !== null && $recordBranch !== $branchId, 404);
        }

        return $next($request);
    }
}
