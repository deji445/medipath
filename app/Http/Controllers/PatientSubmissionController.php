<?php

namespace App\Http\Controllers;

use App\Enums\ArrivalType;
use App\Enums\AssessmentStatus;
use App\Enums\ConsentType;
use App\Enums\SubmissionStatus;
use App\Enums\VisitStatus;
use App\Http\Requests\Submission\StoreHospitalSubmissionRequest;
use App\Models\AmbulanceRequest;
use App\Models\ConsentEvent;
use App\Models\HospitalSubmission;
use App\Models\Visit;
use App\Services\Routing\AmbulanceDemoPlanner;
use App\Services\Routing\HospitalRoutingService;
use App\Services\Submission\HospitalSubmissionSnapshot;
use App\Services\Verification\PhoneVerificationService;
use App\Support\DemoHospital;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PatientSubmissionController extends Controller
{
    public function review(Request $request, HospitalRoutingService $routing): Response|RedirectResponse
    {
        $visit = $this->activeVisit($request);

        if (! $visit) {
            return to_route('intake.start');
        }

        if ($visit->hospitalSubmission) {
            return to_route('submission.complete');
        }

        if ($visit->assessment?->status !== AssessmentStatus::Complete) {
            return to_route('assessment.ready');
        }

        $hospital = $visit->preselectedHospital;

        if (! $hospital) {
            return to_route('routing.index');
        }

        if (! $routing->eligibleHospital($visit, $hospital->getKey())) {
            return to_route('routing.index')->withErrors([
                'hospital_id' => 'The selected hospital is no longer available. Choose another facility.',
            ]);
        }

        return Inertia::render('submission/Review', [
            'hospital' => [
                'name' => $hospital->brand_name ?: $hospital->name,
                'fullName' => $hospital->name,
                'address' => $hospital->address,
                'isDemoHospital' => $hospital->getKey() === DemoHospital::ID,
                'isLivePartner' => (bool) $hospital->is_live_partner,
            ],
            'patient' => [
                'name' => trim($visit->patient->first_name.' '.$visit->patient->last_name),
                'age' => $visit->age_years,
            ],
            'assessment' => [
                'severity' => $visit->assessment->severity?->value,
                'summary' => $visit->assessment->symptom_summary,
            ],
            'sharedGroups' => [
                'Patient identity and contact details',
                'Current concern and assessment summary',
                'Medical conditions, allergies, and medicines',
                'Recorded vitals and supplied location',
            ],
        ]);
    }

    public function store(
        StoreHospitalSubmissionRequest $request,
        HospitalRoutingService $routing,
        HospitalSubmissionSnapshot $snapshot,
    ): RedirectResponse {
        $reference = $this->activeVisitReference($request);

        if (! $reference) {
            return to_route('intake.start');
        }

        return DB::transaction(function () use ($request, $reference, $routing, $snapshot): RedirectResponse {
            $visit = Visit::query()->lockForUpdate()->find($reference);

            if (! $visit) {
                return to_route('intake.start');
            }

            $visit->load(['assessment', 'patient', 'preselectedHospital', 'hospitalSubmission']);

            if ($visit->hospitalSubmission) {
                $request->session()->put('recent_submission_reference', $visit->hospitalSubmission->getKey());

                return to_route('submission.complete');
            }

            if ($visit->assessment?->status !== AssessmentStatus::Complete) {
                return to_route('assessment.ready');
            }

            $hospital = $visit->preselectedHospital;

            if (! $hospital || ! $routing->eligibleHospital($visit, $hospital->getKey())) {
                throw ValidationException::withMessages([
                    'share_consent' => 'The selected hospital is no longer available. Choose another facility before sharing.',
                ]);
            }

            $consent = ConsentEvent::query()->create([
                'patient_id' => $visit->patient_id,
                'visit_id' => $visit->getKey(),
                'hospital_id' => $hospital->getKey(),
                'consent_type' => ConsentType::HospitalShare,
                'consent_version' => 'hospital-share-v1',
                'granted' => true,
                'recorded_at' => now(),
            ]);

            $submission = HospitalSubmission::query()->create([
                'visit_id' => $visit->getKey(),
                'hospital_id' => $hospital->getKey(),
                'consent_event_id' => $consent->getKey(),
                'status' => SubmissionStatus::Received,
                'arrival_type' => ArrivalType::tryFrom(
                    (string) ($visit->intake_answers['arrival_type'] ?? ''),
                ) ?? ArrivalType::PreArrival,
                'severity' => $visit->assessment->severity,
                'recommended_action' => $visit->assessment->recommended_action,
                'submission_snapshot' => [...$snapshot->build($visit, $consent), 'live_partner_at_submission' => (bool) $hospital->is_live_partner],
            ]);

            $visit->update([
                'status' => VisitStatus::Submitted,
                'completed_at' => $visit->completed_at ?? now(),
            ]);

            $request->session()->put('recent_submission_reference', $submission->getKey());

            return to_route('submission.complete');
        });
    }

    public function complete(Request $request): Response|RedirectResponse
    {
        $visit = $this->activeVisit($request);
        $submission = $visit?->hospitalSubmission ?? $this->recentSubmission($request);

        if (! $submission) {
            return to_route('submission.track');
        }

        return $this->renderReceipt($submission, $visit?->hospitalSubmission !== null);
    }

    public function track(Request $request, PhoneVerificationService $verification): Response
    {
        return Inertia::render('submission/Track', [
            'recentReceiptAvailable' => $this->recentSubmission($request) !== null
                || $this->activeVisit($request)?->hospitalSubmission !== null,
            'phoneRecoveryAvailable' => $verification->supportsPrivateReceiptLookup(),
        ]);
    }

    public function recent(Request $request): Response|RedirectResponse
    {
        $phone = $request->session()->get('verified_tracking_phone');
        if (! is_string($phone)) {
            return to_route('submission.track');
        }

        $submissions = HospitalSubmission::query()
            ->with('hospital')
            ->whereHas('visit.patient', fn ($query) => $query->where('normalized_phone', $phone))
            ->orderByDesc('received_at')
            ->limit(10)
            ->get();

        return Inertia::render('submission/Recent', [
            'submissions' => $submissions->map(fn (HospitalSubmission $submission): array => [
                'reference' => $submission->getKey(),
                'hospital' => $submission->hospital->brand_name ?: $submission->hospital->name,
                'receivedAt' => $submission->received_at?->toIso8601String(),
                'status' => $submission->status->value,
            ])->all(),
        ]);
    }

    public function openRecent(Request $request, HospitalSubmission $submission): RedirectResponse
    {
        $phone = $request->session()->get('verified_tracking_phone');
        abort_unless(is_string($phone) && $submission->visit()->whereHas(
            'patient', fn ($query) => $query->where('normalized_phone', $phone)
        )->exists(), 404);

        $request->session()->put('tracked_submission_reference', $submission->getKey());

        return to_route('submission.receipt');
    }

    public function receipt(Request $request): Response|RedirectResponse
    {
        $reference = $request->session()->get('tracked_submission_reference');
        $submission = is_string($reference) ? HospitalSubmission::with('hospital')->find($reference) : null;

        return $submission ? $this->renderReceipt($submission, false) : to_route('submission.track');
    }

    public function requestAmbulanceDemo(Request $request): RedirectResponse
    {
        $visit = $this->activeVisit($request);
        $submission = $visit?->hospitalSubmission;

        if (! $visit || ! $submission) {
            return to_route('submission.review');
        }

        $location = $request->validate([
            'latitude' => 'nullable|numeric|between:-90,90|required_with:longitude',
            'longitude' => 'nullable|numeric|between:-180,180|required_with:latitude',
        ]);
        if (isset($location['latitude'], $location['longitude'])) {
            $visit->update(['latitude' => $location['latitude'], 'longitude' => $location['longitude']]);
        } else {
            // An earlier intake location may no longer be where the patient is waiting.
            $visit->update(['latitude' => null, 'longitude' => null]);
        }
        $snapshot = $submission->submission_snapshot;
        $snapshot['location'] = [
            ...($snapshot['location'] ?? []),
            'latitude' => $visit->latitude,
            'longitude' => $visit->longitude,
        ];
        $submission->update(['submission_snapshot' => $snapshot]);

        DB::transaction(function () use ($submission): void {
            HospitalSubmission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            AmbulanceRequest::firstOrCreate(['submission_id' => $submission->id], [
                'hospital_id' => $submission->hospital_id, 'status' => 'REQUESTED',
                'events' => [['status' => 'REQUESTED', 'at' => now()->toIso8601String()]],
            ]);
        });

        return to_route('submission.ambulance-demo');
    }

    public function shareAmbulanceLocation(Request $request): JsonResponse
    {
        $visit = $this->activeVisit($request);
        $submission = $visit?->hospitalSubmission;
        abort_unless($visit && $submission && AmbulanceRequest::where('submission_id', $submission->id)->exists(), 404);

        $coordinates = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'accuracy' => 'required|numeric|min:0|max:100000',
        ]);
        $visit->update(['latitude' => $coordinates['latitude'], 'longitude' => $coordinates['longitude']]);
        $snapshot = $submission->submission_snapshot;
        $snapshot['location'] = [
            ...($snapshot['location'] ?? []),
            ...$coordinates,
            'shared_at' => now()->toIso8601String(),
        ];
        $submission->update(['submission_snapshot' => $snapshot]);

        return response()->json(['shared' => true]);
    }

    private function renderReceipt(HospitalSubmission $submission, bool $showJourney): Response
    {
        $hospital = $submission->hospital;

        return Inertia::render('submission/Complete', [
            'showJourney' => $showJourney,
            'transport' => AmbulanceRequest::where('submission_id', $submission->id)->first()?->patientData(),
            'submission' => [
                'reference' => $submission->getKey(),
                'receivedAt' => $submission->received_at?->toIso8601String(),
                'acknowledgedAt' => $submission->acknowledged_at?->toIso8601String(),
                'status' => $submission->status->value,
            ],
            'hospital' => [
                'name' => $hospital->brand_name ?: $hospital->name,
                'fullName' => $hospital->name,
                'address' => $hospital->address,
                'isLivePartner' => $submission->wasSentToPartner(),
                'isDemoHospital' => $hospital->getKey() === DemoHospital::ID,
            ],
        ]);
    }

    public function ambulanceDemo(
        Request $request,
        AmbulanceDemoPlanner $planner,
    ): Response|RedirectResponse {
        $visit = $this->activeVisit($request);
        $submission = $visit?->hospitalSubmission;

        if (! $visit || ! $submission) {
            return to_route('submission.review');
        }

        $hospital = $submission->hospital;
        $transport = AmbulanceRequest::where('submission_id', $submission->id)->first();

        return Inertia::render('submission/AmbulanceDemo', [
            'submissionReference' => $submission->getKey(),
            'hospital' => [
                'name' => $hospital->brand_name ?: $hospital->name,
                'fullName' => $hospital->name,
                'address' => $hospital->address,
                'isLivePartner' => (bool) $hospital->is_live_partner,
            ],
            'plan' => $planner->plan($visit, $hospital),
            'emergencyContact' => [
                'label' => config('medipath.emergency.contact_label'),
                'phone' => config('medipath.emergency.phone'),
            ],
            'ambulanceRequest' => $transport?->patientData(),
        ]);
    }

    private function activeVisit(Request $request): ?Visit
    {
        $reference = $this->activeVisitReference($request);

        if (! $reference) {
            return null;
        }

        return Visit::query()
            ->with(['assessment', 'patient', 'preselectedHospital', 'hospitalSubmission.hospital'])
            ->find($reference);
    }

    private function recentSubmission(Request $request): ?HospitalSubmission
    {
        $reference = $request->session()->get('recent_submission_reference');

        return is_string($reference) ? HospitalSubmission::with('hospital')->find($reference) : null;
    }

    private function activeVisitReference(Request $request): ?string
    {
        $reference = $request->session()->get('active_visit_reference');

        return is_string($reference) && $reference !== '' ? $reference : null;
    }
}
