<?php

namespace Database\Seeders;

use App\Models\Convocatoria;
use App\Models\Proyecto;
use App\Models\User;
use App\Models\Voto;
use Illuminate\Database\Seeder;

/**
 * Datos de prueba: php artisan db:seed --class=DemoSeeder
 * Crea una convocatoria con proyectos ficticios, 4 jurados (clave: jurado1234) y votos al azar.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        if (Convocatoria::exists()) {
            $this->command?->info('Ya hay una convocatoria cargada: no se agregan datos de demo.');

            return;
        }

        $responsables = ['Lucía Fernández', 'Martín Gómez', 'Carolina Ruiz', 'Diego Pereyra', 'Sofía Herrera'];
        $jurados = ['Ana Morales', 'Pablo Castro', 'Valeria Díaz', 'Jorge Sosa'];

        $conv = Convocatoria::create(['nombre' => 'El Polo Incuba '.now()->year.' (demo)', 'anio' => now()->year, 'estado' => 'votacion']);
        $conv->crearCriterios();

        $proyectos = [
            ['AgroSense', 'desarrollo_inicial', 'virtual', ['Agrotecnología', 'Diseño y desarrollo de hardware'], 'Sensores de humedad de suelo de bajo costo con alertas por WhatsApp para productores del norte pampeano.'],
            ['TurnoFácil', 'crecimiento', 'presencial', ['Diseño y desarrollo de software'], 'Plataforma de turnos online para consultorios y veterinarias del interior.'],
            ['BioPampa', 'desarrollo_inicial', 'presencial', ['Biotecnología', 'Sostenibilidad ambiental'], 'Bioinsumos a partir de residuos de la industria láctea regional.'],
            ['SolarCampo', 'crecimiento', 'virtual', ['Energías renovables'], 'Kits solares para bombeo de agua en campos sin red eléctrica.'],
            ['Inclusiva Lab', 'desarrollo_inicial', 'virtual', ['Industrias creativas', 'Servicios basados en el conocimiento'], 'Contenidos educativos accesibles para personas con discapacidad visual.'],
        ];
        foreach ($proyectos as $n => [$t, $cat, $mod, $act, $desc]) {
            $conv->proyectos()->create([
                'titulo' => $t, 'responsable' => $responsables[$n], 'categoria' => $cat,
                'modalidad' => $mod, 'actividades' => $act, 'descripcion' => $desc,
            ]);
        }

        $instituciones = ['INTA', 'INTI', 'UNLPam', 'UNILPA'];
        foreach ($instituciones as $i => $inst) {
            $jurado = User::firstOrCreate(['email' => 'jurado'.($i + 1).'@demo.test'], [
                'name' => $jurados[$i], 'password' => 'jurado1234',
                'rol' => User::ROL_JURADO, 'institucion' => $inst, 'activo' => true,
            ]);
            // El último jurado deja la votación a medias.
            foreach ($conv->proyectos()->get()->take($i === 3 ? 2 : 5) as $p) {
                foreach ($conv->criterios as $c) {
                    Voto::create(['proyecto_id' => $p->id, 'user_id' => $jurado->id, 'criterio_id' => $c->id, 'puntaje' => rand(2, 5)]);
                }
            }
        }
    }
}
