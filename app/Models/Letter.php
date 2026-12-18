<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Letter extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'agenda_number',
        'letter_number',
        'scope',
        'direction',
        'letter_type_code',
        'letter_type_id',
        'subject',
        'sender',
        'sender_department_id',
        'sender_pic',
        'recipient',
        'recipient_institution',
        'recipient_pic',
        'recipient_department_id',
        'letter_date',
        'received_date',
        'confidentiality',
        'classification_id',
        'approval_status',
        'approved_by',
        'approval_notes',
        'file_path',
        'followup_status',
        'followup_notes',
        'followup_due_date',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'letter_date' => 'date:Y-m-d',
            'received_date' => 'date:Y-m-d',
            'followup_due_date' => 'date:Y-m-d',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function recipientDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'recipient_department_id')->withTrashed();
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by')->withTrashed();
    }

    public function dispositions(): HasMany
    {
        return $this->hasMany(Disposition::class);
    }

    public function senderDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'sender_department_id')->withTrashed();
    }

    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class, 'letter_type_id')->withTrashed();
    }

    public function classification(): BelongsTo
    {
        return $this->belongsTo(DocumentClassification::class, 'classification_id')->withTrashed();
    }

    public function targetDepartments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'letter_departments')->withTimestamps();
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(FileAttachment::class, 'attachable')->latest('id');
    }
}
