<?php

namespace Tests\Feature;

use App\Models\Convocatoria;
use App\Models\Proyecto;
use App\Models\User;
use App\Models\Voto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResultadosTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $jurado;
    private Convocatoria $conv;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create(['name' => 'Admin', 'email' => 'a@test.com', 'password' => 'secret123', 'rol' => 'admin']);
        $this->jurado = User::create(['name' => 'Jurado', 'email' => 'j@test.com', 'password' => 'secret123', 'rol' => 'jurado']);
        $this->conv = Convocatoria::create(['nombre' => 'Polo 2026', 'anio' => 2026, 'estado' => 'votacion']);
        $this->conv->crearCriterios();

        // 5 proyectos con puntajes 1..5 → el podio es P5, P4, P3 y la tabla P2, P1.
        foreach (range(1, 5) as $n) {
            $p = $this->conv->proyectos()->create(['titulo' => "P$n", 'responsable' => 'X', 'categoria' => 'crecimiento', 'modalidad' => 'virtual']);
            foreach ($this->conv->criterios as $c) {
                Voto::create(['proyecto_id' => $p->id, 'user_id' => $this->jurado->id, 'criterio_id' => $c->id, 'puntaje' => $n]);
            }
        }
    }

    public function test_mientras_se_vota_se_muestra_la_pantalla_de_espera(): void
    {
        $this->actingAs($this->admin)->get(route('admin.resultados'))
            ->assertOk()->assertSee('Los jurados todavía están votando')->assertSee('100 %')->assertDontSee('Resto del ranking');

        $this->actingAs($this->jurado)->get(route('jurado.resultados'))
            ->assertOk()->assertSee('Los jurados todavía están votando');
    }

    public function test_admin_puede_ver_vista_previa_parcial(): void
    {
        $this->actingAs($this->admin)->get(route('admin.resultados', ['previa' => 1]))
            ->assertOk()->assertSee('Vista previa')->assertSeeInOrder(['P4', 'P5', 'P3', 'Resto del ranking', 'P2', 'P1']);
    }

    public function test_podio_y_tabla_con_la_votacion_cerrada(): void
    {
        $this->conv->update(['estado' => 'cerrada']);

        $this->actingAs($this->admin)->get(route('admin.resultados'))
            ->assertOk()->assertSee('Resultados finales')
            // Orden visual del podio: 2.º, 1.º, 3.º; después la tabla desde el 4.º.
            ->assertSeeInOrder(['data-puesto="2"', 'P4', 'data-puesto="1"', 'P5', 'data-puesto="3"', 'P3', 'Resto del ranking', '4°', 'P2', '5°', 'P1']);
    }

    public function test_no_se_publica_con_la_votacion_abierta(): void
    {
        $this->actingAs($this->admin)->post(route('admin.resultados.publicar'))->assertSessionHas('error');
        $this->assertFalse($this->conv->fresh()->resultados_publicados);
    }

    public function test_publicar_habilita_jurados_y_link_publico(): void
    {
        $this->conv->update(['estado' => 'cerrada']);

        // Antes de publicar: el jurado ve la espera.
        $this->actingAs($this->jurado)->get(route('jurado.resultados'))->assertSee('todavía no se publicaron');

        $this->actingAs($this->admin)->post(route('admin.resultados.publicar'))->assertSessionHas('ok');
        $conv = $this->conv->fresh();
        $this->assertTrue($conv->resultados_publicados);
        $this->assertSame(32, strlen($conv->token_publico));

        $this->actingAs($this->jurado)->get(route('jurado.resultados'))->assertOk()->assertSee('Resultados finales');
        $this->actingAs($this->jurado)->get(route('jurado.index'))->assertSee('¡Ya están los resultados!');

        auth()->logout();
        $this->get(route('resultados.publico', $conv->token_publico))->assertOk()->assertSee('P5')->assertDontSee('Compartir los resultados');
        $this->get(route('resultados.publico', 'token-que-no-existe'))->assertNotFound();

        // Despublicar corta el acceso público.
        $this->actingAs($this->admin)->post(route('admin.resultados.publicar'));
        auth()->logout();
        $this->get(route('resultados.publico', $conv->token_publico))->assertOk()->assertSee('todavía no se publicaron')->assertDontSee('P5');
    }

    public function test_si_se_reabre_la_votacion_el_publico_vuelve_a_la_espera(): void
    {
        $this->conv->update(['estado' => 'cerrada']);
        $this->actingAs($this->admin)->post(route('admin.resultados.publicar'));
        $this->conv->update(['estado' => 'votacion']);

        auth()->logout();
        $this->get(route('resultados.publico', $this->conv->fresh()->token_publico))
            ->assertOk()->assertSee('Los jurados todavía están votando')->assertDontSee('P5');
    }

    public function test_filtra_por_categoria(): void
    {
        $this->conv->update(['estado' => 'cerrada']);
        $this->conv->proyectos()->create(['titulo' => 'Inicial X', 'responsable' => 'Y', 'categoria' => 'desarrollo_inicial', 'modalidad' => 'virtual']);

        $this->actingAs($this->admin)->get(route('admin.resultados', ['categoria' => 'desarrollo_inicial']))
            ->assertOk()->assertSee('Inicial X')->assertDontSee('>P5<', false);
    }
}
