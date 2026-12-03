<?php

namespace Tests\Feature;

use App\Models\Convocatoria;
use App\Models\Proyecto;
use App\Models\User;
use App\Models\Voto;
use App\Services\Ranking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VotacionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'a@test.com', 'password' => 'secret123', 'rol' => 'admin']);
    }

    private function jurado(string $email = 'j@test.com'): User
    {
        return User::create(['name' => 'Jurado', 'email' => $email, 'password' => 'secret123', 'rol' => 'jurado']);
    }

    private function convocatoria(string $estado = 'votacion'): Convocatoria
    {
        $c = Convocatoria::create(['nombre' => 'Test', 'anio' => 2026, 'estado' => $estado]);
        $c->crearCriterios();

        return $c;
    }

    private function proyecto(Convocatoria $c, string $titulo = 'P', string $cat = 'crecimiento'): Proyecto
    {
        return $c->proyectos()->create(['titulo' => $titulo, 'responsable' => 'X', 'categoria' => $cat, 'modalidad' => 'virtual']);
    }

    private function votar(User $j, Proyecto $p, array $puntajes): void
    {
        foreach ($p->convocatoria->criterios as $i => $c) {
            Voto::create(['proyecto_id' => $p->id, 'user_id' => $j->id, 'criterio_id' => $c->id, 'puntaje' => $puntajes[$i]]);
        }
    }

    public function test_criterios_por_defecto_suman_100(): void
    {
        $c = $this->convocatoria()->load('criterios');
        $this->assertTrue($c->pesosValidos());
        $this->assertSame(['C1', 'C2', 'C3', 'C4', 'C5', 'C6'], $c->criterios->pluck('codigo')->all());
    }

    public function test_puntaje_es_promedio_por_criterio_ponderado(): void
    {
        $c = $this->convocatoria();
        $p = $this->proyecto($c);
        $this->votar($this->jurado('a@j.com'), $p, [5, 5, 5, 5, 5, 5]);
        $this->votar($this->jurado('b@j.com'), $p, [3, 1, 1, 1, 1, 1]);

        $fila = Ranking::calcular($c)->first();
        // Promedios: C1=4, resto=3  →  4·0,3 + 3·0,7 = 3,3
        $this->assertSame(3.3, $fila['puntaje']);
        $this->assertSame(66.0, $fila['porcentaje']);
        $this->assertSame(2, $fila['jurados_completos']);
        $this->assertLessThanOrEqual(5, max($fila['promedios']));
    }

    public function test_maximo_posible_es_5(): void
    {
        $c = $this->convocatoria();
        $p = $this->proyecto($c);
        $this->votar($this->jurado(), $p, [5, 5, 5, 5, 5, 5]);
        $this->assertSame(5.0, Ranking::calcular($c)->first()['puntaje']);
    }

    public function test_ranking_ordena_y_filtra_por_categoria(): void
    {
        $c = $this->convocatoria();
        $j = $this->jurado();
        $this->votar($j, $bajo = $this->proyecto($c, 'Bajo'), [2, 2, 2, 2, 2, 2]);
        $this->votar($j, $alto = $this->proyecto($c, 'Alto'), [4, 4, 4, 4, 4, 4]);
        $this->votar($j, $this->proyecto($c, 'Inicial', 'desarrollo_inicial'), [5, 5, 5, 5, 5, 5]);

        $this->assertSame(['Inicial', 'Alto', 'Bajo'], Ranking::calcular($c)->pluck('proyecto.titulo')->all());
        $this->assertSame(['Alto', 'Bajo'], Ranking::calcular($c, 'crecimiento')->pluck('proyecto.titulo')->all());
    }

    public function test_jurado_vota_y_puede_modificar(): void
    {
        $c = $this->convocatoria();
        $p = $this->proyecto($c);
        $j = $this->jurado();
        $ids = $c->criterios->pluck('id');

        $this->actingAs($j)->post(route('jurado.votar', $p), ['puntajes' => $ids->mapWithKeys(fn ($id) => [$id => 3])->all()])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($j)->post(route('jurado.votar', $p), ['puntajes' => $ids->mapWithKeys(fn ($id) => [$id => 5])->all()]);

        $this->assertSame(6, Voto::count());
        $this->assertSame(5.0, Ranking::calcular($c)->first()['puntaje']);
    }

    public function test_voto_incompleto_o_fuera_de_rango_se_rechaza(): void
    {
        $c = $this->convocatoria();
        $p = $this->proyecto($c);
        $ids = $c->criterios->pluck('id');

        $puntajes = $ids->mapWithKeys(fn ($id) => [$id => 4])->all();
        unset($puntajes[$ids->last()]);
        $this->actingAs($this->jurado())->post(route('jurado.votar', $p), ['puntajes' => $puntajes])
            ->assertSessionHasErrors("puntajes.{$ids->last()}");

        $puntajes[$ids->last()] = 6;
        $this->actingAs($this->jurado('otro@j.com'))->post(route('jurado.votar', $p), ['puntajes' => $puntajes])
            ->assertSessionHasErrors("puntajes.{$ids->last()}");

        $this->assertSame(0, Voto::count());
    }

    public function test_no_se_vota_con_la_votacion_cerrada(): void
    {
        $c = $this->convocatoria('cerrada');
        $p = $this->proyecto($c);
        $this->actingAs($this->jurado())
            ->post(route('jurado.votar', $p), ['puntajes' => $c->criterios->pluck('id')->mapWithKeys(fn ($id) => [$id => 3])->all()])
            ->assertSessionHas('error');
        $this->assertSame(0, Voto::count());
    }

    public function test_roles_separados(): void
    {
        $this->convocatoria();
        $this->actingAs($this->jurado())->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($this->jurado('x@j.com'))->get(route('admin.ranking'))->assertForbidden();
        $this->actingAs($this->admin())->get(route('jurado.index'))->assertForbidden();
        auth()->logout();
        $this->get(route('admin.dashboard'))->assertRedirect('/login');
    }

    public function test_jurado_inactivo_no_puede_ingresar(): void
    {
        $j = $this->jurado();
        $j->update(['activo' => false]);
        $this->post('/login', ['email' => $j->email, 'password' => 'secret123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_no_se_abre_la_votacion_si_los_pesos_no_suman_100(): void
    {
        $c = $this->convocatoria('preparacion');
        $this->proyecto($c);
        $this->jurado();
        $c->criterios()->first()->update(['peso' => 0.5]);

        $this->actingAs($this->admin())->post(route('admin.convocatorias.estado', $c), ['estado' => 'votacion'])
            ->assertSessionHas('error');
        $this->assertSame('preparacion', $c->fresh()->estado);
    }

    public function test_nueva_convocatoria_reemplaza_a_la_anterior(): void
    {
        $vieja = $this->convocatoria('cerrada');
        $this->proyecto($vieja);

        $this->actingAs($this->admin())->post(route('admin.convocatorias.store'), [
            'nombre' => 'Nueva', 'anio' => 2027, 'copiar_criterios' => 1, 'eliminar_anteriores' => 1,
        ])->assertRedirect();

        $this->assertSame(1, Convocatoria::count());
        $this->assertSame(0, Proyecto::count());
        $this->assertSame(6, Convocatoria::actual()->criterios()->count());
    }

    public function test_paginas_admin_cargan(): void
    {
        $c = $this->convocatoria();
        $p = $this->proyecto($c);
        $this->votar($j = $this->jurado(), $p, [3, 4, 5, 3, 4, 5]);
        $admin = $this->admin();

        foreach (['admin.dashboard', 'admin.proyectos.index', 'admin.proyectos.create', 'admin.jurados.index',
            'admin.jurados.create', 'admin.criterios.index', 'admin.ranking', 'admin.convocatorias.index',
            'admin.convocatorias.create', 'cuenta.edit'] as $r) {
            $this->actingAs($admin)->get(route($r))->assertOk();
        }
        $this->actingAs($admin)->get(route('admin.proyectos.show', $p))->assertOk()->assertSee('3,80');
        $this->actingAs($admin)->get(route('admin.ranking.exportar'))->assertOk();
        $this->actingAs($j)->get(route('jurado.index'))->assertOk();
        $this->actingAs($j)->get(route('jurado.proyecto', $p))->assertOk();
    }
}
