<?php

namespace Tests\Feature\Auth;

use App\Actions\Fortify\AuthenticateStaffUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Enums\StaffRole;
use App\Models\Hospital;
use App\Models\StaffUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Auth\Notifications\ResetPassword;
use Laravel\Fortify\Actions\CompletePasswordReset;
use Laravel\Fortify\Fortify;
use Tests\TestCase;

class StaffAuthenticationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('staff_users');
        Schema::dropIfExists('hospitals');
        Schema::create('hospitals', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('slug')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('staff_users', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('hospital_id')->nullable();
            $table->string('email')->unique();
            $table->string('password_hash');
            $table->rememberToken();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('role');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function test_active_staff_can_authenticate_with_email_case_insensitively(): void
    {
        $staffUser = $this->createStaffUser(isActive: true);

        $authenticated = app(AuthenticateStaffUser::class)(Request::create('/login', 'POST', [
            'email' => 'STAFF@MEDIPATH.TEST',
            'password' => 'correct-password',
            'portal' => 'platform',
        ]));

        $this->assertTrue($staffUser->is($authenticated));
        $this->assertNull(app(AuthenticateStaffUser::class)(Request::create('/login', 'POST', [
            'email' => 'staff@medipath.test',
            'password' => 'correct-password',
        ])));
    }

    public function test_inactive_staff_cannot_authenticate(): void
    {
        $this->createStaffUser(isActive: false);

        $authenticated = app(AuthenticateStaffUser::class)(Request::create('/login', 'POST', [
            'email' => 'staff@medipath.test',
            'password' => 'correct-password',
            'portal' => 'platform',
        ]));

        $this->assertNull($authenticated);
    }

    public function test_incorrect_password_is_rejected(): void
    {
        $this->createStaffUser(isActive: true);

        $authenticated = app(AuthenticateStaffUser::class)(Request::create('/login', 'POST', [
            'email' => 'staff@medipath.test',
            'password' => 'incorrect-password',
            'portal' => 'platform',
        ]));

        $this->assertNull($authenticated);
    }

    public function test_public_registration_route_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
    }

    public function test_password_recovery_is_closed_until_outbound_mail_is_configured(): void
    {
        $this->get('/forgot-password')->assertNotFound();
        $this->post('/forgot-password', ['email' => 'staff@medipath.test'])->assertNotFound();
    }

    public function test_staff_password_reset_updates_the_real_login_hash(): void
    {
        $staff = $this->createStaffUser(isActive: true);

        app(ResetUserPassword::class)->reset($staff, [
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ]);

        $this->assertTrue(Hash::check('NewSecurePassword123!', $staff->fresh()->password_hash));
        $this->assertTrue($staff->fresh()->is(app(AuthenticateStaffUser::class)(Request::create('/login', 'POST', [
            'email' => 'staff@medipath.test',
            'password' => 'NewSecurePassword123!',
            'portal' => 'platform',
        ]))));
    }

    public function test_existing_admin_can_recover_with_a_one_time_email_link(): void
    {
        config()->set('auth.providers.users.model', StaffUser::class);
        $staff = $this->createStaffUser(isActive: true);
        Notification::fake();

        $this->assertSame(Password::RESET_LINK_SENT, Password::broker()->sendResetLink([
            'email' => $staff->email,
        ]));

        $token = null;
        Notification::assertSentTo($staff, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        $this->assertSame(Password::PASSWORD_RESET, Password::broker()->reset([
            'email' => $staff->email,
            'token' => $token,
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ], function (StaffUser $user) use (&$token): void {
            app(ResetUserPassword::class)->reset($user, [
                'password' => 'NewSecurePassword123!',
                'password_confirmation' => 'NewSecurePassword123!',
            ]);
            app(CompletePasswordReset::class)(auth()->guard(), $user);
        }));

        $this->assertTrue(Hash::check('NewSecurePassword123!', $staff->fresh()->password_hash));
        $this->assertNotEmpty($staff->fresh()->getRememberToken());
        $this->assertFalse(Password::broker()->tokenExists($staff, $token));
    }

    public function test_portals_have_separate_login_pages(): void
    {
        $this->get('/login')->assertRedirect('/hospital/login');
        $hospital = $this->createHospital('Adabraka Polyclinic');
        $this->get('/hospital/login')->assertOk()->assertInertia(fn ($page) => $page
            ->component('auth/Login')->where('portal', 'hospital')
            ->where('hospitals.0.id', $hospital->id)
            ->where('hospitals.0.initials', 'AP'));
        $this->get('/platform/login')->assertOk()->assertInertia(fn ($page) => $page
            ->component('auth/Login')->where('portal', 'platform')->where('hospitals', []));
        $this->get('/platform')->assertRedirect('/platform/login');
        $this->get('/hospital/settings')->assertRedirect('/hospital/login');
    }

    public function test_super_admin_logout_returns_to_platform_login(): void
    {
        $staff = $this->createStaffUser(isActive: true);

        $this->actingAs($staff)
            ->post('/logout?portal=platform')
            ->assertRedirect('/platform/login');

        $this->assertGuest();
    }

    public function test_switching_from_platform_admin_opens_the_selected_hospital_login(): void
    {
        $hospital = $this->createHospital('Adabraka Polyclinic');
        $staff = $this->createStaffUser(isActive: true);

        $this->actingAs($staff)
            ->post('/logout?portal=hospital&hospital='.$hospital->slug)
            ->assertRedirect('/hospital/login?hospital='.$hospital->slug);

        $this->assertGuest();
        $this->get('/hospital/login?hospital='.$hospital->slug)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('auth/Login')
                ->where('portal', 'hospital')
                ->where('selectedHospitalId', $hospital->id));
    }

    public function test_hospital_staff_logout_returns_to_hospital_login(): void
    {
        $staff = $this->createStaffUser(isActive: true);
        $staff->update(['role' => StaffRole::HospitalAdmin, 'hospital_id' => (string) Str::uuid()]);

        $this->actingAs($staff)
            ->post('/logout?portal=hospital')
            ->assertRedirect('/hospital/login');

        $this->assertGuest();
    }

    public function test_super_admin_cannot_sign_in_through_hospital_portal(): void
    {
        $this->createStaffUser(isActive: true);
        $this->assertNull(app(AuthenticateStaffUser::class)(Request::create('/login', 'POST', [
            'email' => 'staff@medipath.test', 'password' => 'correct-password', 'portal' => 'hospital',
        ])));
    }

    public function test_hospital_staff_cannot_sign_in_through_platform_portal(): void
    {
        $staff = $this->createStaffUser(isActive: true);
        $hospital = $this->createHospital('Adabraka Polyclinic');
        $staff->update(['role' => StaffRole::HospitalAdmin, 'hospital_id' => $hospital->id]);
        $this->assertNull(app(AuthenticateStaffUser::class)(Request::create('/login', 'POST', [
            'email' => 'staff@medipath.test', 'password' => 'correct-password', 'portal' => 'platform',
        ])));
        $this->assertTrue($staff->is(app(AuthenticateStaffUser::class)(Request::create('/login', 'POST', [
            'email' => 'staff@medipath.test', 'password' => 'correct-password', 'portal' => 'hospital',
            'hospital_id' => $hospital->id,
        ]))));
    }

    public function test_hospital_staff_must_select_their_own_hospital(): void
    {
        $hospital = $this->createHospital('Korle Bu Teaching Hospital');
        $otherHospital = $this->createHospital('Adabraka Polyclinic');
        $staff = $this->createStaffUser(isActive: true);
        $staff->update(['role' => StaffRole::HospitalAdmin, 'hospital_id' => $hospital->id]);

        foreach (['', $otherHospital->id, 'not-a-hospital'] as $selectedHospitalId) {
            $this->assertNull(app(AuthenticateStaffUser::class)(Request::create('/login', 'POST', [
                'email' => $staff->email, 'password' => 'correct-password', 'portal' => 'hospital',
                'hospital_id' => $selectedHospitalId,
            ])));
        }

        $this->assertTrue($staff->is(app(AuthenticateStaffUser::class)(Request::create('/login', 'POST', [
            'email' => $staff->email, 'password' => 'correct-password', 'portal' => 'hospital',
            'hospital_id' => $hospital->id,
        ]))));
    }

    public function test_shared_demo_login_creates_separate_hospital_scoped_users(): void
    {
        config()->set('medipath.demo_staff', [
            'enabled' => true,
            'email' => 'demo@example.test',
            'password_hash' => Hash::make('test-demo-password'),
        ]);
        $first = $this->createHospital('Adabraka Polyclinic');
        $second = $this->createHospital('Korle Bu Teaching Hospital');

        $authenticate = fn (Hospital $hospital) => app(AuthenticateStaffUser::class)(Request::create('/login', 'POST', [
            'email' => 'DEMO@EXAMPLE.TEST',
            'password' => 'test-demo-password',
            'portal' => 'hospital',
            'hospital_id' => $hospital->id,
        ]));

        $firstStaff = $authenticate($first);
        $secondStaff = $authenticate($second);

        $this->assertInstanceOf(StaffUser::class, $firstStaff);
        $this->assertInstanceOf(StaffUser::class, $secondStaff);
        $this->assertTrue($firstStaff->isDemoStaff());
        $this->assertSame(StaffRole::Triage, $firstStaff->role);
        $this->assertSame($first->id, $firstStaff->hospital_id);
        $this->assertSame($second->id, $secondStaff->hospital_id);
        $this->assertFalse($firstStaff->is($secondStaff));
        $this->assertTrue($firstStaff->is($authenticate($first)));
    }

    public function test_shared_demo_login_rejects_wrong_credentials_and_inactive_hospitals(): void
    {
        config()->set('medipath.demo_staff', [
            'enabled' => true,
            'email' => 'demo@example.test',
            'password_hash' => Hash::make('test-demo-password'),
        ]);
        $hospital = $this->createHospital('Adabraka Polyclinic');
        $attempt = fn (array $changes = []) => app(AuthenticateStaffUser::class)(Request::create('/login', 'POST', array_replace([
            'email' => 'demo@example.test',
            'password' => 'test-demo-password',
            'portal' => 'hospital',
            'hospital_id' => $hospital->id,
        ], $changes)));

        $this->assertNull($attempt(['password' => 'wrong']));
        $this->assertNull($attempt(['portal' => 'platform']));
        $this->assertNull($attempt(['hospital_id' => '']));
        $hospital->update(['is_active' => false]);
        $this->assertNull($attempt());
        $this->assertSame(0, StaffUser::query()->count());
    }

    public function test_disabling_shared_demo_login_blocks_existing_demo_sessions(): void
    {
        $hospital = $this->createHospital('Adabraka Polyclinic');
        $staff = StaffUser::query()->create([
            'id' => (string) Str::uuid(),
            'hospital_id' => $hospital->id,
            'email' => StaffUser::demoEmailForHospital($hospital->id),
            'password_hash' => Hash::make(Str::random(64)),
            'first_name' => 'Demo',
            'last_name' => 'Staff',
            'role' => StaffRole::Triage,
            'is_active' => true,
        ]);
        config()->set('medipath.demo_staff.enabled', false);

        $this->actingAs($staff)->get('/dashboard')->assertForbidden();
    }

    public function test_shared_demo_login_opens_only_the_selected_hospital_workspace(): void
    {
        config()->set('auth.providers.users.model', StaffUser::class);
        Fortify::authenticateUsing(app(AuthenticateStaffUser::class));
        config()->set('medipath.demo_staff', [
            'enabled' => true,
            'email' => 'demo@example.test',
            'password_hash' => Hash::make('test-demo-password'),
        ]);
        $hospital = $this->createHospital('Adabraka Polyclinic');

        $this->withSession(['url.intended' => '/platform'])
            ->post('/login', [
            'email' => 'demo@example.test',
            'password' => 'test-demo-password',
            'portal' => 'hospital',
            'hospital_id' => $hospital->id,
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $this->assertSame($hospital->id, auth()->user()->hospital_id);
        $this->assertNull(session('url.intended'));
        $this->get('/platform')->assertForbidden();
    }

    private function createHospital(string $name): Hospital
    {
        return Hospital::query()->create([
            'id' => (string) Str::uuid(),
            'slug' => Str::slug($name),
            'name' => $name,
            'is_active' => true,
        ]);
    }

    private function createStaffUser(bool $isActive): StaffUser
    {
        return StaffUser::query()->create([
            'id' => (string) Str::uuid(),
            'hospital_id' => null,
            'email' => 'staff@medipath.test',
            'password_hash' => Hash::make('correct-password'),
            'first_name' => 'Ama',
            'last_name' => 'Mensah',
            'role' => StaffRole::SuperAdmin,
            'is_active' => $isActive,
        ]);
    }
}
