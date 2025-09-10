<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class Trip extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'driver_id',
        'vehicle_id',
        'origin',
        'destination',
        'start_time',
        'end_time',
        'estimated_duration',
        'actual_duration',
        'distance',
        'status',
        'notes',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'estimated_duration' => 'integer',
        'actual_duration' => 'integer',
        'distance' => 'decimal:2',
    ];

    const STATUS_SCHEDULED = 'scheduled';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    // Relationships
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    // Performance Scopes
    public function scopeActive($query)
    {
        return $query->whereIn('status', [self::STATUS_SCHEDULED, self::STATUS_IN_PROGRESS]);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeThisMonth($query)
    {
        return $query->whereYear('start_time', Carbon::now()->year)
                    ->whereMonth('start_time', Carbon::now()->month);
    }

    public function scopeToday($query)
    {
        return $query->whereDate('start_time', Carbon::today());
    }

    // Optimized Overlap Detection
    public static function hasOverlappingTrip($driverId, $vehicleId, $startTime, $endTime, $excludeTripId = null): bool
    {
        $query = self::query()
            ->where(function ($q) use ($driverId, $vehicleId) {
                $q->where('driver_id', $driverId)
                  ->orWhere('vehicle_id', $vehicleId);
            })
            ->whereIn('status', [self::STATUS_SCHEDULED, self::STATUS_IN_PROGRESS])
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime);

        if ($excludeTripId) {
            $query->where('id', '!=', $excludeTripId);
        }

        return $query->exists();
    }

    public function getDurationInHoursAttribute(): float
    {
        $duration = $this->actual_duration ?? $this->estimated_duration ?? 0;
        return round($duration / 60, 2);
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->status === self::STATUS_SCHEDULED &&
               $this->start_time < Carbon::now();
    }
}
