<?php

namespace App\Models;

use Database\Factories\ComplaintNoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Internal note on a complaint. kind = note | status_change (meta: from, to).
 */
#[Fillable(['complaint_id', 'user_id', 'body', 'kind', 'meta'])]
class ComplaintNote extends Model
{
    /** @use HasFactory<ComplaintNoteFactory> */
    use HasFactory;

    public const KIND_NOTE = 'note';

    public const KIND_STATUS_CHANGE = 'status_change';

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    /** @return BelongsTo<Complaint, $this> */
    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
