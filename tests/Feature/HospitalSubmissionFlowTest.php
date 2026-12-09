<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\AmbulanceRequest;
use App\Models\HospitalSubmission;
use App\Models\StaffUser;
use App\Models\Visit;
use App\Services\Routing\HospitalRoutingService;
use App\Support\DemoHospital;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HospitalSubmissionFlowTest extends TestCase
{
    private const PATIENT_ID = '10000000-0000-4000-8000-000000000001';

    private const VISIT_ID = '20000000-0000-4000-8000-000000000001';

    private const HOSPITAL_ID = '30000000-0000-4000-8000-000000000001';

    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropIfExists('ambulance_requests');
        Schema::dropIfExists('ambulance_vehicles');

        foreach (['hospital_submissions', 'consent_events', 'assessments', 'patient_medications', 'patient_allergies', 'patient_conditions', 'visits', 'hospitals', 'patients'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('patients', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('normalized_phone')->unique();
            $table->string('first_name');
            $table->string('last_name');
            $table->date('date_of_birth')->nullable();
            $table->timestamps();
        });

        foreach (['patient_conditions', 'patient_allergies'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('patient_id');
                $table->string('name');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        Schema::create('patient_medications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('patient_id');
            $table->string('name');
            $table->string('dose')->nullable();
            $table->string('frequency')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('hospitals', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('capability');
            $table->string('routing_mode');
            $table->boolean('accepting_submissions')->default(true);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_live_partner')->default(false);
            $table->string('brand_name')->nullable();
            $table->string('brand_color')->nullable();
            $table->string('logo_url')->nullable();
            $table->string('address')->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->text('directory_source_url')->nullable();
            $table->timestamp('directory_verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('visits', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('patient_id');
            $table->uuid('preselected_hospital_id')->nullable();
            $table->string('status');
            $table->string('filling_as');
            $table->string('respondent_name')->nullable();
            $table->string('relationship_to_patient')->nullable();
            $table->unsignedSmallInteger('age_years');
            $table->string('sex_at_birth');
            $table->string('pregnancy_status');
            $table->json('intake_answers');
            $table->json('manual_vitals')->nullable();
            $table->json('wearable_vitals')->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->string('manual_location')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('assessments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('visit_id')->unique();
            $table->string('status');
            $table->string('severity')->nullable();
            $table->string('recommended_action')->nullable();
            $table->text('symptom_summary')->nullable();
            $table->json('red_flags');
            $table->json('reason_codes');
            $table->boolean('deterministic_red_flag_match')->default(false);
            $table->string('ai_schema_version')->default('1.0');
            $table->string('provider_model')->nullable();
            $table->unsignedSmallInteger('question_count')->default(0);
            $table->string('error_code')->nullable();
            $table->timestamps();
        });

        Schema::create('consent_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('patient_id');
            $table->uuid('visit_id');
            $table->uuid('hospital_id')->nullable();
            $table->string('consent_type');
            $table->string('consent_version');
            $table->boolean('granted');
            $table->timestamp('recorded_at');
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

        (require database_path('migrations/2026_11_25_000001_create_demo_dispatch.php'))->up();
        $this->seedCompletedVisit();
    }

    public function test_consent_review_names_the_destination_and_disclosure_scope(): void
    {
        $this->withSession($this->visitSession())
            ->get(route('submission.review'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('submission/Review')
                ->where('hospital.name', 'MediPath General')
                ->where('hospital.isLivePartner', false)
                ->where('patient.name', 'Demo Patient')
                ->where('assessment.severity', 'MEDIUM')
                ->has('sharedGroups', 4));
    }

    public function test_submission_requires_explicit_consent(): void
    {
        $this->withSession($this->visitSession())
            ->post(route('submission.store'))
            ->assertSessionHasErrors('share_consent');

        $this->assertDatabaseCount('consent_events', 0);
        $this->assertDatabaseCount('hospital_submissions', 0);
    }

    public function test_consented_submission_reaches_only_the_selected_hospital_dashboard(): void
    {
        $this->withSession($this->visitSession())
            ->post(route('submission.store'), ['share_consent' => '1'])
            ->assertRedirect(route('submission.complete'));

        $this->assertDatabaseHas('consent_events', [
            'visit_id' => self::VISIT_ID,
            'hospital_id' => self::HOSPITAL_ID,
            'consent_type' => 'HOSPITAL_SHARE',
            'granted' => true,
        ]);
        $this->assertDatabaseHas('hospital_submissions', [
            'visit_id' => self::VISIT_ID,
            'hospital_id' => self::HOSPITAL_ID,
            'status' => 'RECEIVED',
        ]);
        $this->assertDatabaseHas('visits', [
            'id' => self::VISIT_ID,
            'status' => 'SUBMITTED',
        ]);

        $submission = HospitalSubmission::query()->firstOrFail();
        $this->assertSame('+233200000099', $submission->submission_snapshot['patient']['phone']);
        $this->assertSame(['Asthma'], $submission->submission_snapshot['conditions']);
        $this->assertSame('Accra', $submission->submission_snapshot['location']['manual']);

        $this->actingAs($this->staff())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('counts.waiting', 1)
                ->has('submissions.data', 1)
                ->where('submissions.data.0.patient.name', 'Demo Patient')
                ->where('submissions.data.0.patient.phone', '+233200000099')
                ->where('submissions.data.0.location.manual', 'Accra'));
    }

    public function test_tracking_reopens_only_the_verified_receipt_and_shows_staff_acknowledgement(): void
    {
        DB::table('hospitals')->where('id', self::HOSPITAL_ID)->update(['is_live_partner' => true]);
        $this->withSession($this->visitSession())->post(route('submission.store'), ['share_consent' => '1']);
        $submission = HospitalSubmission::firstOrFail();
        $this->actingAs($this->staff())
            ->patch(route('dashboard.submissions.status', $submission), ['status' => 'ACKNOWLEDGED'])
            ->assertSessionHasNoErrors();
        $time = $submission->refresh()->acknowledged_at;
        $this->assertNotNull($time);
        $this->app['auth']->forgetGuards();
        config(['medipath.phone_verification.driver' => 'demo', 'medipath.phone_verification.demo_code' => '123456']);

        foreach ([['0241234567', true, false], ['0200000099', false, false], ['0200000099', true, true]] as [$phone, $private, $allowed]) {
            $this->post('/intake/lookup', ['phone_number' => $phone, 'tracking_reference' => $submission->id])
                ->assertRedirect('/intake/verify-phone');
            $response = $this->withSession(['intake.pending_phone_verification.private_sms' => $private])
                ->post('/intake/verify-phone', ['code' => '123456']);
            $response->assertSessionMissing('intake.patient_id')->assertSessionMissing('active_visit_reference');

            if (! $allowed) {
                $response->assertRedirect(route('submission.track'))->assertSessionHasErrors('tracking_reference');
                $this->get(route('submission.receipt'))->assertRedirect(route('submission.track'));

                continue;
            }

            $response->assertRedirect(route('submission.receipt'));
            $this->get(route('submission.receipt'))->assertInertia(fn (Assert $page) => $page
                ->where('submission.reference', $submission->id)
                ->where('submission.acknowledgedAt', $time->toIso8601String())
                ->where('showJourney', false)
                ->missing('patient'));
        }
    }

    public function test_recent_receipt_can_be_reopened_on_the_same_device_without_its_reference(): void
    {
        $this->get(route('submission.track'))->assertInertia(fn (Assert $page) => $page
            ->component('submission/Track')
            ->where('recentReceiptAvailable', false));

        $this->withSession($this->visitSession())
            ->post(route('submission.store'), ['share_consent' => '1'])
            ->assertRedirect(route('submission.complete'));

        $this->get(route('submission.track'))->assertInertia(fn (Assert $page) => $page
            ->component('submission/Track')
            ->where('recentReceiptAvailable', true));
        $this->get(route('submission.complete'))->assertInertia(fn (Assert $page) => $page
            ->component('submission/Complete')
            ->where('submission.reference', HospitalSubmission::firstOrFail()->id));

        $this->get(route('intake.start', ['restart' => 1]));
        $this->get(route('submission.track'))->assertInertia(fn (Assert $page) => $page
            ->where('recentReceiptAvailable', true));
        $this->get(route('submission.complete'))->assertInertia(fn (Assert $page) => $page
            ->where('submission.reference', HospitalSubmission::firstOrFail()->id));
    }

    public function test_reference_free_recovery_requires_a_private_sms_code_and_matching_phone(): void
    {
        $this->withSession($this->visitSession())
            ->post(route('submission.store'), ['share_consent' => '1']);
        $submission = HospitalSubmission::firstOrFail();

        config(['medipath.phone_verification.driver' => 'demo', 'medipath.phone_verification.real_sms_enabled' => false]);
        $this->post(route('intake.lookup'), [
            'phone_number' => '0200000099', 'recover_submissions' => '1',
        ])->assertSessionHasErrors('phone_number');

        $challenge = [
            'phone' => '+233200000099',
            'code_hash' => Hash::make('123456'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10)->toIso8601String(),
            'private_sms' => false,
        ];
        $this->withSession([
            'intake.recover_submissions' => true,
            'intake.pending_phone_verification' => $challenge,
        ])->post(route('intake.phone.confirm'), ['code' => '123456'])
            ->assertRedirect(route('submission.track'));

        $challenge['private_sms'] = true;
        $this->withSession([
            'intake.recover_submissions' => true,
            'intake.pending_phone_verification' => $challenge,
        ])->post(route('intake.phone.confirm'), ['code' => '123456'])
            ->assertRedirect(route('submission.recent'));
        $this->get(route('submission.recent'))->assertInertia(fn (Assert $page) => $page
            ->component('submission/Recent')
            ->has('submissions', 1)
            ->where('submissions.0.reference', $submission->getKey()));
        $this->post(route('submission.recent.open', $submission))
            ->assertRedirect(route('submission.receipt'));

        $this->withSession(['verified_tracking_phone' => '+233200000001'])
            ->post(route('submission.recent.open', $submission))->assertNotFound();
    }

    public function test_repeating_the_final_request_does_not_duplicate_the_submission(): void
    {
        $this->withSession($this->visitSession())
            ->post(route('submission.store'), ['share_consent' => '1'])
            ->assertRedirect(route('submission.complete'));

        $this->withSession($this->visitSession())
            ->post(route('submission.store'), ['share_consent' => '1'])
            ->assertRedirect(route('submission.complete'));

        $this->assertDatabaseCount('consent_events', 1);
        $this->assertDatabaseCount('hospital_submissions', 1);
    }

    public function test_a_submitted_visit_can_open_the_clearly_labelled_ambulance_demo(): void
    {
        $this->withSession($this->visitSession())
            ->post(route('submission.store'), ['share_consent' => '1'])
            ->assertRedirect(route('submission.complete'));

        $this->withSession($this->visitSession())
            ->get(route('submission.ambulance-demo'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('submission/AmbulanceDemo')
                ->where('hospital.name', 'MediPath General')
                ->where('plan.distanceKm', 6.4)
                ->where('plan.usesEstimatedLocation', true)
                ->where('plan.hospitalCoordinates.latitude', 5.556)
                ->where('plan.hospitalCoordinates.longitude', -0.1969)
                ->where('plan.patientCoordinates', null)
                ->where('emergencyContact.phone', '112'));
    }

    public function test_a_submitted_visit_can_create_a_demo_ambulance_request(): void
    {
        $this->withSession($this->visitSession())
            ->post(route('submission.store'), ['share_consent' => '1'])
            ->assertRedirect(route('submission.complete'));

        $this->post(route('submission.ambulance-request'))
            ->assertRedirect(route('submission.ambulance-demo'));

        $this->get(route('submission.ambulance-demo'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('ambulanceRequest.status', 'REQUESTED')
                ->where('ambulanceRequest.requestedAt', fn ($value) => is_string($value)));
    }

    public function test_ambulance_request_uses_fresh_shared_coordinates_instead_of_a_guessed_map_point(): void
    {
        $this->withSession($this->visitSession())
            ->post(route('submission.store'), ['share_consent' => '1']);

        $this->post(route('submission.ambulance-request'), [
            'latitude' => 5.603717,
            'longitude' => -0.186964,
        ])->assertRedirect(route('submission.ambulance-demo'));

        $this->get(route('submission.ambulance-demo'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('plan.patientCoordinates.latitude', 5.603717)
                ->where('plan.patientCoordinates.longitude', -0.186964));
    }

    public function test_patient_can_explicitly_refresh_location_for_hospital_staff(): void
    {
        $this->withSession($this->visitSession())
            ->post(route('submission.store'), ['share_consent' => '1']);
        $this->post(route('submission.ambulance-request'));

        $this->postJson(route('submission.ambulance-location'), [
            'latitude' => 5.603717,
            'longitude' => -0.186964,
            'accuracy' => 18,
        ])->assertOk()->assertJsonPath('shared', true);

        $location = HospitalSubmission::firstOrFail()->submission_snapshot['location'];
        $this->assertSame(5.603717, $location['latitude']);
        $this->assertSame(-0.186964, $location['longitude']);
        $this->assertSame(18, $location['accuracy']);
        $this->assertNotEmpty($location['shared_at']);
    }

    public function test_a_walk_in_visit_is_submitted_with_the_walk_in_arrival_type(): void
    {
        DB::table('visits')->where('id', self::VISIT_ID)->update([
            'intake_answers' => json_encode([
                'main_complaint' => 'Persistent headache',
                'arrival_type' => 'WALK_IN_QR',
            ], JSON_THROW_ON_ERROR),
        ]);

        $this->withSession($this->visitSession())
            ->post(route('submission.store'), ['share_consent' => '1'])
            ->assertRedirect(route('submission.complete'));

        $this->assertDatabaseHas('hospital_submissions', [
            'visit_id' => self::VISIT_ID,
            'arrival_type' => 'WALK_IN_QR',
        ]);
    }

    public function test_patient_request_dispatch_assignment_and_tracking_are_connected(): void
    {
        $this->withSession($this->visitSession())->post(route('submission.store'), ['share_consent' => '1']);
        $submission = HospitalSubmission::firstOrFail();
        $this->post(route('submission.ambulance-request'));
        $this->post(route('submission.ambulance-request'));
        $this->assertDatabaseCount('ambulance_requests', 1);
        $transport = AmbulanceRequest::firstOrFail();
        $vehicleId = '90000000-0000-4000-8000-000000000001';
        DB::table('ambulance_vehicles')->insert(['id' => $vehicleId, 'hospital_id' => self::HOSPITAL_ID, 'name' => 'Test ambulance', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($this->staff())->get('/hospital/dispatch')
            ->assertInertia(fn (Assert $page) => $page->component('hospital/Dispatch')->has('requests.data', 1));
        $this->patch(route('dashboard.submissions.status', $submission), ['status' => 'ACKNOWLEDGED'])->assertSessionHasNoErrors();
        $this->get('/medi/context')->assertJsonPath('submission.status', 'ACKNOWLEDGED');
        $this->patch('/hospital/dispatch/'.$transport->id, ['status' => 'COMPLETED'])->assertSessionHasErrors('status');
        $this->patch('/hospital/dispatch/'.$transport->id, ['status' => 'ASSIGNED', 'vehicle_id' => $vehicleId, 'crew' => 'Demo crew A', 'eta_minutes' => 12])->assertSessionHasNoErrors();
        $this->get(route('submission.ambulance-demo'))->assertInertia(fn (Assert $page) => $page
            ->where('ambulanceRequest.status', 'ASSIGNED')->where('ambulanceRequest.vehicle', 'Test ambulance')->where('ambulanceRequest.etaMinutes', 12));
        foreach (['EN_ROUTE', 'AT_PATIENT', 'RETURNING', 'COMPLETED'] as $status) {
            $this->patch('/hospital/dispatch/'.$transport->id, ['status' => $status])->assertSessionHasNoErrors();
            $this->get('/medi/context')->assertJsonPath('transport.status', $status);
        }
        $this->assertCount(6, $transport->refresh()->events);
        $this->get('/hospital/dispatch')->assertInertia(fn (Assert $page) => $page->where('vehicles.0.available', true));
        $this->get(route('submission.complete'))->assertInertia(fn (Assert $page) => $page->where('transport.status', 'COMPLETED'));
    }

    public function test_dispatch_rejects_other_tenants_and_double_booking(): void
    {
        $this->withSession($this->visitSession())->post(route('submission.store'), ['share_consent' => '1']);
        $this->post(route('submission.ambulance-request'));
        $transport = AmbulanceRequest::firstOrFail();
        $staff = $this->staff();
        $staff->hospital_id = DemoHospital::ID;
        $this->actingAs($staff)->patch('/hospital/dispatch/'.$transport->id, ['status' => 'CANCELLED'])->assertNotFound();
        $this->get('/hospital/dispatch')->assertInertia(fn (Assert $page) => $page->has('requests.data', 0));
        $this->actingAs($this->staff())->patch('/hospital/dispatch/'.$transport->id, [
            'status' => 'ASSIGNED', 'vehicle_id' => 'de000000-0000-4000-8000-000000000011', 'crew' => 'Demo crew',
        ])->assertSessionHasErrors('vehicle_id');

        DB::table('ambulance_vehicles')->where('id', 'de000000-0000-4000-8000-000000000011')->update(['hospital_id' => self::HOSPITAL_ID]);
        $this->patch('/hospital/dispatch/'.$transport->id, ['status' => 'ASSIGNED', 'vehicle_id' => 'de000000-0000-4000-8000-000000000011', 'crew' => 'Demo crew'])->assertSessionHasNoErrors();
        $copy = HospitalSubmission::firstOrFail()->replicate();
        $copy->visit_id = '20000000-0000-4000-8000-000000000002';
        $copy->consent_event_id = '30000000-0000-4000-8000-000000000002';
        $copy->save();
        $other = AmbulanceRequest::create(['submission_id' => $copy->id, 'hospital_id' => self::HOSPITAL_ID, 'status' => 'REQUESTED', 'events' => []]);
        $this->patch('/hospital/dispatch/'.$other->id, ['status' => 'ASSIGNED', 'vehicle_id' => 'de000000-0000-4000-8000-000000000011', 'crew' => 'Other crew'])->assertSessionHasErrors('vehicle_id');
        $this->patch('/hospital/dispatch/'.$transport->id, ['status' => 'CANCELLED'])->assertSessionHasNoErrors();
        $this->patch('/hospital/dispatch/'.$other->id, ['status' => 'ASSIGNED', 'vehicle_id' => 'de000000-0000-4000-8000-000000000011', 'crew' => 'Other crew'])->assertSessionHasNoErrors();
    }

    public function test_medi_does_not_reveal_a_case_from_an_untrusted_query_parameter(): void
    {
        $this->get('/medi/context?active_visit_reference='.self::VISIT_ID)
            ->assertOk()->assertJsonPath('submission', null)->assertJsonPath('transport', null)->assertJsonPath('hasIntake', false);
    }

    public function test_super_admin_can_operate_only_the_fictional_demo_hospital(): void
    {
        $visit = Visit::findOrFail(self::VISIT_ID);
        $routing = app(HospitalRoutingService::class);
        $this->assertNotContains(DemoHospital::ID, array_column($routing->recommendations($visit), 'id'));
        $this->get('/emergency')->assertInertia(fn (Assert $page) => $page
            ->has('hospitals', 1)->where('hospitals.0.id', self::HOSPITAL_ID));
        $visit->update(['preselected_hospital_id' => DemoHospital::ID]);
        $this->assertSame([DemoHospital::ID], array_column($routing->recommendations($visit), 'id'));
        $this->withSession($this->visitSession())->post(route('submission.store'), ['share_consent' => '1'])->assertSessionHasNoErrors();
        $this->post(route('submission.ambulance-request'));
        $staff = $this->staff();
        $staff->role = StaffRole::SuperAdmin;
        $staff->hospital_id = null;
        $this->actingAs($staff)->get('/demo/hospital?status=ALL')->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')->where('hospital.name', 'MediPath Demo Hospital')->has('submissions.data', 1));
        $submission = HospitalSubmission::firstOrFail();
        $this->patch(route('dashboard.submissions.status', $submission), ['status' => 'ACKNOWLEDGED'])->assertSessionHasNoErrors();
        $this->get('/medi/context')->assertJsonPath('submission.isDemo', true)->assertJsonPath('submission.status', 'ACKNOWLEDGED');
        $this->get('/hospital/dispatch')->assertInertia(fn (Assert $page) => $page->has('requests.data', 1)->has('vehicles', 2));
        $this->patch('/hospital/dispatch/'.AmbulanceRequest::firstOrFail()->id, [
            'status' => 'ASSIGNED', 'vehicle_id' => 'de000000-0000-4000-8000-000000000011', 'crew' => 'Demo crew',
        ])->assertSessionHasNoErrors();
        $submission->update(['hospital_id' => self::HOSPITAL_ID]);
        $this->patch(route('dashboard.submissions.status', $submission), ['status' => 'IN_TRIAGE'])->assertNotFound();
    }

    /** @return array<string, string> */
    private function visitSession(): array
    {
        return ['active_visit_reference' => self::VISIT_ID];
    }

    private function seedCompletedVisit(): void
    {
        $now = now();

        DB::table('patients')->insert([
            'id' => self::PATIENT_ID,
            'normalized_phone' => '+233200000099',
            'first_name' => 'Demo',
            'last_name' => 'Patient',
            'date_of_birth' => '1990-01-01',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('patient_conditions')->insert([
            'id' => '40000000-0000-4000-8000-000000000001',
            'patient_id' => self::PATIENT_ID,
            'name' => 'Asthma',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('patient_allergies')->insert([
            'id' => '50000000-0000-4000-8000-000000000001',
            'patient_id' => self::PATIENT_ID,
            'name' => 'Penicillin',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('patient_medications')->insert([
            'id' => '60000000-0000-4000-8000-000000000001',
            'patient_id' => self::PATIENT_ID,
            'name' => 'Salbutamol',
            'dose' => '2 puffs',
            'frequency' => 'As needed',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('hospitals')->insert([
            'id' => self::HOSPITAL_ID,
            'slug' => 'medipath-general',
            'name' => 'MediPath General Hospital',
            'brand_name' => 'MediPath General',
            'capability' => 'ER_CAPABLE',
            'routing_mode' => 'AUTO',
            'accepting_submissions' => true,
            'is_active' => true,
            'address' => 'Demo location A, Accra',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('visits')->insert([
            'id' => self::VISIT_ID,
            'patient_id' => self::PATIENT_ID,
            'preselected_hospital_id' => self::HOSPITAL_ID,
            'status' => 'ASSESSMENT_COMPLETE',
            'filling_as' => 'SELF',
            'age_years' => 36,
            'sex_at_birth' => 'FEMALE',
            'pregnancy_status' => 'NOT_PREGNANT',
            'intake_answers' => json_encode([
                'main_complaint' => 'Persistent headache',
                'symptom_details' => 'Pain worsens with movement',
                'symptom_onset' => 'Two days ago',
            ], JSON_THROW_ON_ERROR),
            'manual_vitals' => json_encode(['temperature_c' => 37.4], JSON_THROW_ON_ERROR),
            'manual_location' => 'Accra',
            'started_at' => $now,
            'completed_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('assessments')->insert([
            'id' => '70000000-0000-4000-8000-000000000001',
            'visit_id' => self::VISIT_ID,
            'status' => 'COMPLETE',
            'severity' => 'MEDIUM',
            'recommended_action' => 'SEEK_CARE_SOON',
            'symptom_summary' => 'Persistent headache that is getting worse.',
            'red_flags' => json_encode([], JSON_THROW_ON_ERROR),
            'reason_codes' => json_encode(['SYMPTOMS_WORSENING'], JSON_THROW_ON_ERROR),
            'deterministic_red_flag_match' => false,
            'question_count' => 6,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function staff(): StaffUser
    {
        $staff = new StaffUser;
        $staff->forceFill([
            'id' => '80000000-0000-4000-8000-000000000001',
            'hospital_id' => self::HOSPITAL_ID,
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
