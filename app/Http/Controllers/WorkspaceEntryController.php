<?php

namespace App\Http\Controllers;

use App\Models\Hospital;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Features;

class WorkspaceEntryController extends Controller
{
    public function hospitalLogin(Request $request): Response|RedirectResponse
    {
        return $this->login($request, 'hospital');
    }

    public function platformLogin(Request $request): Response|RedirectResponse
    {
        return $this->login($request, 'platform');
    }

    public function tenant(Request $request, Hospital $hospital): RedirectResponse
    {
        abort_unless($hospital->is_active, 404);
        $staff = $request->user();

        if (! $staff) {
            $request->session()->put('url.intended', $request->url());

            return to_route('hospital.login');
        }

        if ($staff->isSuperAdmin()) {
            return to_route('platform.hospitals.show', [
                'hospital' => $hospital,
                'workspace' => 'staff',
            ]);
        }

        abort_unless($staff->is_active
            && $staff->hospital_id === $hospital->getKey(), 403);

        return to_route('dashboard');
    }

    private function login(Request $request, string $portal): Response|RedirectResponse
    {
        if ($request->user()) {
            return to_route('dashboard');
        }

        $hospitals = $portal === 'hospital'
            ? Hospital::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug'])
            : collect();

        return Inertia::render('auth/Login', [
            'portal' => $portal,
            'hospitals' => $hospitals->map(fn (Hospital $hospital): array => [
                'id' => $hospital->id,
                'name' => $hospital->name,
                'initials' => $hospital->initials(),
            ]),
            'selectedHospitalId' => $hospitals->firstWhere('slug', $request->query('hospital'))?->id,
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]);
    }
}
