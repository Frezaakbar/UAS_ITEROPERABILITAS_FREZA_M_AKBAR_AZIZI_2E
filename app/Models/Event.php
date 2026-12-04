<?php

namespace App\Models;

use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $kode_event
 * @property string $nama_event
 * @property string $penyelenggara
 * @property string $lokasi
 * @property int $harga_tiket
 * @property int|null $user_id
 */
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    protected $primaryKey = 'kode_event';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'kode_event',
        'nama_event',
        'penyelenggara',
        'lokasi',
        'harga_tiket',
        'user_id',
    ];

    /**
     * Get the user that owns the event.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
