<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Stored override of one homepage section (see config/cms.php).
 *
 * @property int $id
 * @property string $key
 * @property bool $is_visible
 * @property array<string, mixed>|null $content
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Admin|null $editor
 */
class SiteSection extends Model
{
    /** @var list<string> */
    protected $fillable = ['key', 'is_visible', 'content', 'updated_by'];

    protected $attributes = [
        'is_visible' => true,
    ];

    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
            'content' => 'array',
        ];
    }

    /** @return BelongsTo<Admin, $this> */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'updated_by');
    }
}
