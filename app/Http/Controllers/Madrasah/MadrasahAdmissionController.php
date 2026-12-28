<?php

namespace App\Http\Controllers\Madrasah;

use App\Actions\RecordActivity;
use App\Http\Controllers\Controller;
use App\Models\Madrasah\MadrasahAdmission;
use App\Models\Madrasah\MadrasahApplicant;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MadrasahAdmissionController extends Controller
{
    public function edit(): Response
    {
        Gate::authorize('madrasah.manage');

        $admission = MadrasahAdmission::current()->load('brochureMedia');
        $applicants = MadrasahApplicant::query()
            ->with('unit:id,name,level')
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        return Inertia::render('madrasah/admissions', [
            'admission' => $admission,
            'applicants' => $applicants,
            'modes' => MadrasahAdmission::MODES,
            'applicantStatuses' => MadrasahApplicant::STATUSES,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $validated = $request->validate([
            'academic_year' => ['required', 'string', 'max:40'],
            'is_open' => ['boolean'],
            'headline' => ['nullable', 'string', 'max:200'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'registration_mode' => ['required', 'string', Rule::in(MadrasahAdmission::MODES)],
            'committee_whatsapp' => ['nullable', 'string', 'max:40'],
            'brochure_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
            'flow_steps' => ['nullable', 'array', 'max:15'],
            'flow_steps.*.title' => ['required', 'string', 'max:160'],
            'flow_steps.*.description' => ['nullable', 'string', 'max:600'],
            'requirements' => ['nullable', 'array', 'max:30'],
            'requirements.*' => ['nullable', 'string', 'max:255'],
            'schedule_notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $steps = [];
        foreach ($validated['flow_steps'] ?? [] as $step) {
            $title = trim((string) ($step['title'] ?? ''));
            if ($title !== '') {
                $steps[] = [
                    'title' => $title,
                    'description' => trim((string) ($step['description'] ?? '')),
                ];
            }
        }

        $requirements = array_values(array_filter(
            array_map(fn ($v): string => trim((string) $v), $validated['requirements'] ?? []),
            fn (string $v): bool => $v !== '',
        ));

        $admission = MadrasahAdmission::current();
        $admission->update([
            'academic_year' => trim($validated['academic_year']),
            'is_open' => (bool) ($validated['is_open'] ?? false),
            'headline' => $this->nullableTrim($validated['headline'] ?? null),
            'summary' => $this->nullableTrim($validated['summary'] ?? null),
            'registration_mode' => $validated['registration_mode'],
            'committee_whatsapp' => $this->nullableTrim($validated['committee_whatsapp'] ?? null),
            'brochure_media_id' => $validated['brochure_media_id'] ?? null,
            'flow_steps' => $steps,
            'requirements' => $requirements,
            'schedule_notes' => $this->nullableTrim($validated['schedule_notes'] ?? null),
        ]);

        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Admission settings saved.')]);

        return to_route('madrasah.admissions.edit');
    }

    public function updateApplicantStatus(Request $request, MadrasahApplicant $applicant): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(MadrasahApplicant::STATUSES)],
        ]);

        $applicant->update(['status' => $validated['status']]);
        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Applicant status updated.')]);

        return to_route('madrasah.admissions.edit');
    }

    public function destroyApplicant(Request $request, MadrasahApplicant $applicant): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $applicant->delete();
        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Applicant record deleted.')]);

        return to_route('madrasah.admissions.edit');
    }

    private function nullableTrim(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed === '' ? null : $trimmed;
    }

    private function recordChange(Request $request): void
    {
        $settings = SiteSetting::query()->firstOrCreate(
            ['id' => 1],
            ['public_values' => [], 'encrypted_credentials' => null, 'revision' => 0],
        );
        app(RecordActivity::class)->record($request->user(), $settings, 'madrasah.updated', []);
    }
}
