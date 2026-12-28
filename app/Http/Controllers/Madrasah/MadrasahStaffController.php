<?php

namespace App\Http\Controllers\Madrasah;

use App\Actions\RecordActivity;
use App\Http\Controllers\Controller;
use App\Models\Madrasah\MadrasahStaff;
use App\Models\Madrasah\MadrasahUnit;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MadrasahStaffController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('madrasah.manage');

        $staff = MadrasahStaff::query()
            ->with(['unit:id,name,level', 'photoMedia'])
            ->orderBy('group_type')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $units = MadrasahUnit::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'level']);

        return Inertia::render('madrasah/staff', [
            'staff' => $staff,
            'units' => $units,
            'groups' => MadrasahStaff::GROUPS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $validated = $this->validateStaff($request);

        MadrasahStaff::create([
            'name' => trim($validated['name']),
            'position' => trim($validated['position']),
            'group_type' => $validated['group_type'],
            'unit_id' => $validated['unit_id'] ?? null,
            'subject_or_role' => $this->nullableTrim($validated['subject_or_role'] ?? null),
            'bio' => $this->nullableTrim($validated['bio'] ?? null),
            'photo_media_id' => $validated['photo_media_id'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Staff member added.')]);

        return to_route('madrasah.staff.index');
    }

    public function update(Request $request, MadrasahStaff $staff): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $validated = $this->validateStaff($request);

        $staff->update([
            'name' => trim($validated['name']),
            'position' => trim($validated['position']),
            'group_type' => $validated['group_type'],
            'unit_id' => $validated['unit_id'] ?? null,
            'subject_or_role' => $this->nullableTrim($validated['subject_or_role'] ?? null),
            'bio' => $this->nullableTrim($validated['bio'] ?? null),
            'photo_media_id' => $validated['photo_media_id'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Staff member updated.')]);

        return to_route('madrasah.staff.index');
    }

    public function destroy(Request $request, MadrasahStaff $staff): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $staff->delete();
        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Staff member deleted.')]);

        return to_route('madrasah.staff.index');
    }

    /** @return array<string, mixed> */
    private function validateStaff(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'position' => ['required', 'string', 'max:160'],
            'group_type' => ['required', 'string', Rule::in(MadrasahStaff::GROUPS)],
            'unit_id' => ['nullable', 'integer', Rule::exists('madrasah_units', 'id')],
            'subject_or_role' => ['nullable', 'string', 'max:160'],
            'bio' => ['nullable', 'string', 'max:1500'],
            'photo_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
        ]);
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
