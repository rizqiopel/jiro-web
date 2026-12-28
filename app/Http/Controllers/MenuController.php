<?php

namespace App\Http\Controllers;

use App\Actions\RecordActivity;
use App\Models\Entry;
use App\Models\Menu;
use App\Models\MenuItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MenuController extends Controller
{
    public function edit(): Response
    {
        Gate::authorize('menus.manage');

        $header = Menu::query()->firstOrCreate(
            ['location' => Menu::LOCATION_HEADER],
            ['name' => 'Header Navigation'],
        );
        $footer = Menu::query()->firstOrCreate(
            ['location' => Menu::LOCATION_FOOTER],
            ['name' => 'Footer Navigation'],
        );

        $header->load(['rootItems.children', 'rootItems.entry:id,type,title,slug,status']);
        $footer->load(['rootItems.children', 'rootItems.entry:id,type,title,slug,status']);

        $entries = Entry::query()
            ->orderBy('type')
            ->orderBy('title')
            ->get(['id', 'type', 'title', 'slug', 'status']);

        return Inertia::render('menus/edit', [
            'menus' => [
                'header' => $this->serializeMenu($header),
                'footer' => $this->serializeMenu($footer),
            ],
            'entries' => $entries,
        ]);
    }

    public function update(Request $request, string $location): RedirectResponse
    {
        Gate::authorize('menus.manage');
        abort_unless(in_array($location, [Menu::LOCATION_HEADER, Menu::LOCATION_FOOTER], true), 404);

        $validated = $request->validate([
            'items' => ['present', 'array', 'max:30'],
            'items.*.label' => ['required', 'string', 'max:100'],
            'items.*.type' => ['required', 'string', Rule::in([MenuItem::TYPE_ENTRY, MenuItem::TYPE_INTERNAL, MenuItem::TYPE_EXTERNAL])],
            'items.*.url' => ['nullable', 'string', 'max:500'],
            'items.*.entry_id' => ['nullable', 'integer', Rule::exists('entries', 'id')],
            'items.*.open_in_new_tab' => ['boolean'],
            'items.*.is_active' => ['boolean'],
            'items.*.children' => ['nullable', 'array', 'max:15'],
            'items.*.children.*.label' => ['required', 'string', 'max:100'],
            'items.*.children.*.type' => ['required', 'string', Rule::in([MenuItem::TYPE_ENTRY, MenuItem::TYPE_INTERNAL, MenuItem::TYPE_EXTERNAL])],
            'items.*.children.*.url' => ['nullable', 'string', 'max:500'],
            'items.*.children.*.entry_id' => ['nullable', 'integer', Rule::exists('entries', 'id')],
            'items.*.children.*.open_in_new_tab' => ['boolean'],
            'items.*.children.*.is_active' => ['boolean'],
        ]);

        DB::transaction(function () use ($request, $location, $validated): void {
            $menu = Menu::query()->firstOrCreate(
                ['location' => $location],
                ['name' => ucfirst($location).' Navigation'],
            );

            $menu->items()->delete();

            /** @var list<array<string, mixed>> $items */
            $items = array_values($validated['items']);

            foreach ($items as $index => $itemData) {
                $parent = $this->createMenuItem($menu->id, null, $index, $itemData);

                if (isset($itemData['children']) && is_array($itemData['children']) && $location === Menu::LOCATION_HEADER) {
                    foreach (array_values($itemData['children']) as $childIndex => $childData) {
                        if (is_array($childData)) {
                            $this->createMenuItem($menu->id, $parent->id, $childIndex, $childData);
                        }
                    }
                }
            }

            app(RecordActivity::class)->record($request->user(), $menu, 'menu.updated', ['items']);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Menu navigation updated.')]);

        return to_route('menus.edit');
    }

    /** @param array<string, mixed> $data */
    private function createMenuItem(int $menuId, ?int $parentId, int $sortOrder, array $data): MenuItem
    {
        $type = (string) $data['type'];
        $rawUrl = trim((string) ($data['url'] ?? ''));

        if ($type === MenuItem::TYPE_INTERNAL && $rawUrl !== '' && ! str_starts_with($rawUrl, '/')) {
            $rawUrl = '/'.$rawUrl;
        }

        return MenuItem::create([
            'menu_id' => $menuId,
            'parent_id' => $parentId,
            'label' => trim((string) $data['label']),
            'type' => $type,
            'url' => $type === MenuItem::TYPE_ENTRY ? null : ($rawUrl !== '' ? $rawUrl : '/'),
            'entry_id' => $type === MenuItem::TYPE_ENTRY ? ($data['entry_id'] ?? null) : null,
            'open_in_new_tab' => (bool) ($data['open_in_new_tab'] ?? false),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => $sortOrder,
        ]);
    }

    /** @return array<string, mixed> */
    private function serializeMenu(Menu $menu): array
    {
        return [
            'id' => $menu->id,
            'location' => $menu->location,
            'name' => $menu->name,
            'items' => $menu->rootItems->map(fn (MenuItem $item): array => [
                'id' => $item->id,
                'label' => $item->label,
                'type' => $item->type,
                'url' => $item->url ?? '',
                'entry_id' => $item->entry_id,
                'open_in_new_tab' => $item->open_in_new_tab,
                'is_active' => $item->is_active,
                'children' => $item->children->map(fn (MenuItem $child): array => [
                    'id' => $child->id,
                    'label' => $child->label,
                    'type' => $child->type,
                    'url' => $child->url ?? '',
                    'entry_id' => $child->entry_id,
                    'open_in_new_tab' => $child->open_in_new_tab,
                    'is_active' => $child->is_active,
                ])->values()->all(),
            ])->values()->all(),
        ];
    }
}
