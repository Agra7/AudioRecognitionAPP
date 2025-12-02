<?php
// Updated CalaTrxCueSheetItem.php model
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalaTrxCueSheetItem extends Model
{
    protected $table = 'cala_trx_cuesheetitem';
    protected $primaryKey = null;
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'szcuesheetid',
        'szfileid',
        'shitem',
        'sziswc',
        'szisrc',
        'szsongid',
        'szsongtitle',
        'szcomposerid',
        'szcomposername',
        'szartistid',
        'szartistname',
        'dtmstarttime',    // Now numeric (seconds)
        'dtmendtime',      // Now numeric (seconds)
        'dtmduration',     // Now numeric (seconds)
        'decconfidence',
        'rn_songsong_id',
    ];

    protected $casts = [
        'dtmstarttime' => 'float',   // ✅ Changed from 'date' to 'float'
        'dtmendtime' => 'float',     // ✅ Changed from 'date' to 'float'
        'dtmduration' => 'float',    // ✅ Changed from 'date' to 'float'
        'decconfidence' => 'float',
        'rn_songsong_id' => 'float',
    ];

    public function file()
    {
        return $this->belongsTo(CalaTrxFile::class, 'szfileid', 'szfileid');
    }

    public function cueSheet()
    {
        return $this->belongsTo(CalaTrxCueSheet::class, 'szcuesheetid', 'szcuesheetid');
    }
}