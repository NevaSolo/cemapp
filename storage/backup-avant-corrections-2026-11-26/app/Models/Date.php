<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Client;


class Date extends Model
{
    use HasFactory;
    protected $fillable = [
        'client_id',
        'month_date',
        'duree',
        'situation',
    ];
    // Définir la relation avec le modèle Client
    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
