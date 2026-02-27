<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalaMdmSong extends Model
{
    protected $table = 'cala_mdm_songs';
    protected $primaryKey = 'szsongid';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    
    protected $fillable = [
        'szsongid',
        'szsongtitle',
        'szcomposerid',
        'szperformerid',
        'bactive',
        'szcreatedby',
        'dtmcreated',
        'dtmupdated'
    ];
    
    protected $casts = [
        'bactive' => 'boolean',
        'dtmcreated' => 'date',
        'dtmupdated' => 'date',
    ];

    // Scope for active songs only
    public function scopeActive($query)
    {
        return $query->where('bactive', true);
    }
}
