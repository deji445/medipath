<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\StaffUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HospitalAdmissionsDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('hospitals', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('capability');
            $table->string('routing_mode');
            $table->boolean('accepting_submissions')->default(true);
            $table->boolean('is_active')->default(true);
            $table->string('brand_name')->nullable();
            $table->string('brand_color')->nullable();
            $table->string('logo_url')->nullable();
            $table->string('address')->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->timestamps();
        });

        Schema::create('hospital_submissions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('visit_id')->unique();
            $table->uuid('hospital_id');
            $table->uuid('consent_event_id')->unique();
            $table->string('status');
            $table->string('arrival_type');
            $table->string('severity');
            $table->string('recommended_action');
            $table->json('submission_snapshot');
            $table->timestamp('received_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        $this->hospital('00000000-0000-4000-8000-000000000001', 'hospital-a');
        $this->hospital('00000000-0000-4000-8000-000000000002', 'hospital-b');
    }

    public function test_dashboard_is_scoped_to_the_authenticated_staff_hospital(): void
    {
        $this->submission('10000000-0000-4000-8000-000000000001', '00000000-0000-4000-8000-000000000001', 'HIGH', 'RECEIVED', 'Ama Mensah');
        $this->submission('10000000-0000-4000-8000-000000000002', '00000000-0000-4000-8000-000000000002', 'HIGH', 'RECEIVED', 'Other Patient');

        $this->actingAs($this->staff('00000000-0000-4000-8000-000000000001'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('counts.highPriority', 1)
                ->where('auth.hospital.name', 'Hospital-a')
                ->where('auth.hospital.initials', 'HA')
                ->where('auth.hospital.color', '#315D78')
                ->has('submissions.data', 1)
                ->where('submissions.data.0.patient.name', 'Ama Mensah')
            );

        $this->actingAs($this->staff('00000000-0000-4000-8000-000000000002'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.hospital.name', 'Hospital-b')
                ->where('auth.hospital.initials', 'HB')
                ->where('auth.hospital.color', '#76573D')
                ->where('submissions.data.0.patient.name', 'Other Patient')
            );
    }

    public function test_tenant_entry_requires_membership_of_the_requested_hospital(): void
    {
        $this->get('/hospitals/hospital-a')->assertRedirect('/hospital/login');
        $this->actingAs($this->staff('00000000-0000-4000-8000-000000000001'))
            ->get('/hospitals/hospital-a')->assertRedirect('/dashboard');
        $this->get('/hospitals/hospital-b')->assertForbidden();
    }

    public function test_queue_is_ordered_by_newest_receipt_across_severity_levels(): void
    {
        $older = '10000000-0000-4000-8000-000000000005';
        $newer = '10000000-0000-4000-8000-000000000006';
        $hospital = '00000000-0000-4000-8000-000000000001';
        $this->submission($older, $hospital, 'HIGH', 'RECEIVED', 'Older Patient');
        $this->submission($newer, $hospital, 'LOW', 'RECEIVED', 'Newer Patient');
        DB::table('hospital_submissions')->where('id', $older)->update(['received_at' => now()->subDay()]);
        DB::table('hospital_submissions')->where('id', $newer)->update(['received_at' => now()->subMinute()]);

        $this->actingAs($this->staff($hospital))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('submissions.data.0.patient.name', 'Newer Patient')
                ->where('submissions.data.1.patient.name', 'Older Patient')
            );
    }

    public function test_beds_preview_is_scoped_to_hospital_staff(): void
    {
        $this->get(route('hospital.beds'))->assertRedirect();

        $this->actingAs($this->staff('00000000-0000-4000-8000-000000000001'))
            ->get(route('hospital.beds'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('hospital/Beds'));

        $admin = $this->staff('00000000-0000-4000-8000-000000000001');
        $admin->role = StaffRole::SuperAdmin;
        $admin->hospital_id = null;
        $this->actingAs($admin)->get(route('hospital.beds'))->assertForbidden();
    }

    public function test_super_admin_is_guided_to_hospital_setup_instead_of_a_forbidden_page(): void
    {
        $admin = $this->staff('00000000-0000-4000-8000-000000000001');
        $admin->role = StaffRole::SuperAdmin;
        $admin->hospital_id = null;

        $this->actingAs($admin)
            ->get('/hospitals/hospital-a')
            ->assertRedirect(route('platform.hospitals.show', [
                'hospital' => '00000000-0000-4000-8000-000000000001',
                'workspace' => 'staff',
            ]));
    }

    public function test_staff_cannot_update_another_hospitals_submission(): void
    {
        $this->submission('10000000-0000-4000-8000-000000000003', '00000000-0000-4000-8000-000000000002', 'MEDIUM', 'RECEIVED', 'Other Patient');

        $this->actingAs($this->staff('00000000-0000-4000-8000-000000000001'))
            ->patch(route('dashboard.submissions.status', '10000000-0000-4000-8000-000000000003'), ['status' => 'ACKNOWLEDGED'])
            ->assertNotFound();

        $this->assertDatabaseHas('hospital_submissions', ['id' => '10000000-0000-4000-8000-000000000003', 'status' => 'RECEIVED']);
    }

    public function test_case_status_advances_in_the_expected_order(): void
    {
        $id = '10000000-0000-4000-8000-000000000004';
        $this->submission($id, '00000000-0000-4000-8000-000000000001', 'LOW', 'RECEIVED', 'Kojo Asare');

        $this->actingAs($this->staff('00000000-0000-4000-8000-000000000001'))
            ->patch(route('dashboard.submissions.status', $id), ['status' => 'ACKNOWLEDGED'])
            ->assertRedirect();

        $this->assertDatabaseHas('hospital_submissions', ['id' => $id, 'status' => 'ACKNOWLEDGED']);
    }

    public function test_closed_case_keeps_its_total_open_time_in_the_closed_view(): void
    {
        $id = '10000000-0000-4000-8000-000000000007';
        $hospital = '00000000-0000-4000-8000-000000000001';
        $this->submission($id, $hospital, 'LOW', 'RECEIVED', 'Kojo Asare');
        DB::table('hospital_submissions')->where('id', $id)->update([
            'received_at' => now()->subMinutes(90),
            'status' => 'IN_TRIAGE',
        ]);

        $this->actingAs($this->staff($hospital))
            ->patch(route('dashboard.submissions.status', $id), ['status' => 'CLOSED'])
            ->assertRedirect();

        $this->assertNotNull(DB::table('hospital_submissions')->where('id', $id)->value('closed_at'));

        $this->get(route('dashboard', ['status' => 'CLOSED']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('submissions.data.0.status', 'CLOSED')
                ->where('submissions.data.0.totalOpenSeconds', 5400)
                ->has('submissions.data.0.closedAt')
            );
    }

    private function hospital(string $id, string $slug): void
    {
        DB::table('hospitals')->insert([
            'id' => $id, 'slug' => $slug, 'name' => ucfirst($slug),
            'capability' => 'ER_CAPABLE', 'routing_mode' => 'MANUAL',
            'brand_color' => $slug === 'hospital-a' ? '#315D78' : '#76573D',
            'accepting_submissions' => true, 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function submission(string $id, string $hospitalId, string $severity, string $status, string $patientName): void
    {
        DB::table('hospital_submissions')->insert([
            'id' => $id,
            'visit_id' => str_replace('10000000', '20000000', $id),
            'hospital_id' => $hospitalId,
            'consent_event_id' => str_replace('10000000', '30000000', $id),
            'status' => $status,
            'arrival_type' => 'PRE_ARRIVAL',
            'severity' => $severity,
            'recommended_action' => match ($severity) {
                'HIGH' => 'SEEK_EMERGENCY_CARE_NOW',
                'MEDIUM' => 'SEEK_CARE_SOON',
                default => 'ROUTINE_CARE_OR_SELF_CARE',
            },
            'submission_snapshot' => json_encode([
                'patient' => ['name' => $patientName, 'age' => 35, 'sex_at_birth' => 'FEMALE'],
                'main_concern' => 'Shortness of breath',
                'symptom_summary' => 'Symptoms reported during digital intake.',
                'red_flags' => $severity === 'HIGH' ? ['Difficulty breathing'] : [],
                'consent_recorded_at' => now()->toIso8601String(),
            ], JSON_THROW_ON_ERROR),
            'received_at' => now()->subMinutes(20),
            'updated_at' => now(),
        ]);
    }

    private function staff(string $hospitalId): StaffUser
    {
        $staff = new StaffUser;
        $staff->forceFill([
            'id' => '40000000-0000-4000-8000-000000000001',
            'hospital_id' => $hospitalId,
            'email' => 'triage@example.test',
            'first_name' => 'Triage',
            'last_name' => 'Nurse',
            'role' => StaffRole::Triage,
            'is_active' => true,
        ]);
        $staff->exists = true;

        return $staff;
    }
}
