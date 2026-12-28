<?php

namespace App\Http\Controllers;

use App\Actions\RecordActivity;
use App\Models\Entry;
use App\Models\SiteSetting;
use App\Models\Taxonomy;
use App\Support\AiWriter\AiWriterService;
use App\Support\AiWriter\SourceExtractorService;
use App\Support\Media\StockPhotoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AiStudioController extends Controller
{
    public function index(
        Request $request,
        AiWriterService $aiWriter,
        StockPhotoService $stockPhotos,
    ): Response {
        Gate::authorize('ai.generate');

        return Inertia::render('ai-studio/index', [
            'textProviders' => $aiWriter->availableTextProviders(),
            'imageProviders' => $aiWriter->availableImageProviders(),
            'stockProviders' => $stockPhotos->availableProviders(),
            'internalCatalogCount' => count($aiWriter->internalLinkCatalog()),
            'categories' => Taxonomy::query()
                ->where('type', Taxonomy::TYPE_CATEGORY)
                ->orderBy('name')
                ->get(['id', 'name']),
            'can' => [
                'createEntry' => $request->user()?->can('entries.create') ?? false,
                'uploadMedia' => $request->user()?->can('media.upload') ?? false,
                'manageSettings' => $request->user()?->can('site_settings.manage') ?? false,
            ],
        ]);
    }

    public function fetchRss(Request $request, SourceExtractorService $extractor): JsonResponse
    {
        Gate::authorize('ai.generate');

        $validated = $request->validate([
            'feed_url' => ['required', 'string', 'url:http,https', 'max:1000'],
        ]);

        return response()->json($extractor->fetchFeedItems($validated['feed_url']));
    }

    public function generateDraft(Request $request, AiWriterService $aiWriter): JsonResponse
    {
        Gate::authorize('ai.generate');

        $validated = $request->validate([
            'provider' => ['required', 'string', Rule::in(['gemini', 'openai', 'anthropic'])],
            'source_type' => ['required', 'string', Rule::in(['topic', 'url', 'rss'])],
            'topic' => ['nullable', 'string', 'max:4000'],
            'source_url' => ['nullable', 'string', 'max:1000'],
            'rss_item_title' => ['nullable', 'string', 'max:500'],
            'rss_item_link' => ['nullable', 'string', 'max:1000'],
            'rss_item_summary' => ['nullable', 'string', 'max:4000'],
            'language' => ['required', 'string', Rule::in(['id', 'en'])],
            'tone' => ['required', 'string', Rule::in(['editorial', 'informative', 'institutional', 'practical'])],
            'include_internal_links' => ['boolean'],
        ]);

        $draft = $aiWriter->generateDraft([
            'provider' => $validated['provider'],
            'source_type' => $validated['source_type'],
            'topic' => $validated['topic'] ?? null,
            'source_url' => $validated['source_url'] ?? null,
            'rss_item_title' => $validated['rss_item_title'] ?? null,
            'rss_item_link' => $validated['rss_item_link'] ?? null,
            'rss_item_summary' => $validated['rss_item_summary'] ?? null,
            'language' => $validated['language'],
            'tone' => $validated['tone'],
            'include_internal_links' => (bool) ($validated['include_internal_links'] ?? true),
        ]);

        $settingsRow = SiteSetting::query()->firstOrCreate(
            ['id' => 1],
            ['public_values' => [], 'encrypted_credentials' => null, 'revision' => 0],
        );

        app(RecordActivity::class)->record(
            $request->user(),
            $settingsRow,
            'ai.draft_generated',
            [],
        );

        return response()->json(['draft' => $draft]);
    }

    public function applyInternalLinks(Request $request, AiWriterService $aiWriter): JsonResponse
    {
        Gate::authorize('ai.generate');

        $validated = $request->validate([
            'content_markdown' => ['required', 'string', 'max:200000'],
            'provider' => ['nullable', 'string', Rule::in(['gemini', 'openai', 'anthropic', 'deterministic'])],
            'exclude_entry_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $provider = ($validated['provider'] ?? null) === 'deterministic'
            ? null
            : ($validated['provider'] ?? null);

        $result = $aiWriter->applyInternalLinks(
            markdown: $validated['content_markdown'],
            provider: $provider,
            excludeEntryId: isset($validated['exclude_entry_id']) ? (int) $validated['exclude_entry_id'] : null,
        );

        $settingsRow = SiteSetting::query()->firstOrCreate(
            ['id' => 1],
            ['public_values' => [], 'encrypted_credentials' => null, 'revision' => 0],
        );

        app(RecordActivity::class)->record(
            $request->user(),
            $settingsRow,
            'ai.internal_links_applied',
            [],
        );

        return response()->json($result);
    }

    public function saveDraft(Request $request): RedirectResponse
    {
        Gate::authorize('ai.generate');
        Gate::authorize('create', Entry::class);

        $validated = $request->validate([
            'entry_type' => ['required', 'string', Rule::in([Entry::TYPE_POST, Entry::TYPE_PAGE])],
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:190'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'tldr' => ['nullable', 'string', 'max:1000'],
            'content_markdown' => ['nullable', 'string', 'max:200000'],
            'comparison_table' => ['nullable', 'array'],
            'comparison_table.caption' => ['nullable', 'string', 'max:200'],
            'comparison_table.headers' => ['nullable', 'array', 'max:10'],
            'comparison_table.headers.*' => ['required', 'string', 'max:120'],
            'comparison_table.rows' => ['nullable', 'array', 'max:50'],
            'comparison_table.rows.*' => ['required', 'array', 'max:10'],
            'comparison_table.rows.*.*' => ['nullable', 'string', 'max:500'],
            'faqs' => ['nullable', 'array', 'max:30'],
            'faqs.*.question' => ['required', 'string', 'max:300'],
            'faqs.*.answer' => ['required', 'string', 'max:3000'],
            'sources' => ['nullable', 'array', 'max:30'],
            'sources.*.title' => ['required', 'string', 'max:255'],
            'sources.*.url' => ['required', 'string', 'url:http,https', 'max:1000'],
            'sources.*.publisher' => ['nullable', 'string', 'max:160'],
            'primary_category_id' => [
                'nullable',
                'integer',
                Rule::exists('taxonomies', 'id')->where('type', Taxonomy::TYPE_CATEGORY),
            ],
            'featured_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:320'],
        ]);

        $type = (string) $validated['entry_type'];
        $baseSlug = Str::slug(trim((string) ($validated['slug'] ?? '')) ?: (string) $validated['title']);
        if ($baseSlug === '' || ($type === Entry::TYPE_PAGE && in_array($baseSlug, Entry::RESERVED_PAGE_SLUGS, true))) {
            $baseSlug = 'draft-'.now()->format('YmdHis');
        }

        $uniqueSlug = $baseSlug;
        $counter = 2;
        while (Entry::query()->where('type', $type)->where('slug', $uniqueSlug)->exists()) {
            $uniqueSlug = Str::limit($baseSlug, 180, '').'-'.$counter;
            $counter++;
        }

        $entry = DB::transaction(function () use ($request, $validated, $type, $uniqueSlug): Entry {
            $created = Entry::create([
                'type' => $type,
                'title' => trim((string) $validated['title']),
                'slug' => $uniqueSlug,
                'excerpt' => isset($validated['excerpt']) && trim((string) $validated['excerpt']) !== ''
                    ? trim((string) $validated['excerpt'])
                    : null,
                'tldr' => isset($validated['tldr']) && trim((string) $validated['tldr']) !== ''
                    ? trim((string) $validated['tldr'])
                    : null,
                'content_markdown' => isset($validated['content_markdown']) && trim((string) $validated['content_markdown']) !== ''
                    ? trim((string) $validated['content_markdown'])
                    : null,
                'comparison_table' => ! empty($validated['comparison_table']['headers']) && ! empty($validated['comparison_table']['rows'])
                    ? $validated['comparison_table']
                    : null,
                'faqs' => ! empty($validated['faqs']) ? array_values($validated['faqs']) : null,
                'sources' => ! empty($validated['sources']) ? array_values($validated['sources']) : null,
                'status' => Entry::STATUS_DRAFT,
                'author_id' => $request->user()?->id,
                'primary_category_id' => $type === Entry::TYPE_POST ? ($validated['primary_category_id'] ?? null) : null,
                'featured_media_id' => $validated['featured_media_id'] ?? null,
                'meta_title' => isset($validated['meta_title']) && trim((string) $validated['meta_title']) !== ''
                    ? trim((string) $validated['meta_title'])
                    : null,
                'meta_description' => isset($validated['meta_description']) && trim((string) $validated['meta_description']) !== ''
                    ? trim((string) $validated['meta_description'])
                    : null,
            ]);

            if ($type === Entry::TYPE_POST && ! empty($validated['primary_category_id'])) {
                $created->taxonomies()->sync([(int) $validated['primary_category_id']]);
            }

            app(RecordActivity::class)->record(
                $request->user(),
                $created,
                'entry.created',
                ['type', 'title', 'slug', 'status'],
            );

            return $created;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('AI draft saved. Review and publish when ready.')]);

        return $type === Entry::TYPE_PAGE
            ? to_route('pages.edit', $entry)
            : to_route('posts.edit', $entry);
    }
}
