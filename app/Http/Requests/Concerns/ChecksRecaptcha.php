<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Services\Security\Recaptcha;
use Closure;
use Illuminate\Validation\Validator;

/** Form Requests of public forms that show <x-site.recaptcha />. */
trait ChecksRecaptcha
{
    /**
     * Runs after the other rules, and asks Google only when those passed.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(Recaptcha $recaptcha): array
    {
        return [function (Validator $validator) use ($recaptcha): void {
            if ($recaptcha->enabled() && $validator->errors()->isEmpty() && ! $recaptcha->passes($this->input(Recaptcha::FIELD))) {
                $validator->errors()->add(Recaptcha::FIELD, 'Please tick “I’m not a robot” and send the form again.');
            }
        }];
    }
}
