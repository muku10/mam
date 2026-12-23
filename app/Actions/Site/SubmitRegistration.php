<?php

declare(strict_types=1);

namespace App\Actions\Site;

use App\Jobs\SendRegistrationEmail;
use App\Models\Registration;
use App\Support\PrivateUpload;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

use function Illuminate\Support\defer;

final class SubmitRegistration
{
    /**
     * Stores the registration and its files, then (right after the response)
     * emails the school office. The form has no email field, so the parent
     * gets a reference number on screen instead of an automatic reply.
     *
     * @param  array<string, string|int|float|null>  $data  validated RegistrationRequest fields, without the files
     */
    public function __invoke(array $data, Request $request): Registration
    {
        $paths = ['photo_path' => null, 'dmc_path' => null];

        try {
            foreach (['photo', 'dmc'] as $field) {
                $file = $request->file($field);

                if ($file instanceof UploadedFile) {
                    $paths[$field.'_path'] = PrivateUpload::store($file, Registration::DIRECTORY)
                        ?? throw ValidationException::withMessages([$field => 'This image could not be read. Please choose another file.'])
                            ->redirectTo(route('registration').'#registration-form');
                }
            }

            $registration = Registration::query()->create([
                ...Arr::map($data, fn (string|int|float|null $value): ?string => $value === null ? null : Str::squish((string) $value)),
                ...$paths,
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
            ]);
        } catch (Throwable $e) {
            PrivateUpload::delete(...array_values($paths));

            throw $e;
        }

        $id = $registration->id;
        defer(fn () => dispatch_sync(new SendRegistrationEmail($id)));

        return $registration;
    }
}
