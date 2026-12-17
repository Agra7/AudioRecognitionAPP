<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalaMdmSongLyric extends Model
{
    protected $table = 'cala_mdm_song_lyrics';
    protected $primaryKey = 'szsongid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'szsongid',
        'szlyrics',
        'szsyncedlyrics',
        'szlanguage',
        'binstrumental',
        'szsource',
    ];

    protected $casts = [
        'binstrumental' => 'boolean',
    ];
}
