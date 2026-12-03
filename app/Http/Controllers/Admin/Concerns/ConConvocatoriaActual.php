<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\Convocatoria;
use Illuminate\Http\Exceptions\HttpResponseException;

trait ConConvocatoriaActual
{
    /** Devuelve la convocatoria vigente o redirige a crearla. */
    protected function actual(): Convocatoria
    {
        $conv = Convocatoria::actual();
        if (! $conv) {
            throw new HttpResponseException(
                redirect()->route('admin.convocatorias.create')->with('error', 'Primero creá una convocatoria.')
            );
        }

        return $conv;
    }

    protected function asegurarDeActual(int $convocatoriaId): Convocatoria
    {
        $conv = $this->actual();
        abort_unless($conv->id === $convocatoriaId, 404);

        return $conv;
    }
}
