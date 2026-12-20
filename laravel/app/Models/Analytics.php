<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Analytics extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        // Retired visitor analytics: prevent any legacy callers from inserting records.
        static::creating(static fn (): bool => false);
        static::created(function (self $record): void {
            // Analytics ingestion must continue even if the realtime service is offline.
            try {
                \App\Events\AnalyticsChanged::dispatch((int) $record->organization_id);
            } catch (\Throwable $exception) {
                \Illuminate\Support\Facades\Log::warning('Analytics broadcast failed', [
                    'organization_id' => $record->organization_id,
                    'error' => $exception->getMessage(),
                ]);
            }
        });
    }

    protected $fillable = [
        'organization_id',
        'visitor_id',
        'session_id',
        'event_type',
        'page_url',
        'page_title',
        'referrer',
        'user_agent',
        'ip_address',
        'country',
        'region',
        'city',
        'event_data',
        'time_on_page'
    ];

    protected $casts = [
        'event_data' => 'array'
    ];

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }
}
