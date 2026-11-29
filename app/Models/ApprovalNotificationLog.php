<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalNotificationLog extends Model
{
    protected $fillable = [
        'organization_id',
        'brand_id',
        'recipient_user_id',
        'recipient_address',
        'channel',
        'notification_type',
        'approval_submission_id',
        'content_batch_id',
        'local_date',
        'dedupe_key',
        'status',
        'error_message',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'local_date' => 'date',
            'sent_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }
}
