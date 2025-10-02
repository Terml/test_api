<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Activity extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'parent_id',
        'level',
        'sort_order',
        'is_active',
    ];
    protected $casts = [
        'is_active' => 'boolean',
    ];
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Activity::class, 'parent_id');
    }
    public function children(): HasMany
    {
        return $this->hasMany(Activity::class, 'parent_id')->orderBy('sort_order');
    }
    public function getFullPathAttribute(): string
    {
        $path = collect([$this->name]);
        $parent = $this->parent;

        while ($parent) {
            $path->prepend($parent->name);
            $parent = $parent->parent;
        }

        return $path->implode(' -> ');
    }
    public static function getRootCategories()
    {
        return static::where('level', 1)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }
    public static function getByLevel(int $level)
    {
        return static::where('level', $level)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }
    public function isRoot(): bool
    {
        return $this->level === 1;
    }
    public function isLeaf(): bool
    {
        return $this->children()->count() === 0;
    }
    public function getAllChildren()
    {
        return $this->children()->with('allChildren');
    }
}
