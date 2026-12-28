<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Models\SiteSection;
use App\Rules\SafeLink;
use App\Rules\SiteImagePath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Homepage content = defaults from config/site.php, overridden section by
 * section by what admins saved (site_sections table). The merged result is
 * cached and the cache is cleared whenever a section is saved or reset.
 *
 * The schema in config/cms.php drives validation rules and normalisation,
 * so stored content always has the exact shape the Blade components expect.
 */
final class SiteContent
{
    public const CACHE_KEY = 'cms.site-content.v1';

    /** @return array{site: array<string, mixed>, visible: array<string, bool>} */
    public function resolve(): array
    {
        /** @var array{site: array<string, mixed>, visible: array<string, bool>} */
        return Cache::rememberForever($this->cacheKey(), function (): array {
            /** @var array<string, mixed> $site */
            $site = config('site');
            $visible = [];
            $stored = SiteSection::query()->get()->keyBy('key');

            foreach ($this->sections() as $key => $definition) {
                $row = $stored->get($key);

                if ($row instanceof SiteSection && is_array($row->content)) {
                    $default = is_array($site[$key] ?? null) ? $site[$key] : [];
                    $site[$key] = array_replace($default, $row->content);
                }

                $visible[$key] = ! ($definition['toggleable'] ?? false) || ! $row instanceof SiteSection || $row->is_visible;
            }

            return ['site' => $this->nameLinks($site), 'visible' => $visible];
        });
    }

    /**
     * Links to a page whose name is edited in the admin always show that name,
     * so "Fee Structure 2025-26" is changed in one place each year.
     *
     * @param  array<string, mixed>  $site
     * @return array<string, mixed>
     */
    private function nameLinks(array $site): array
    {
        $names = [];

        foreach ((array) config('cms.pages') as $page) {
            if (isset($page['named_by'])) {
                $names[route($page['route'], absolute: false)] = $site[$page['named_by']]['title'];
            }
        }

        $rename = function (array $node) use (&$rename, $names): array {
            if (isset($node['label'], $node['url']) && is_string($node['url']) && isset($names[$node['url']])) {
                $node['label'] = $names[$node['url']];
            }

            return array_map(fn (mixed $value): mixed => is_array($value) ? $rename($value) : $value, $node);
        };

        foreach (['topbar', 'navigation', 'footer'] as $key) {
            $site[$key] = $rename((array) ($site[$key] ?? []));
        }

        return $site;
    }

    /** @return array<string, mixed> merged content of one section */
    public function section(string $key): array
    {
        $value = $this->resolve()['site'][$key] ?? [];

        return is_array($value) ? $value : [];
    }

    /** @return array<string, mixed> config/site.php defaults of one section */
    public function defaults(string $key): array
    {
        $value = config('site.'.$key, []);

        return is_array($value) ? $value : [];
    }

    public function forget(): void
    {
        Cache::forget($this->cacheKey());
    }

    /**
     * The key includes a fingerprint of the defaults and the schema, so a deploy
     * that changes config/site.php or config/cms.php never serves stale content.
     */
    private function cacheKey(): string
    {
        return self::CACHE_KEY.'.'.md5(serialize([config('site'), config('cms.sections'), config('cms.pages')]));
    }

    /** @return array<string, array<string, mixed>> */
    public function sections(): array
    {
        /** @var array<string, array<string, mixed>> */
        return config('cms.sections', []);
    }

    /** @return array<string, mixed>|null */
    public function definition(string $key): ?array
    {
        return $this->sections()[$key] ?? null;
    }

    /** Key of the site-wide group (sections whose group isn't a page). */
    public const GLOBAL_GROUP = 'global';

    /**
     * Admin groups in menu order: every public page from config('cms.pages'),
     * then the site-wide group. route is null for the site-wide group.
     *
     * @return array<string, array{menu: string, label: string, route: string|null}>
     */
    public function groups(): array
    {
        $groups = [];
        /** @var array<string, array{menu: string, label: string, route: string, named_by?: string}> $pages */
        $pages = config('cms.pages', []);
        foreach ($pages as $key => $page) {
            $name = isset($page['named_by']) ? (string) ($this->section($page['named_by'])['title'] ?? '') : '';
            $groups[$key] = [
                'menu' => $name !== '' ? $name : $page['menu'],
                'label' => $name !== '' ? $name.' page' : $page['label'],
                'route' => $page['route'],
            ];
        }
        $groups[self::GLOBAL_GROUP] = ['menu' => 'Header & footer', 'label' => 'Header, footer & site-wide', 'route' => null];

        return $groups;
    }

    /** The admin group a section belongs to. */
    public function groupOf(string $section): string
    {
        $group = (string) ($this->definition($section)['group'] ?? self::GLOBAL_GROUP);

        return array_key_exists($group, (array) config('cms.pages', [])) ? $group : self::GLOBAL_GROUP;
    }

    /**
     * Section keys in one group, in config order.
     *
     * @return list<string>
     */
    public function sectionsIn(string $group): array
    {
        return array_values(array_filter(array_keys($this->sections()), fn (string $key): bool => $this->groupOf($key) === $group));
    }

    /**
     * Laravel validation rules for one section's form.
     *
     * @param  array<string, mixed>  $definition
     * @return array{rules: array<string, list<mixed>>, attributes: array<string, string>}
     */
    public function rules(array $definition): array
    {
        $rules = ['content' => ['array']];
        $attributes = [];

        /** @var array<string, array<string, mixed>> $fields */
        $fields = $definition['fields'];
        $this->fieldRules($fields, '', $rules, $attributes);

        return ['rules' => $rules, 'attributes' => $attributes];
    }

    /**
     * Build clean, schema-shaped content from validated input + uploads.
     *
     * @param  array<string, array<string, mixed>>  $fields
     * @param  array<string, mixed>  $current  current merged content (fallback for images)
     * @param  callable(UploadedFile, string): string  $storeImage
     * @return array<string, mixed>
     */
    public function normalize(array $fields, mixed $input, mixed $files, array $current, callable $storeImage, string $path = ''): array
    {
        $input = is_array($input) ? $input : [];
        $files = is_array($files) ? $files : [];
        $out = [];

        foreach ($fields as $name => $field) {
            $value = $input[$name] ?? null;
            $fieldPath = ltrim($path.'.'.$name, '.');

            $out[$name] = match ($field['type']) {
                'group' => $this->normalize($field['fields'], $value, $files[$name] ?? null, is_array($current[$name] ?? null) ? $current[$name] : [], $storeImage, $fieldPath),
                'repeater' => $this->normalizeRows($field, $value, $files[$name] ?? null, $storeImage, $fieldPath),
                'lines' => $this->splitLines((string) $value),
                'paragraphs' => $this->splitParagraphs((string) $value),
                'image' => $this->normalizeImage($value, $files[$name] ?? null, $current[$name] ?? null, $storeImage, $fieldPath),
                default => is_scalar($value) ? trim((string) $value) : '',
            };
        }

        return $out;
    }

    /**
     * Where each image is used on the site: image path => section keys, from
     * the merged content (defaults + saved edits, shown or hidden sections).
     *
     * @return array<string, list<string>>
     */
    public function imageUsage(): array
    {
        $site = $this->resolve()['site'];
        $usage = [];

        foreach (array_keys($this->sections()) as $key) {
            $section = $site[$key] ?? null;

            if (! is_array($section)) {
                continue;
            }

            array_walk_recursive($section, function (mixed $value) use ($key, &$usage): void {
                if (is_string($value) && (str_starts_with($value, 'images/site/') || str_starts_with($value, 'storage/'))) {
                    $usage[$value][$key] = $key;
                }
            });
        }

        return array_map(fn (array $keys): array => array_values($keys), $usage);
    }

    /**
     * Uploaded images some saved section uses right now (shown or hidden).
     *
     * @return list<string>
     */
    public function uploadsInUse(): array
    {
        return $this->uploadedImagePaths(SiteSection::query()->pluck('content')->all());
    }

    /**
     * Every uploaded-image path referenced by the given content.
     *
     * @return list<string>
     */
    public function uploadedImagePaths(mixed $content): array
    {
        $prefix = 'storage/'.config('cms.uploads.directory').'/';
        $found = [];

        array_walk_recursive($content, function (mixed $value) use ($prefix, &$found): void {
            if (is_string($value) && str_starts_with($value, $prefix)) {
                $found[] = $value;
            }
        });

        return array_values(array_unique($found));
    }

    /**
     * @param  array<string, array<string, mixed>>  $fields
     * @param  array<string, list<mixed>>  $rules
     * @param  array<string, string>  $attributes
     */
    private function fieldRules(array $fields, string $prefix, array &$rules, array &$attributes, string $labelPrefix = ''): void
    {
        foreach ($fields as $name => $field) {
            $key = $prefix === '' ? $name : $prefix.'.'.$name;
            $contentKey = 'content.'.$key;
            $label = trim($labelPrefix.' '.Str::lower((string) ($field['label'] ?? $name)));
            $label = $labelPrefix === '' ? (string) ($field['label'] ?? $name) : $label;
            $required = ($field['required'] ?? true) ? 'required' : 'nullable';

            switch ($field['type']) {
                case 'group':
                    $rules[$contentKey] = ['array'];
                    $this->fieldRules($field['fields'], $key, $rules, $attributes, (string) ($field['label'] ?? $name));
                    break;

                case 'repeater':
                    $min = (int) ($field['min'] ?? 0);
                    $rules[$contentKey] = array_values(array_filter([$min > 0 ? 'required' : 'nullable', 'array', $min > 0 ? 'min:'.$min : null, 'max:'.(int) ($field['max'] ?? 50)]));
                    $rules[$contentKey.'.*'] = ['array'];
                    $this->fieldRules($field['fields'], $key.'.*', $rules, $attributes, (string) ($field['item_label'] ?? 'Item'));
                    break;

                case 'image':
                    $max = (int) config('cms.uploads.max_kilobytes', 8192);
                    $rules[$contentKey] = $required === 'required'
                        ? ['required_without:files.'.$key, 'nullable', 'string', new SiteImagePath]
                        : ['nullable', 'string', new SiteImagePath];
                    $rules['files.'.$key] = ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$max, 'dimensions:max_width=8000,max_height=8000'];
                    $attributes['files.'.$key] = $label;
                    break;

                case 'lines':
                    $rules[$contentKey] = [$required, 'string', 'max:'.(int) ($field['max'] ?? 500), function (string $attribute, mixed $value, \Closure $fail) use ($field): void {
                        if (count($this->splitLines((string) $value)) > (int) ($field['max_lines'] ?? 4)) {
                            $fail('The :attribute may have at most '.(int) ($field['max_lines'] ?? 4).' lines.');
                        }
                    }];
                    break;

                case 'paragraphs':
                    $rules[$contentKey] = [$required, 'string', 'max:'.(int) ($field['max'] ?? 6000)];
                    break;

                case 'url':
                    $rules[$contentKey] = [$required, 'string', 'max:2048', new SafeLink];
                    break;

                case 'email':
                    $rules[$contentKey] = [$required, 'string', 'email:rfc', 'max:255'];
                    break;

                case 'slot':
                    $rules[$contentKey] = ['required', 'string', 'in:'.implode(',', $field['options']), 'distinct'];
                    break;

                case 'select':
                    $rules[$contentKey] = [$required, 'string', 'in:'.implode(',', array_keys($field['options']))];
                    break;

                case 'textarea':
                    $rules[$contentKey] = [$required, 'string', 'max:'.(int) ($field['max'] ?? 2000)];
                    break;

                default:
                    $rules[$contentKey] = [$required, 'string', 'max:'.(int) ($field['max'] ?? 255)];
            }

            $attributes[$contentKey] = $label;
        }
    }

    /**
     * @param  array<string, mixed>  $field
     * @param  callable(UploadedFile, string): string  $storeImage
     * @return list<array<string, mixed>>
     */
    private function normalizeRows(array $field, mixed $rows, mixed $files, callable $storeImage, string $path): array
    {
        $rows = is_array($rows) ? $rows : [];
        $files = is_array($files) ? $files : [];
        $out = [];

        // Row keys come from the form; uploads use the same key. Order = form order.
        foreach ($rows as $rowKey => $row) {
            // A table row left completely blank is not kept.
            if (($field['uses_columns'] ?? false) && trim(implode('', array_filter((array) $row, 'is_scalar'))) === '') {
                continue;
            }

            $out[] = $this->normalize($field['fields'], $row, $files[$rowKey] ?? null, [], $storeImage, $path.'.'.$rowKey);
        }

        return $out;
    }

    /** @param callable(UploadedFile, string): string $storeImage */
    private function normalizeImage(mixed $value, mixed $file, mixed $current, callable $storeImage, string $path): string
    {
        if ($file instanceof UploadedFile) {
            return $storeImage($file, 'files.'.$path);
        }

        if (is_string($value) && $value !== '') {
            return $value;
        }

        return is_string($current) ? $current : '';
    }

    /** @return list<string> */
    public function splitLines(string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', $value) ?: []), fn (string $line): bool => $line !== ''));
    }

    /** @return list<string> */
    public function splitParagraphs(string $value): array
    {
        $paragraphs = preg_split('/\R\s*\R/u', trim($value)) ?: [];

        return array_values(array_filter(array_map(
            fn (string $p): string => trim((string) preg_replace('/\s*\R\s*/u', ' ', $p)),
            $paragraphs,
        ), fn (string $p): bool => $p !== ''));
    }
}
