<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Arremesso ou emoji efêmero na mesa. */
class Reaction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['room_id', 'participant_id', 'target_id', 'type'];
}
