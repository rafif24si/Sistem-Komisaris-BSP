<?php

namespace App\Models;

use App\Services\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MasterDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'document_number',
        'title',
        'department_id',
        'document_type_id',
        'version',
        'effective_date',
        'expired_date',
        'control_status',
        'document_status_id',
        'confidentiality',
        'classification_id',
        'file_path',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'effective_date' => 'date:Y-m-d',
            'expired_date' => 'date:Y-m-d',
        ];
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class, 'document_type_id')->withTrashed();
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function classification(): BelongsTo
    {
        return $this->belongsTo(DocumentClassification::class, 'classification_id')->withTrashed();
    }

    public function documentStatus(): BelongsTo
    {
        return $this->belongsTo(DocumentStatus::class, 'document_status_id')->withTrashed();
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(FileAttachment::class, 'attachable')->latest('id');
    }

    /**
     * Automatically transition controlled/uncontrolled master documents past 3-year retention to KADALUARSA.
     */
    public static function syncRetentionStatuses(): void
    {
        $today = Carbon::today()->toDateString();
        $retentionCutoff = Carbon::today()->subYears(3)->toDateString();

        $expiredDocs = self::where('control_status', '!=', 'KADALUARSA')
            ->where(function ($query) use ($today, $retentionCutoff) {
                $query->where(function ($q) use ($today) {
                    $q->whereNotNull('expired_date')
                        ->whereDate('expired_date', '<=', $today);
                })->orWhere(function ($q) use ($retentionCutoff) {
                    $q->whereNull('expired_date')
                        ->whereNotNull('effective_date')
                        ->whereDate('effective_date', '<=', $retentionCutoff);
                });
            })
            ->get();

        $expiredStatusId = DocumentStatus::where('code', 'KADALUARSA')->value('id');

        foreach ($expiredDocs as $doc) {
            $resolvedExpiredDate = $doc->expired_date
                ? $doc->expired_date->format('Y-m-d')
                : Carbon::parse($doc->effective_date)->addYears(3)->toDateString();

            $doc->update([
                'control_status' => 'KADALUARSA',
                'document_status_id' => $expiredStatusId ?? $doc->document_status_id,
                'expired_date' => $resolvedExpiredDate,
            ]);

            ActivityLogger::log(
                'AUTO_EXPIRE_SOP',
                "Masa retensi 3 tahun berakhir (TMT: {$doc->effective_date?->format('Y-m-d')}), status dokumen {$doc->document_number} dialihkan otomatis menjadi KADALUARSA."
            );
        }
    }
}
