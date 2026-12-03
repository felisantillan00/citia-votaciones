<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompartirAccesoTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'a@test.com', 'password' => 'secret123', 'rol' => 'admin']);
    }

    public function test_al_crear_jurado_se_muestra_el_mensaje_para_compartir(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.jurados.store'), [
            'name' => 'Laura Gómez', 'email' => 'laura@inta.gob.ar', 'telefono' => '02302 15-412345',
            'password' => 'Clave-2345-xyz', 'password_confirmation' => 'Clave-2345-xyz', 'activo' => 1,
        ])->assertRedirect(route('admin.jurados.index'));

        $html = $this->actingAs($admin)->get(route('admin.jurados.index'))
            ->assertOk()
            ->assertSee('Compartí el acceso con Laura Gómez')
            ->assertSee('Clave-2345-xyz')
            ->assertSee('laura@inta.gob.ar')
            ->getContent();
        $this->assertStringContainsString('https://wa.me/5492302412345?text=', $html);

        // La contraseña se muestra una sola vez.
        $this->actingAs($admin)->get(route('admin.jurados.index'))->assertDontSee('Clave-2345-xyz');
    }

    public function test_editar_sin_cambiar_clave_no_muestra_el_acceso(): void
    {
        $admin = $this->admin();
        $j = User::create(['name' => 'Juan', 'email' => 'j@test.com', 'password' => 'secret123', 'rol' => 'jurado']);

        $this->actingAs($admin)->put(route('admin.jurados.update', $j), ['name' => 'Juan P', 'email' => 'j@test.com', 'activo' => 1])
            ->assertSessionMissing('acceso');

        $this->actingAs($admin)->put(route('admin.jurados.update', $j), [
            'name' => 'Juan P', 'email' => 'j@test.com', 'password' => 'NuevaClave99', 'password_confirmation' => 'NuevaClave99', 'activo' => 1,
        ])->assertSessionHas('acceso');
    }

    public function test_normaliza_telefonos_argentinos_para_whatsapp(): void
    {
        $casos = [
            '2302 412345' => '5492302412345',
            '02302 15-412345' => '5492302412345',
            '+54 9 2954 123456' => '5492954123456',
            '11 1534 5678' => '5491115345678',   // 10 dígitos: el "15" es parte del número
            '011 15 3456-7890' => '5491134567890',
        ];
        foreach ($casos as $entrada => $esperado) {
            $this->assertSame($esperado, (new User(['telefono' => $entrada]))->whatsapp(), $entrada);
        }
        $this->assertNull((new User)->whatsapp());
    }
}
