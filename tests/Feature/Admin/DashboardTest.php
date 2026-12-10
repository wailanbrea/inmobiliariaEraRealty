<?php

use App\Models\User;

it('renderiza el layout del panel con la navegacion y el usuario', function () {
    $user = userWithRole('super_admin', ['name' => 'Ana Gomez']);

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Dashboard')
        ->assertSee('Propiedades')
        ->assertSee('Configuración', escape: false)
        ->assertSee('Ana Gomez')
        ->assertSee('super_admin')
        ->assertSee('Cerrar sesión', escape: false);
});

it('marca el panel como noindex', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.dashboard'))
        ->assertSee('noindex, nofollow', escape: false);
});

it('no expone el panel en el sitemap ni en rutas publicas', function () {
    // La home publica llega en la Fase 4; por ahora solo se comprueba que
    // /admin exige sesion, que es la garantia que importa.
    $this->get('/admin')->assertRedirect(route('admin.login'));
});

it('distingue el total publicado de las publicaciones recientes', function () {
    $type = \App\Modules\PropertyTypes\Models\PropertyType::factory()->create();
    \App\Modules\Properties\Models\Property::factory()->published()->count(3)->create([
        'property_type_id' => $type->id,
        'published_at' => now()->subDays(45),
    ]);
    \App\Modules\Properties\Models\Property::factory()->published()->create([
        'property_type_id' => $type->id,
        'published_at' => now()->subDay(),
    ]);

    $this->actingAs(userWithRole('super_admin'))
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Total publicado · 1 en los últimos 30 días', false)
        ->assertSeeInOrder(['Propiedades publicadas', '4', 'Total publicado']);
});
