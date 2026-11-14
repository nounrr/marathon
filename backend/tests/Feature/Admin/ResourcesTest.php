<?php

use App\Enums\CertificateStatus;
use App\Enums\OrderStatus;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Filament\Resources\Orders\Pages\ManageOrders;
use App\Filament\Resources\Posts\Pages\ManagePosts;
use App\Filament\Resources\Races\Pages\ManageRaces;
use App\Filament\Resources\Registrations\Pages\ManageRegistrations;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Resources\VolunteerGroups\Pages\ManageVolunteerGroups;
use App\Models\Edition;
use App\Models\Post;
use App\Models\Race;
use App\Models\User;
use App\Models\VolunteerGroup;
use App\Models\VolunteerProfile;
use App\Models\VolunteerShift;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\RegistrationService;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->superAdmin = User::factory()->create()->assignRole(Role::SuperAdmin->value);
    $this->race = Race::factory()->create();
    [$this->user, $this->participant] = runner();
    $this->order = app(OrderService::class)->create($this->user, ['items' => [['race_id' => $this->race->ulid, 'participant_id' => $this->participant->ulid]]]);
});

it('affiche toutes les pages du panneau au super admin', function (string $path) {
    $shift = VolunteerShift::create(['edition_id' => $this->race->edition_id, 'name' => ['fr' => 'Course'], 'starts_at' => now(), 'ends_at' => now()->addHours(4)]);
    VolunteerGroup::create(['edition_id' => $this->race->edition_id, 'shift_id' => $shift->id, 'name' => 'Groupe A']);
    Post::create(['type' => 'news', 'title' => ['fr' => 'Actu'], 'status' => 'draft']);

    $this->actingAs($this->superAdmin)->get('/admin'.$path)->assertOk();
})->with([
    '', '/editions', '/races', '/promo-codes', '/waitlist-entries', '/registrations', '/orders', '/transfers',
    '/volunteer-profiles', '/volunteer-shifts', '/volunteer-groups', '/tasks', '/checkins', '/help-alerts',
    '/chat-channels', '/message-reports', '/banned-words', '/posts', '/users', '/activities',
]);

it('réserve les éditions et les courses au super admin', function () {
    $admin = admin();

    $this->actingAs($admin)->get('/admin/races')->assertForbidden();
    $this->actingAs($admin)->get('/admin/editions')->assertForbidden();
    $this->actingAs($admin)->get('/admin/registrations')->assertOk();
});

it('crée une course avec ses noms traduits et ses prix par période', function () {
    $edition = Edition::first();

    Livewire::actingAs($this->superAdmin)->test(ManageRaces::class)
        ->callAction('create', [
            'edition_id' => $edition->id, 'slug' => '10km', 'name' => ['fr' => '10 km', 'ar' => '10 كلم'],
            'distance_m' => 10000, 'starts_at' => now()->addMonths(4)->toDateTimeString(), 'capacity' => 4000,
            'min_age' => 16, 'bib_from' => 5000, 'bib_to' => 8999,
            'registration_opens_at' => now()->toDateTimeString(), 'registration_closes_at' => now()->addMonths(3)->toDateTimeString(),
            'transfer_fee_cents' => 50,
            'prices' => [['label' => 'Normal', 'amount_cents' => 150, 'starts_at' => now()->subDay()->toDateTimeString(), 'ends_at' => now()->addMonths(3)->toDateTimeString()]],
        ])
        ->assertHasNoActionErrors();

    $race = Race::firstWhere('slug', '10km');
    expect($race->getTranslation('name', 'ar'))->toBe('10 كلم')
        ->and($race->getTranslation('name', 'es'))->toBe('10 km')
        ->and($race->transfer_fee_cents)->toBe(5000)
        ->and($race->currentPrice()->amount_cents)->toBe(15000);
});

it('enregistre un paiement en espèces puis un remboursement depuis le panneau', function () {
    Livewire::actingAs($this->superAdmin)->test(ManageOrders::class)
        ->callTableAction('cash', $this->order, ['receipt' => 'RECU-7'])
        ->assertHasNoTableActionErrors();
    expect($this->order->fresh()->status)->toBe(OrderStatus::Paid);

    Livewire::actingAs($this->superAdmin)->test(ManageOrders::class)
        ->callTableAction('refund', $this->order->fresh(), ['manual' => true, 'note' => 'Blessure']);
    expect($this->order->fresh()->status)->toBe(OrderStatus::Refunded)
        ->and(Activity::where('log_name', 'payments')->count())->toBe(2);
});

it('valide ou refuse un certificat depuis la liste des inscriptions', function () {
    app(PaymentService::class)->payCash($this->order, 'R', $this->superAdmin);
    $registration = $this->order->registrations()->first();
    app(RegistrationService::class)->storeCertificate($registration, UploadedFile::fake()->create('c.pdf', 100, 'application/pdf'));

    Livewire::actingAs($this->superAdmin)->test(ManageRegistrations::class)
        ->callTableAction('rejectCertificate', $registration, ['reason' => 'Illisible'])
        ->assertHasNoTableActionErrors();
    expect($registration->fresh()->certificate->status)->toBe(CertificateStatus::Rejected);

    app(RegistrationService::class)->storeCertificate($registration->fresh(), UploadedFile::fake()->create('c.pdf', 100, 'application/pdf'));
    Livewire::actingAs($this->superAdmin)->test(ManageRegistrations::class)
        ->callTableAction('approveCertificate', $registration->fresh());
    expect($registration->fresh()->status)->toBe(RegistrationStatus::Confirmed)
        ->and($registration->fresh()->bib_number)->toBe(1);
});

it('ajoute des bénévoles suggérés à un groupe et nomme un responsable', function () {
    $shift = VolunteerShift::create(['edition_id' => $this->race->edition_id, 'name' => ['fr' => 'Course'], 'starts_at' => now(), 'ends_at' => now()->addHours(4)]);
    $group = VolunteerGroup::create(['edition_id' => $this->race->edition_id, 'shift_id' => $shift->id, 'name' => 'Groupe A']);
    $profiles = collect(range(1, 3))->map(fn () => VolunteerProfile::create([
        'user_id' => User::factory()->create()->id, 'edition_id' => $this->race->edition_id, 'status' => 'approved', 'languages' => ['fr'],
    ]));

    Livewire::actingAs($this->superAdmin)->test(ManageVolunteerGroups::class)
        ->callTableAction('addMembers', $group, ['profiles' => $profiles->pluck('id')->all()])
        ->assertHasNoTableActionErrors();
    Livewire::actingAs($this->superAdmin)->test(ManageVolunteerGroups::class)
        ->callTableAction('leads', $group, ['leads' => [$profiles[0]->id]]);

    expect($group->members()->count())->toBe(3)
        ->and($group->leads()->pluck('volunteer_profiles.id')->all())->toBe([$profiles[0]->id])
        ->and($group->channel)->not->toBeNull();
});

it('demande une confirmation avec le nombre de destinataires avant de publier une annonce', function () {
    $post = Post::create(['type' => 'alert', 'title' => ['fr' => 'Alerte'], 'body' => ['fr' => 'Texte'], 'status' => 'draft']);

    Livewire::actingAs($this->superAdmin)->test(ManagePosts::class)
        ->assertTableActionExists('publish', fn ($action) => $action->isConfirmationRequired()
            && str_contains((string) $action->getModalDescription(), User::where('is_active', true)->count().' destinataire(s)'), $post)
        ->callTableAction('publish', $post);

    expect($post->fresh()->status)->toBe('published');
});

it('empêche un admin de nommer un autre admin, et journalise les changements de rôle', function () {
    $admin = admin();

    $edit = fn (array $roles) => Livewire::actingAs($admin)->test(ManageUsers::class)
        ->callTableAction('edit', $this->user, ['name' => $this->user->name, 'locale' => 'fr', 'is_active' => true, 'role_names' => $roles]);

    $edit(['runner', 'admin'])->assertHasTableActionErrors();
    expect($this->user->fresh()->hasRole('admin'))->toBeFalse();
    $edit(['runner', 'volunteer'])->assertHasNoTableActionErrors();

    expect($this->user->fresh()->getRoleNames()->sort()->values()->all())->toBe(['runner', 'volunteer'])
        ->and(Activity::where('log_name', 'roles')->count())->toBe(1);
});

it('exporte les inscriptions et les statistiques, réservé aux admins', function () {
    app(PaymentService::class)->payCash($this->order, 'R', $this->superAdmin);

    $this->get('/admin/exports/registrations.csv')->assertRedirect();
    $this->actingAs($this->user)->get('/admin/exports/registrations.csv')->assertForbidden();

    $csv = $this->actingAs($this->superAdmin)->get('/admin/exports/registrations.csv')->assertOk()->streamedContent();
    expect($csv)->toContain('Dossard')->toContain($this->participant->last_name);
    $this->actingAs($this->superAdmin)->get('/admin/exports/registrations.xlsx')->assertOk();
    expect($this->actingAs($this->superAdmin)->get('/admin/exports/posts.csv')->assertOk()->streamedContent())->toContain('Clics');
});
