<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;


class ProyectoZonaBloque extends Model
{
    protected $table = 'proyecto_zonas_bloques';
    protected $primaryKey = 'idproyecto_zonas_bloques';
    public $timestamps = false;

    protected $guarded = [];

    public function zona(): BelongsTo
    {
        return $this->belongsTo(
            ProyectoZona::class,
            'idproyecto_zonas',
            'idproyecto_zonas'
        );
    }

    public function pisos(): HasMany
    {
        return $this->hasMany(
            ProyectoZonaBloquePiso::class,
            'idproyecto_zonas_bloques',
            'idproyecto_zonas_bloques'
        );
    }
}
