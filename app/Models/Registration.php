<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\PrivateUpload;
use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * An admission request sent from the public Online Registration form. Aadhaar
 * number and medical history are encrypted in the database. The uploaded files
 * are on the private disk and are deleted together with the row.
 *
 * @property int $id
 * @property string $full_name
 * @property string $gender
 * @property string $class
 * @property Carbon|null $date_of_birth
 * @property string|null $aadhaar_number
 * @property string|null $category
 * @property string|null $religion
 * @property string|null $previous_school
 * @property string|null $previous_class
 * @property string $leaving_reason
 * @property string|null $total_marks
 * @property string|null $obtained_marks
 * @property string|null $percentage
 * @property string $father_name
 * @property string $mother_name
 * @property string $father_mobile
 * @property string|null $mother_mobile
 * @property string|null $father_occupation
 * @property string|null $mother_occupation
 * @property string|null $father_qualification
 * @property string|null $mother_qualification
 * @property string|null $family_income
 * @property string|null $medical_history
 * @property string|null $alternate_contact
 * @property string|null $address
 * @property string|null $photo_path
 * @property string|null $dmc_path
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon|null $read_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $reference
 */
class Registration extends Model
{
    /** @use HasFactory<RegistrationFactory> */
    use HasFactory;

    public const DIRECTORY = 'registrations';

    public const GENDERS = ['Female', 'Male', 'Other'];

    public const CATEGORIES = ['General', 'OBC', 'SC', 'ST', 'Other'];

    public const RELIGIONS = ['Sikh', 'Hindu', 'Muslim', 'Christian', 'Other'];

    /** @var list<string> */
    protected $fillable = [
        'full_name', 'gender', 'class', 'date_of_birth', 'aadhaar_number', 'category', 'religion',
        'previous_school', 'previous_class', 'leaving_reason', 'total_marks', 'obtained_marks', 'percentage',
        'father_name', 'mother_name', 'father_mobile', 'mother_mobile', 'father_occupation', 'mother_occupation',
        'father_qualification', 'mother_qualification', 'family_income', 'medical_history', 'alternate_contact', 'address',
        'photo_path', 'dmc_path', 'ip_address', 'user_agent',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'aadhaar_number' => 'encrypted',
            'medical_history' => 'encrypted',
            'read_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(fn (self $registration) => PrivateUpload::delete($registration->photo_path, $registration->dmc_path));
    }

    /** Number shown to the parent and quoted to the office, e.g. 00012. */
    public function getReferenceAttribute(): string
    {
        return str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Private path of one uploaded file.
     *
     * @param  'photo'|'dmc'  $file
     */
    public function filePath(string $file): ?string
    {
        return $file === 'photo' ? $this->photo_path : $this->dmc_path;
    }

    /**
     * Safe download name, e.g. registration-00012-gurleen-kaur-dmc.pdf.
     *
     * @param  'photo'|'dmc'  $file
     */
    public function downloadName(string $file): string
    {
        $name = Str::slug($this->full_name);

        return 'registration-'.$this->reference.($name !== '' ? '-'.$name : '').'-'.$file
            .'.'.pathinfo((string) $this->filePath($file), PATHINFO_EXTENSION);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if ($term === null || $term === '') {
            return $query;
        }

        // Escape LIKE wildcards; the value is still bound as a parameter.
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(fn (Builder $q) => $q
            ->where('full_name', 'like', $like)
            ->orWhere('class', 'like', $like)
            ->orWhere('father_name', 'like', $like)
            ->orWhere('mother_name', 'like', $like)
            ->orWhere('father_mobile', 'like', $like));
    }
}
