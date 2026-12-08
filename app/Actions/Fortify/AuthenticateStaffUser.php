<?php

namespace App\Actions\Fortify;

use App\Enums\StaffRole;
use App\Models\Hospital;
use App\Models\StaffUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthenticateStaffUser
{
    public function __invoke(Request $request): ?StaffUser
    {
        if (! in_array($request->input('portal'), ['platform', 'hospital'], true)) {
            return null;
        }

        $email = Str::lower(trim((string) $request->input('email')));

        if ($request->input('portal') === 'hospital' && config('medipath.demo_staff.enabled')
            && $email !== '' && $email === Str::lower(trim((string) config('medipath.demo_staff.email')))) {
            return $this->authenticateDemoStaff($request);
        }

        $staffUser = StaffUser::query()
            ->whereRaw('lower(email) = ?', [$email])
            ->first();

        if (! $staffUser?->is_active) {
            return null;
        }

        $portal = $request->input('portal');
        if (($portal === 'platform' && ! $staffUser->isSuperAdmin())
            || ($portal === 'hospital' && ($staffUser->isSuperAdmin() || $staffUser->hospital_id === null))
            || ($portal !== null && ! in_array($portal, ['platform', 'hospital'], true))) {
            return null;
        }

        if (! $staffUser->isSuperAdmin()) {
            $selectedHospitalId = (string) $request->input('hospital_id');
            $hospital = $staffUser->hospital;

            if (! $hospital?->is_active || ! hash_equals($hospital->getKey(), $selectedHospitalId)) {
                return null;
            }
        }

        return Hash::check((string) $request->input('password'), $staffUser->getAuthPassword())
            ? $staffUser
            : null;
    }

    private function authenticateDemoStaff(Request $request): ?StaffUser
    {
        $passwordHash = config('medipath.demo_staff.password_hash');
        if (! is_string($passwordHash) || $passwordHash === ''
            || ! Hash::check((string) $request->input('password'), $passwordHash)) {
            return null;
        }

        $hospital = Hospital::query()
            ->whereKey((string) $request->input('hospital_id'))
            ->where('is_active', true)
            ->first();

        if (! $hospital) {
            return null;
        }

        $staffUser = StaffUser::query()->firstOrCreate(
            ['email' => StaffUser::demoEmailForHospital($hospital->id)],
            [
                'id' => (string) Str::uuid(),
                'hospital_id' => $hospital->id,
                'password_hash' => Hash::make(Str::random(64)),
                'first_name' => 'Demo',
                'last_name' => 'Staff',
                'role' => StaffRole::Triage,
                'is_active' => true,
            ],
        );

        return $staffUser->is_active && $staffUser->belongsToHospital($hospital)
            ? $staffUser
            : null;
    }
}
