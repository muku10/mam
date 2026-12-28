<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Cms;

use App\Models\SiteSection;
use App\Services\Cms\SiteContent;
use App\Support\PackedForm;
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

    /** Unpacks a form sent as one field, also for old() when validation fails. */
    protected function prepareForValidation(): void
    {
        if (! $this->has('content_packed')) {
            return;
        }

        $content = PackedForm::unpack($this->input('content_packed'));
        abort_if($content === null, 422, 'The form could not be read. Reload the page and try again.');

        foreach ([$this, request()] as $request) {
            $request->merge(['content' => $content]);
            $request->request->remove('content_packed');
        }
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
