<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplianceOrder extends Model
{
    public const STATUSES = [
        'pending' => 'Pending',
        'in_progress' => 'In Progress',
        'complied' => 'Complied',
        'not_applicable' => 'Not Applicable',
    ];

    protected $fillable = [
        'issuing_authority',
        'reference_number',
        'received_date',
        'subject',
        'summary',
        'compliance_due_date',
        'status',
        'complied_date',
        'evidence_notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'received_date' => 'date',
            'compliance_due_date' => 'date',
            'complied_date' => 'date',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
