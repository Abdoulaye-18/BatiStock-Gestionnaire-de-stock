<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vehicule extends Model
{
    public const TYPES = ['Camion', 'Camionnette', 'Pick-up', 'Tricycle', 'Autre'];

    protected $fillable = ['immatriculation', 'type', 'capacite_kg', 'disponible'];

    protected $casts = ['disponible' => 'boolean'];
}