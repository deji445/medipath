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
use App\Support\DemoHospital;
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

        return DB::transaction(function () use ($reference, $routing, $snapshot): RedirectResponse {
            $visit = Visit::query()->lockForUpdate()->find($reference);

            if (! $visit) {
                return to_route('intake.start');
            }

            $visit->load(['assessment', 'patient', 'preselectedHospital', 'hospitalSubmission']);

            if ($visit->hospitalSubmission) {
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

            HospitalSubmission::query()->create([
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

            return to_route('submission.complete');
        });
    }

    public function complete(Request $request): Response|RedirectResponse
    {
        $visit = $this->activeVisit($request);
        $submission = $visit?->hospitalSubmission;

        if (! $visit || ! $submission) {
            return to_route('submission.review');
        }

        return $this->renderReceipt($submission, true);
    }

    public function track(Request $request): Response
    {
        return Inertia::render('submission/Track', [
            'recentReceiptAvailable' => $this->activeVisit($request)?->hospitalSubmission !== null,
        ]);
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

        DB::transaction(function () use ($submission): void {
            HospitalSubmission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            AmbulanceRequest::firstOrCreate(['submission_id' => $submission->id], [
                'hospital_id' => $submission->hospital_id, 'status' => 'REQUESTED',
                'events' => [['status' => 'REQUESTED', 'at' => now()->toIso8601String()]],
            ]);
        });

        return to_route('submission.ambulance-demo');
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

    private function activeVisitReference(Request $request): ?string
    {
        $reference = $request->session()->get('active_visit_reference');

        return is_string($reference) && $reference !== '' ? $reference : null;
    }
}
