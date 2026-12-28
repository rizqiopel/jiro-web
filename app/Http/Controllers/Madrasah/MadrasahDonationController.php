<?php

namespace App\Http\Controllers\Madrasah;

use App\Actions\RecordActivity;
use App\Http\Controllers\Controller;
use App\Models\Madrasah\MadrasahDonationProgram;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MadrasahDonationController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('madrasah.manage');

        $programs = MadrasahDonationProgram::query()
            ->with('qrisMedia')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        return Inertia::render('madrasah/donations', [
            'programs' => $programs,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $validated = $this->validateProgram($request);
        $slug = $this->uniqueSlug($validated['slug'] ?? null, $validated['title']);

        MadrasahDonationProgram::create([
            'title' => trim($validated['title']),
            'slug' => $slug,
            'summary' => $this->nullableTrim($validated['summary'] ?? null),
            'description_markdown' => $this->nullableTrim($validated['description_markdown'] ?? null),
            'bank_accounts' => $this->cleanAccounts($validated['bank_accounts'] ?? []),
            'qris_media_id' => $validated['qris_media_id'] ?? null,
            'whatsapp_confirmation' => $this->nullableTrim($validated['whatsapp_confirmation'] ?? null),
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Donation program created.')]);

        return to_route('madrasah.donations.index');
    }

    public function update(Request $request, MadrasahDonationProgram $program): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $validated = $this->validateProgram($request, $program);
        $slug = $this->uniqueSlug($validated['slug'] ?? null, $validated['title'], $program->id);

        $program->update([
            'title' => trim($validated['title']),
            'slug' => $slug,
            'summary' => $this->nullableTrim($validated['summary'] ?? null),
            'description_markdown' => $this->nullableTrim($validated['description_markdown'] ?? null),
            'bank_accounts' => $this->cleanAccounts($validated['bank_accounts'] ?? []),
            'qris_media_id' => $validated['qris_media_id'] ?? null,
            'whatsapp_confirmation' => $this->nullableTrim($validated['whatsapp_confirmation'] ?? null),
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Donation program updated.')]);

        return to_route('madrasah.donations.index');
    }

    public function destroy(Request $request, MadrasahDonationProgram $program): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $program->delete();
        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Donation program deleted.')]);

        return to_route('madrasah.donations.index');
    }

    /** @return array<string, mixed> */
    private function validateProgram(Request $request, ?MadrasahDonationProgram $program = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => [
                'nullable',
                'string',
                'max:190',
                Rule::unique('madrasah_donation_programs', 'slug')->ignore($program?->id),
            ],
            'summary' => ['nullable', 'string', 'max:1000'],
            'description_markdown' => ['nullable', 'string', 'max:50000'],
            'bank_accounts' => ['nullable', 'array', 'max:10'],
            'bank_accounts.*.bank' => ['required', 'string', 'max:80'],
            'bank_accounts.*.account_number' => ['required', 'string', 'max:60'],
            'bank_accounts.*.account_name' => ['required', 'string', 'max:160'],
            'qris_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
            'whatsapp_confirmation' => ['nullable', 'string', 'max:40'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return list<array{bank: string, account_number: string, account_name: string}>
     */
    private function cleanAccounts(array $rows): array
    {
        $accounts = [];
        foreach ($rows as $row) {
            $bank = trim((string) ($row['bank'] ?? ''));
            $number = trim((string) ($row['account_number'] ?? ''));
            $holder = trim((string) ($row['account_name'] ?? ''));
            if ($bank !== '' && $number !== '' && $holder !== '') {
                $accounts[] = [
                    'bank' => $bank,
                    'account_number' => $number,
                    'account_name' => $holder,
                ];
            }
        }

        return $accounts;
    }

    private function uniqueSlug(?string $rawSlug, string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug(trim((string) $rawSlug) ?: $title);
        if ($base === '') {
            $base = 'donasi-'.now()->format('YmdHis');
        }

        $candidate = $base;
        $counter = 2;
        while (MadrasahDonationProgram::query()
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->where('slug', $candidate)
            ->exists()) {
            $candidate = Str::limit($base, 180, '').'-'.$counter;
            $counter++;
        }

        return $candidate;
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
