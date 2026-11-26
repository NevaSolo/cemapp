<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Observation extends Model
{
    use HasFactory;
    protected $fillable = [
        'client_id', 'date_observation', 'pourcentage_penalisation', 'penalisation', 'situation','nb_retard',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
