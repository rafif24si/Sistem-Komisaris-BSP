<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kpi extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'category',
        'target_value',
        'realization_value',
        'unit',
        'kpi_unit_id',
        'kpi_period_id',
        'polarity',
        'status',
        'notes',
        'evidence_path',
        'order_index',
        'created_by',
        'updated_by',
    ];

    protected $appends = [
        'achievement_percentage',
    ];

    protected function casts(): array
    {
        return [
            'target_value' => 'float',
            'realization_value' => 'float',
            'order_index' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by')->withTrashed();
    }

    public function kpiPeriod(): BelongsTo
    {
        return $this->belongsTo(KpiPeriod::class, 'kpi_period_id')->withTrashed();
    }

    public function kpiUnit(): BelongsTo
    {
        return $this->belongsTo(KpiUnit::class, 'kpi_unit_id')->withTrashed();
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(FileAttachment::class, 'attachable')->latest('id');
    }

    /**
     * Format angka desimal rapi tanpa .00 berlebih bila bulat (misal 50, 60, 66.67, 100).
     */
    public static function formatCleanNumber(float|int|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '0';
        }

        $num = round((float) $value, 2);
        $formatted = number_format($num, 2, '.', '');

        return rtrim(rtrim($formatted, '0'), '.') ?: '0';
    }

    /**
     * Single source of truth for KPI achievement percentage calculation.
     */
    public static function calculatePercentage(float $target, float $realization): float
    {
        if ($target <= 0 || $realization <= 0) {
            return 0.0;
        }

        return round(($realization / $target) * 100, 2);
    }

    /**
     * Automatically compute KPI achievement percentage (realization / target * 100).
     */
    public function getAchievementPercentageAttribute(): float
    {
        return self::calculatePercentage((float) $this->target_value, (float) $this->realization_value);
    }

    /**
     * Compute automatic polarity: < 50% => 'negative', >= 50% => 'positive'.
     */
    public static function resolveAutomaticPolarity(float $target, float $realization): string
    {
        return self::calculatePercentage($target, $realization) >= 50.0 ? 'positive' : 'negative';
    }

    /**
     * Compute automatic achievement status strictly following percentage rules:
     * 0% => Belum Tercapai, >0% & <50% => Perlu Perhatian, >=50% & <100% => Dalam Proses, >=100% => Tercapai.
     */
    public static function resolveAutomaticStatus(float $target, float $realization, ?string $periodYear = null): string
    {
        if ($target <= 0 || $realization <= 0) {
            return 'Belum Tercapai';
        }

        $pct = self::calculatePercentage($target, $realization);
        if ($pct <= 0.0) {
            return 'Belum Tercapai';
        }
        if ($pct < 50.0) {
            return 'Perlu Perhatian';
        }
        if ($pct < 100.0) {
            return 'Dalam Proses';
        }

        return 'Tercapai';
    }
}
