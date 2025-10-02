<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Organization extends Model
{
    protected $fillable = [
        'name',
        'phones',
        'activities',
        'building_id',
    ];
    protected $casts = [
        'phones' => 'array',
        'activities' => 'array',
    ];
    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }
    public function getActivitiesListAttribute()
    {
        if (!$this->activities) {
            return collect();
        }
        
        return Activity::whereIn('id', $this->activities)->get();
    }
    public function getActivityPathsAttribute(): array
    {
        $activities = $this->activities_list;
        $paths = [];
        
        foreach ($activities as $activity) {
            $paths[] = $activity->full_path;
        }
        
        return $paths;
    }
    public function getMainPhoneAttribute(): ?string
    {
        return $this->phones ? $this->phones[0] : null;
    }
    public function getAddressAttribute(): string
    {
        return $this->building ? $this->building->address : '';
    }
    public function getCoordinatesAttribute(): string
    {
        return $this->building ? $this->building->latitude . ',' . $this->building->longitude : '';
    }
    public static function findByActivity(string $activityName)
    {
        $activityIds = Activity::where('name', 'like', "%{$activityName}%")->pluck('id');
        
        return static::where(function ($query) use ($activityIds) {
            foreach ($activityIds as $activityId) {
                $query->orWhereJsonContains('activities', $activityId);
            }
        })->get();
    }
    public static function withFullInfo()
    {
        return static::with('building')->get();
    }
}
