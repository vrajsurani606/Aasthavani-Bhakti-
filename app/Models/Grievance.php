<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grievance extends Model
{
    public const STATUSES = [
        'submitted' => 'Submitted',
        'acknowledged' => 'Acknowledged',
        'under_review' => 'Under Review',
        'awaiting_user_info' => 'Awaiting User Information',
        'resolved' => 'Resolved',
        'rejected' => 'Rejected',
        'review_requested' => 'Review Requested',
        'review_completed' => 'Review Completed',
        'closed' => 'Closed',
    ];

    public const DISPOSED_STATUSES = [
        'resolved',
        'rejected',
        'review_completed',
        'closed',
    ];

    public const CATEGORIES = [
        'payment_issue' => 'Failed, Duplicate, or Incorrect Payment',
        'refund_cancellation' => 'Refund & Cancellation',
        'autopay_mandate' => 'AutoPay Debit / Mandate Cancellation',
        'service_delivery' => 'Digital Service Delivery / Playback Problem',
        'login_account' => 'Login or Account Access Issue',
        'misleading_info' => 'Misleading Information',
        'privacy_data' => 'Personal Data Use, Correction, or Deletion',
        'copyright_content' => 'Copyright / Content Objection',
        'other' => 'Other Grievance',
    ];

    public const ETHICS_CLASSIFICATIONS = [
        'agreed_action_taken' => '(i) Agreed to by the publisher and action taken',
        'not_agreed' => '(ii) Not agreed to by the publisher',
        'other_action' => '(iii) Any other action taken',
    ];

    protected $fillable = [
        'reference_number',
        'user_id',
        'complainant_name',
        'complainant_email',
        'complainant_phone',
        'preferred_contact',
        'category',
        'subject',
        'description',
        'transaction_reference',
        'transaction_date',
        'transaction_amount',
        'related_url',
        'attachment_path',
        'consent_accepted',
        'status',
        'assigned_officer_name',
        'assigned_admin_id',
        'ethics_classification',
        'resolution_summary',
        'rejection_reason',
        'acknowledged_at',
        'disposed_at',
        'reopened_at',
        'review_requested_at',
        'review_officer_name',
        'review_decision',
        'review_completed_at',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'transaction_amount' => 'decimal:2',
            'consent_accepted' => 'boolean',
            'acknowledged_at' => 'datetime',
            'disposed_at' => 'datetime',
            'reopened_at' => 'datetime',
            'review_requested_at' => 'datetime',
            'review_completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_admin_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(GrievanceHistory::class)->orderBy('id');
    }

    public function publicHistories(): HasMany
    {
        return $this->hasMany(GrievanceHistory::class)
            ->where('is_internal', false)
            ->orderBy('id');
    }

    public function isDisposed(): bool
    {
        return in_array($this->status, self::DISPOSED_STATUSES, true);
    }
}
