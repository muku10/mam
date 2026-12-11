<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Cms\SaveSiteSection;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Cms\UpdateSiteSectionRequest;
use App\Models\Admin;
use App\Models\SiteSection;
use App\Services\Cms\SiteContent;
use App\Services\Cms\SiteImageStore;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class SiteContentController extends Controller
{
    /** Overview: one row per public page (plus site-wide), linking to its sections. */
    public function index(SiteContent $content): View
    {
        Gate::authorize('viewAny', SiteSection::class);

        $rows = $this->sectionRows($content);

        $pages = [];
        foreach ($content->groups() as $group => $meta) {
            $sections = $rows->where('group', $group);
            if ($sections->isEmpty()) {
                continue;
            }
            $pages[] = $meta + [
                'key' => $group,
                'count' => $sections->count(),
                'edited' => $sections->where('customised', true)->count(),
                'hidden' => $sections->where('toggleable', true)->where('visible', false)->count(),
                'updated_at' => $sections->pluck('updated_at')->filter()->max(),
            ];
        }

        return view('admin.content.index', ['pages' => $pages]);
    }

    /** The sections of one page (or the site-wide group). */
    public function page(string $page, SiteContent $content): View
    {
        Gate::authorize('viewAny', SiteSection::class);

        $groups = $content->groups();
        abort_unless(isset($groups[$page]), 404);

        return view('admin.content.page', [
            'group' => $page,
            'meta' => $groups[$page],
            'sections' => $this->sectionRows($content)->where('group', $page)->values(),
        ]);
    }

    /**
     * @return Collection<string, array{key: string, label: string, description: string|null, group: string, toggleable: bool, visible: bool, customised: bool, updated_at: Carbon|null, editor: string|null}>
     */
    private function sectionRows(SiteContent $content): Collection
    {
        $stored = SiteSection::query()->with('editor:id,name')->get()->keyBy('key');
        $visible = $content->resolve()['visible'];

        return collect($content->sections())->map(fn (array $definition, string $key): array => [
            'key' => $key,
            'label' => (string) $definition['label'],
            'description' => isset($definition['description']) ? (string) $definition['description'] : null,
            'group' => $content->groupOf($key),
            'toggleable' => (bool) ($definition['toggleable'] ?? false),
            'visible' => $visible[$key] ?? true,
            'customised' => is_array($stored->get($key)?->content),
            'updated_at' => $stored->get($key)?->updated_at,
            'editor' => $stored->get($key)?->editor?->name,
        ]);
    }

    public function edit(string $section, SiteContent $content, SiteImageStore $images): View
    {
        Gate::authorize('viewAny', SiteSection::class);

        $definition = $content->definition($section);
        abort_if($definition === null, 404);

        return view('admin.content.edit', [
            'key' => $section,
            'definition' => $definition,
            'values' => $content->section($section),
            'visible' => $content->resolve()['visible'][$section] ?? true,
            'stored' => SiteSection::query()->with('editor:id,name')->where('key', $section)->first(),
            'canUpdate' => Gate::allows('update', SiteSection::class),
            'group' => $content->groupOf($section),
            'library' => Gate::allows('update', SiteSection::class) ? $images->library($content->uploadsInUse()) : null,
            'groupMeta' => $content->groups()[$content->groupOf($section)],
        ]);
    }

    public function update(UpdateSiteSectionRequest $request, string $section, SaveSiteSection $action): RedirectResponse
    {
        /** @var Admin $actor */
        $actor = $request->user('admin');
        $definition = $request->definition();

        /** @var array<string, mixed> $input */
        $input = $request->validated('content', []);
        /** @var array<string, mixed>|null $files */
        $files = $request->file('files');

        $action->save($actor, $section, $input, $files, ($definition['toggleable'] ?? false) ? $request->boolean('is_visible') : null);

        return redirect()->route('admin.content.edit', $section)->with('status', $definition['label'].' saved. The website is updated.');
    }

    public function visibility(Request $request, string $section, SiteContent $content, SaveSiteSection $action): RedirectResponse
    {
        Gate::authorize('update', SiteSection::class);

        $definition = $content->definition($section);
        abort_if($definition === null || ! ($definition['toggleable'] ?? false), 404);

        $visible = $request->validate(['visible' => ['required', 'boolean']])['visible'];

        /** @var Admin $actor */
        $actor = $request->user('admin');
        $action->setVisibility($actor, $section, (bool) $visible);

        return redirect()->route('admin.content.page', $content->groupOf($section))->with('status', $definition['label'].((bool) $visible ? ' is now shown.' : ' is now hidden.'));
    }

    public function destroy(Request $request, string $section, SiteContent $content, SaveSiteSection $action): RedirectResponse
    {
        Gate::authorize('update', SiteSection::class);

        $definition = $content->definition($section);
        abort_if($definition === null, 404);

        /** @var Admin $actor */
        $actor = $request->user('admin');
        $action->reset($actor, $section);

        return redirect()->route('admin.content.edit', $section)->with('status', $definition['label'].' reset to the original content.');
    }
}
