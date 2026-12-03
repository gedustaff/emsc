<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class State extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'geozone_id',
        'pop2022',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'geozone_id' => 'integer',
        'pop2022' => 'integer',
    ];

    public function lgas(): HasMany
    {
        return $this->hasMany(Lga::class);
    }

    public function users(): MorphMany
    {
        return $this->morphMany(User::class, 'userable');
    }

    public function iactivities(): MorphMany
    {
        return $this->morphMany(Iactivity::class, 'iactivityable');
    }

    public function iactivitytmps(): MorphMany
    {
        return $this->morphMany(IactivityTmp::class, 'iactivitytmpable');
    }

    public function elections(): MorphMany
    {
        return $this->morphMany(Election::class, 'electionable');
    }

    public function geozone(): BelongsTo
    {
        return $this->belongsTo(Geozone::class);
    }
}
