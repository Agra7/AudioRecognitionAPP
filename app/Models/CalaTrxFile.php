<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalaTrxFile extends Model
{
    protected $table = 'cala_trx_file';
    protected $primaryKey = 'szfileid';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    
    protected $fillable = [
        'szfileid',
        'szfilename',
        'szurl',
        'szformat',
        'dtmduration',
        'decsizemb',
        'szdescription',
        'dectotalsongs',
        'dtmtotalduration',  // Now numeric (seconds)
        'szstatus',
        'bactive',
        'szcreatedby',
        'szupdateby',
        'dtmcreated',
        'dtmupdated'
    ];
    
    protected $casts = [
        'bactive' => 'boolean',
        'decsizemb' => 'float',
        'dectotalsongs' => 'decimal:0',
        'dtmduration' => 'date',
        'dtmtotalduration' => 'float',  // ✅ Changed from 'date' to 'float'
        'dtmcreated' => 'date',
        'dtmupdated' => 'date',
    ];

    public function cueSheet(){
        return $this->hasMany(CalaTrxCueSheet::class, 'szfileid','szfileid');
    }
}