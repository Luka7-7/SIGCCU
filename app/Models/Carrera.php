<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Carrera extends Model
{
    use SoftDeletes;

    protected $table = 'Carrera';

    public $timestamps = false;

    public $incrementing = true;

    protected $fillable = [
        'id',
        'nombre_carrera',
        'unidad_academica',
        'area',
        'institucion',
    ];

    public function usuarios(): HasMany
    {
        return $this->hasMany(Usuario::class, 'Carrera_id');
    }
}
