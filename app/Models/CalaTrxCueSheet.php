<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalaTrxCueSheet extends Model
{
    protected $table = 'cala_trx_cuesheet';
    protected $primaryKey = 'szcuesheetid';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'szcuesheetid',
        'szfileid',
        'dectotalsongs',
        'dtmtotalduration',  // Now numeric (seconds)
        'bactive',
        'szcreatedby',
        'szupdateby',
        'dtmcreated',
        'dtmupdated'
    ];

    protected $casts = [
        'bactive' => 'boolean',
        'dectotalsongs' => 'decimal:0',
        'dtmtotalduration' => 'float',  // ✅ Changed from 'date' to 'float'
        'dtmcreated' => 'date',
        'dtmupdated' => 'date'
    ];

    public function file(){
        return $this->belongsTo(CalaTrxFile::class,'szfileid','szfileid');
    }
}