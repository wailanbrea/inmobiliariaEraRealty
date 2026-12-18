<?php

use App\Enums\LeadSource;
use App\Modules\Leads\Models\Lead;
use App\Modules\Leads\Mail\PublicationDecision;
use App\Modules\Locations\Models\Province;
use App\Modules\Properties\Models\Property;
use App\Modules\PropertyTypes\Models\PropertyType;
use Database\Seeders\PropertyTypeSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    $this->seed([SettingsSeeder::class, PropertyTypeSeeder::class]);
    Province::create(['name' => 'Distrito Nacional', 'slug' => 'distrito-nacional', 'is_active' => true]);
});

function publishFormToken(): string
{
    return Crypt::encryptString((string) now()->subSeconds(4)->timestamp);
}

it('muestra publica tu propiedad en ambos idiomas', function () {
    $this->get('/publica-tu-propiedad')->assertOk()->assertSee('Publica tu propiedad', false);
    $this->get('/en/list-your-property')->assertOk()->assertSee('List your property', false);
});

it('guarda la solicitud sin crear una propiedad', function () {
    Mail::fake();
    $type = PropertyType::firstOrFail();
    $province = Province::firstOrFail();

    $this->post('/publica-tu-propiedad', [
        'name' => "Luis G\u{00F3}mez", 'phone' => '8295550101', 'email' => 'luis@example.com',
        'property_type_id' => $type->id, 'operation_type' => 'sale',
        'province_id' => $province->id, 'location' => 'Piantini',
        'bedrooms' => 3, 'bathrooms' => 2.5, 'area' => 180,
        'expected_price' => 350000, 'currency' => 'USD', 'consent' => '1',
        'form_token' => publishFormToken(),
    ])->assertRedirect('/publica-tu-propiedad');

    $lead = Lead::firstOrFail();
    expect($lead->source)->toBe(LeadSource::PublishProperty)
        ->and($lead->details['location'])->toBe('Piantini')
        ->and(Property::count())->toBe(0);
});

it('optimiza diez fotos privadas y rechaza excesos y archivos falsos', function () {
    Mail::fake();
    Storage::fake('local');
    $data = [
        'name' => 'Eva', 'phone' => '8295550101', 'form_token' => publishFormToken(),
        'property_type_id' => PropertyType::firstOrFail()->id, 'operation_type' => 'sale',
        'province_id' => Province::firstOrFail()->id, 'location' => 'Centro',
        'currency' => 'USD', 'consent' => '1',
    ];
    $file = UploadedFile::fake()->image('foto.jpg', 120, 100);
    $url = '/publica-tu-propiedad';
    $this->post($url, $data + ['photos' => array_fill(0, 11, $file)])->assertSessionHasErrors('photos');
    $this->post($url, $data + ['photos' => [UploadedFile::fake()->createWithContent('fake.jpg', 'texto')]])->assertSessionHasErrors('photos');
    expect(Lead::count())->toBe(0);
    $photos = array_fill(0, 10, $file);
    $photos[0] = UploadedFile::fake()->image('vertical.png', 600, 2400);
    $this->post($url, $data + ['photos' => $photos])->assertSessionHasNoErrors()->assertRedirect($url);
    $lead = Lead::firstOrFail();
    expect($lead->details['photos'])->toHaveCount(10);
    $info = getimagesizefromstring(Storage::disk('local')->get($lead->details['photos'][0]));
    expect($info['mime'])->toBe('image/webp')->and($info[1])->toBe(1920);
    $photo = route('admin.leads.photo', [$lead, 0]);
    $this->get($photo)->assertRedirect();
    $this->actingAs(userWithRole('editor'))->get($photo)->assertForbidden();
    $this->actingAs(userWithRole('super_admin'))->get(route('admin.leads.show', $lead))->assertOk()->assertSee($photo);
    $this->get($photo)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get(route('admin.leads.photo', [$lead, 10]))->assertNotFound();
});

function submissionWithPhotos(): Lead
{
    Mail::fake();
    Storage::fake('local');
    Storage::fake('public');
    test()->post('/publica-tu-propiedad', [
        'name' => 'Eva', 'phone' => '8295550101', 'email' => 'eva@example.com',
        'form_token' => publishFormToken(), 'property_type_id' => PropertyType::firstOrFail()->id,
        'operation_type' => 'sale', 'province_id' => Province::firstOrFail()->id,
        'location' => 'Centro', 'currency' => 'USD', 'consent' => '1',
        'photos' => [UploadedFile::fake()->image('a.jpg', 640, 480), UploadedFile::fake()->image('b.jpg', 640, 480)],
    ])->assertSessionHasNoErrors();

    return Lead::firstOrFail();
}

it('rechaza con confirmación, elimina solo las fotos de esa solicitud y avisa una vez', function () {
    $lead = submissionWithPhotos();
    $paths = $lead->details['photos'];
    Storage::disk('local')->put('lead-photos/otra.webp', 'otra');
    $url = route('admin.submissions.reject', $lead);
    $this->actingAs(userWithRole('editor'))->post($url, ['confirm_rejection' => 1])->assertForbidden();
    $this->actingAs(userWithRole('admin'))->get(route('admin.submissions.index'))->assertOk()->assertSee('Eva');
    $this->post($url)->assertSessionHasErrors('confirm_rejection');
    Storage::disk('local')->assertExists($paths);
    $this->post($url, ['confirm_rejection' => 1, 'reason' => 'Datos incompletos'])->assertRedirect();
    Storage::disk('local')->assertMissing($paths)->assertExists('lead-photos/otra.webp');
    expect($lead->refresh()->details['decision'])->toBe('rejected')
        ->and($lead->details)->not->toHaveKeys(['photos', 'cleanup'])
        ->and(Property::count())->toBe(0);
    $this->get(route('admin.leads.photo', [$lead, 0]))->assertNotFound();
    $this->get(route('admin.submissions.index', ['state' => 'rejected']))->assertSee('Eva');
    $this->post($url, ['confirm_rejection' => 1])->assertStatus(409);
    $this->post(route('admin.submissions.finish', $lead))->assertRedirect();
    Mail::assertSent(PublicationDecision::class, 1);
    expect((new PublicationDecision($lead))->render())->toContain('Datos incompletos');
});

it('publica la ficha revisada con portada y evita una segunda decisión', function () {
    $lead = submissionWithPhotos();
    $paths = $lead->details['photos'];
    $this->actingAs(userWithRole('super_admin'))->get(route('admin.submissions.review', $lead))
        ->assertOk()->assertSee('Aprobar y publicar')->assertSee('8295550101');
    $data = [
        'reference_code' => 'SOL-'.$lead->id, 'property_type_id' => $lead->details['property_type_id'],
        'operation_type' => 'sale', 'currency' => 'USD', 'price' => 150000,
        'translations' => ['es' => ['title' => 'Apartamento céntrico']],
        'confirm_publication' => 1, 'reviewed_photos' => 1, 'selected' => [1],
    ];
    $this->post(route('admin.submissions.approve', $lead), $data)->assertSessionHasNoErrors()->assertRedirect();
    $property = $lead->refresh()->property;
    expect($property->status->value)->toBe('available')->and($property->images)->toHaveCount(1)
        ->and($property->images->first()->is_main)->toBeTrue();
    Storage::disk('public')->assertExists($property->images->first()->allPaths());
    Storage::disk('local')->assertMissing($paths);
    $this->post(route('admin.submissions.reject', $lead), ['confirm_rejection' => 1])->assertStatus(409);
    $this->get(route('admin.leads.show', $lead))->assertOk()->assertSee('Aprobada');
    Mail::assertSent(PublicationDecision::class, 1);
    expect((new PublicationDecision($lead))->render())->toContain('apartamento-centrico');
});

it('exige consentimiento y datos basicos de la propiedad', function () {
    $this->from('/publica-tu-propiedad')->post('/publica-tu-propiedad', [
        'name' => 'Luis', 'phone' => '8295550101', 'form_token' => publishFormToken(),
    ])->assertRedirect('/publica-tu-propiedad')
        ->assertSessionHasErrors(['property_type_id', 'operation_type', 'province_id', 'location', 'consent']);

    expect(Lead::count())->toBe(0);
});
