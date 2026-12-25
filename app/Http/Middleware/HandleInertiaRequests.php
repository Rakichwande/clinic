<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'canRegisterPatients' => $request->user()?->can('patients.create') ?? false,
                'canStartVisits' => ($request->user()?->can('visits.create') ?? false)
                    && ($request->user()?->can('queue.send') ?? false),
                'canAddCharges' => $request->user()?->can('charges.create') ?? false,
                'canViewPatients' => $request->user()?->can('patients.view') ?? false,
                'canViewQueue' => $request->user()?->can('queue.view') ?? false,
                'canViewTriage' => $request->user()?->can('triage.view') ?? false,
                'canViewConsultations' => $request->user()?->can('consultations.view') ?? false,
                'isAdmin' => $request->user()?->isAdmin() ?? false,
                'canViewUsers' => $request->user()?->can('users.view') ?? false,
                'canViewLaboratory' => $request->user()?->can('laboratory.view') ?? false,
                'canViewBilling' => $request->user()?->can('billing.view') ?? false,
                'canViewPharmacy' => $request->user()?->can('pharmacy.view') ?? false,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
