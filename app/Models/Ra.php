<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Ra extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'code',
        'state_id',
        'lga_id',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'state_id' => 'integer',
        'lga_id' => 'integer',
    ];

    public function users(): MorphMany
    {
        return $this->morphMany(User::class, 'userable');
    }

    public function iactivities(): MorphMany
    {
        return $this->morphMany(Iactivity::class, 'iactivityable');
    }

    public function iactivityTmps(): MorphMany
    {
        return $this->morphMany(IactivityTmp::class, 'iactivitytmpable');
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function lga(): BelongsTo
    {
        return $this->belongsTo(Lga::class);
    }
}
