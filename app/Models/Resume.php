<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ResumeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A job application sent from the public Resume form. The uploaded file is on
 * the private disk and is deleted together with the row.
 *
 * @property int $id
 * @property string $full_name
 * @property Carbon $date_of_birth
 * @property string|null $gender
 * @property string $father_name
 * @property string $contact_number
 * @property string $alternate_number
 * @property string $email
 * @property string $applied_for
 * @property string $experience
 * @property string $qualification
 * @property string $teaching_subject
 * @property string $previous_school
 * @property string $locality
 * @property string $remarks
 * @property string $file_path
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon|null $read_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $first_name
 * @property-read string $download_name
 */
class Resume extends Model
{
    /** @use HasFactory<ResumeFactory> */
    use HasFactory;

    /** Private disk: never served directly, only through the admin download. */
    public const DISK = 'local';

    public const DIRECTORY = 'resumes';

    public const GENDERS = ['Female', 'Male', 'Other', 'Prefer not to say'];

    /** @var list<string> */
    protected $fillable = [
        'full_name', 'date_of_birth', 'gender', 'father_name', 'contact_number', 'alternate_number', 'email',
        'applied_for', 'experience', 'qualification', 'teaching_subject', 'previous_school', 'locality', 'remarks',
        'file_path', 'ip_address', 'user_agent',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['date_of_birth' => 'date', 'read_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::deleted(fn (self $resume) => Storage::disk(self::DISK)->delete($resume->file_path));
    }

    public function getFirstNameAttribute(): string
    {
        return Str::before($this->full_name, ' ');
    }

    /** Safe file name for downloads and attachments, e.g. resume-00012-gurleen-kaur.pdf. */
    public function getDownloadNameAttribute(): string
    {
        $name = Str::slug($this->full_name);

        return 'resume-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT).($name !== '' ? '-'.$name : '')
            .'.'.pathinfo($this->file_path, PATHINFO_EXTENSION);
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
            ->orWhere('email', 'like', $like)
            ->orWhere('contact_number', 'like', $like)
            ->orWhere('applied_for', 'like', $like)
            ->orWhere('teaching_subject', 'like', $like));
    }
}
