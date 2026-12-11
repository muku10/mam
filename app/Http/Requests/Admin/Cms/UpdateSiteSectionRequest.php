<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Cms;

use App\Models\SiteSection;
use App\Services\Cms\SiteContent;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Rules are generated from config/cms.php for the section in the URL, so
 * only fields in the schema are accepted and every one is validated.
 */
class UpdateSiteSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('update', SiteSection::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $definition = $this->definition();

        return $this->schema()['rules'] + (($definition['toggleable'] ?? false) ? ['is_visible' => ['required', 'boolean']] : []);
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return $this->schema()['attributes'];
    }

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $definition = app(SiteContent::class)->definition((string) $this->route('section'));
        abort_if($definition === null, 404);

        return $definition;
    }

    /** @return array{rules: array<string, list<mixed>>, attributes: array<string, string>} */
    private function schema(): array
    {
        return app(SiteContent::class)->rules($this->definition());
    }
}
