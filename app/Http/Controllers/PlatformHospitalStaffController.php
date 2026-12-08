<?php

namespace App\Http\Controllers;

use App\Enums\StaffRole;
use App\Models\Hospital;
use App\Models\StaffUser;
use App\Services\Audit\AuditRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PlatformHospitalStaffController extends Controller
{
    public function index(Request $request, Hospital $hospital): Response
    {
        $this->superAdmin($request);

        return Inertia::render('platform/HospitalStaff', [
            'hospital' => ['id' => $hospital->id, 'name' => $hospital->brand_name ?: $hospital->name],
            'staff' => $hospital->staffUsers()
                ->where('email', '!=', StaffUser::demoEmailForHospital($hospital->id))
                ->orderByDesc('is_active')
                ->orderBy('first_name')
                ->get()
                ->map(fn (StaffUser $member): array => [
                    'id' => $member->id,
                    'firstName' => $member->first_name,
                    'lastName' => $member->last_name,
                    'email' => $member->email,
                    'role' => $member->role->value,
                    'isActive' => $member->is_active,
                ]),
        ]);
    }

    public function store(Request $request, Hospital $hospital, AuditRecorder $audit): RedirectResponse
    {
        $actor = $this->superAdmin($request);
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email', '')))]);
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:255', Rule::unique('staff_users', 'email')],
            'role' => ['required', Rule::in($this->hospitalRoles())],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
        ]);

        $member = StaffUser::query()->create([
            'id' => (string) Str::uuid(),
            'hospital_id' => $hospital->id,
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => mb_strtolower(trim($data['email'])),
            'role' => $data['role'],
            'password_hash' => $data['password'],
            'is_active' => true,
        ]);

        $audit->record($actor, 'platform.staff.created', $member, ['role' => $member->role->value]);

        return back()->with('status', 'platform-staff-created');
    }

    public function update(Request $request, Hospital $hospital, StaffUser $staffUser, AuditRecorder $audit): RedirectResponse
    {
        $actor = $this->superAdmin($request);
        $this->ensureHospitalMember($hospital, $staffUser);
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email', '')))]);
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:255', Rule::unique('staff_users', 'email')->ignore($staffUser->id)],
            'role' => ['required', Rule::in($this->hospitalRoles())],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'confirmed', Password::min(12)->letters()->numbers()],
        ]);

        DB::transaction(function () use ($hospital, $staffUser, $data, $actor, $audit): void {
            $member = StaffUser::query()->lockForUpdate()->findOrFail($staffUser->id);
            $this->ensureHospitalMember($hospital, $member);
            $this->protectLastAdmin($hospital, $member, $data['role'], (bool) $data['is_active']);
            $member->fill([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => mb_strtolower(trim($data['email'])),
                'role' => $data['role'],
                'is_active' => $data['is_active'],
            ]);
            if (! empty($data['password'])) {
                $member->password_hash = $data['password'];
            }
            $changed = array_keys($member->getDirty());
            $member->save();
            $audit->record($actor, 'platform.staff.updated', $member, ['changed_fields' => $changed]);
        });

        return back()->with('status', 'platform-staff-updated');
    }

    public function destroy(Request $request, Hospital $hospital, StaffUser $staffUser, AuditRecorder $audit): RedirectResponse
    {
        $actor = $this->superAdmin($request);
        $this->ensureHospitalMember($hospital, $staffUser);

        DB::transaction(function () use ($hospital, $staffUser, $actor, $audit): void {
            $member = StaffUser::query()->lockForUpdate()->findOrFail($staffUser->id);
            $this->ensureHospitalMember($hospital, $member);
            $this->protectLastAdmin($hospital, $member, $member->role->value, false);
            $audit->record($actor, 'platform.staff.deleted', $member, ['role' => $member->role->value]);
            $member->delete();
        });

        return back()->with('status', 'platform-staff-deleted');
    }

    private function superAdmin(Request $request): StaffUser
    {
        $user = $request->user();
        abort_unless($user instanceof StaffUser && $user->is_active && $user->isSuperAdmin(), 403);

        return $user;
    }

    private function ensureHospitalMember(Hospital $hospital, StaffUser $member): void
    {
        abort_unless($member->hospital_id === $hospital->id && ! $member->isSuperAdmin() && ! $member->isDemoStaff(), 404);
    }

    private function protectLastAdmin(Hospital $hospital, StaffUser $member, string $nextRole, bool $nextActive): void
    {
        if ($member->role !== StaffRole::HospitalAdmin || ! $member->is_active || ($nextRole === StaffRole::HospitalAdmin->value && $nextActive)) {
            return;
        }

        if (! $hospital->staffUsers()->where('id', '!=', $member->id)->where('role', StaffRole::HospitalAdmin->value)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['role' => 'Create another active hospital admin before removing this account.']);
        }
    }

    /** @return list<string> */
    private function hospitalRoles(): array
    {
        return [StaffRole::Triage->value, StaffRole::Doctor->value, StaffRole::HospitalAdmin->value];
    }
}
