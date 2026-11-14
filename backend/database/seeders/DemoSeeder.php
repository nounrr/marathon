<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\BannedWord;
use App\Models\ChatChannel;
use App\Models\Edition;
use App\Models\Participant;
use App\Models\Post;
use App\Models\PromoCode;
use App\Models\Race;
use App\Models\User;
use App\Models\VolunteerGroup;
use App\Models\VolunteerProfile;
use App\Models\VolunteerShift;
use App\Services\ChatService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\PostService;
use App\Services\VolunteerService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use RuntimeException;

/**
 * Données de démonstration : une édition, les 4 courses, 50 coureurs, 30 bénévoles,
 * 4 groupes avec leurs responsables et leurs tâches, des salons de chat et 5 publications.
 *
 * Les prix, quotas, âges et plages de dossards sont des exemples : la Fondation
 * doit les remplacer par les vraies valeurs dans le panneau d'administration.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Le seeder de démonstration ne tourne pas en production.');
        }

        // Pas d'emails ni de notifications pendant le remplissage.
        Mail::fake();
        Queue::fake();
        $this->call(RoleSeeder::class);
        $password = env('DEMO_PASSWORD', 'password');

        $admin = User::firstOrCreate(['email' => 'admin@demo.test'], ['name' => 'Admin Démo', 'password' => $password, 'email_verified_at' => now()]);
        $admin->assignRole(Role::SuperAdmin->value);

        $raceDay = now()->addMonths(5)->next('Sunday')->startOfDay();
        $edition = Edition::create([
            'name' => ['fr' => 'Course des Deux Mers '.$raceDay->year, 'en' => 'Two Seas Race '.$raceDay->year, 'es' => 'Carrera de los Dos Mares '.$raceDay->year, 'ar' => 'سباق البحرين '.$raceDay->year, 'ary' => 'سباق جوج بحور '.$raceDay->year],
            'year' => $raceDay->year, 'starts_on' => $raceDay->copy()->subDay(), 'ends_on' => $raceDay, 'venue' => 'Tanger', 'is_current' => true,
        ]);

        $races = collect([
            ['slug' => 'semi', 'name' => ['fr' => 'Semi-marathon', 'en' => 'Half marathon', 'es' => 'Media maratón', 'ar' => 'نصف الماراثون', 'ary' => 'نص ماراطون'], 'distance_m' => 21097, 'starts_at' => $raceDay->copy()->setTime(8, 0), 'min_age' => 18, 'max_age' => null, 'capacity' => 4999, 'bib_from' => 1, 'bib_to' => 4999, 'is_kids' => false, 'price' => [20000, 25000, 30000]],
            ['slug' => '10km', 'name' => ['fr' => '10 km', 'en' => '10K', 'es' => '10 km', 'ar' => '10 كلم', 'ary' => '10 كلم'], 'distance_m' => 10000, 'starts_at' => $raceDay->copy()->setTime(9, 30), 'min_age' => 16, 'max_age' => null, 'capacity' => 4000, 'bib_from' => 5000, 'bib_to' => 8999, 'is_kids' => false, 'price' => [12000, 15000, 18000]],
            ['slug' => '1500m', 'name' => ['fr' => '1500 m enfants', 'en' => 'Kids 1500 m', 'es' => '1500 m infantil', 'ar' => '1500 م للأطفال', 'ary' => '1500 م ديال الدراري'], 'distance_m' => 1500, 'starts_at' => $raceDay->copy()->subDay()->setTime(10, 30), 'min_age' => 10, 'max_age' => 14, 'capacity' => 500, 'bib_from' => 9500, 'bib_to' => 9999, 'is_kids' => true, 'price' => [3000, 4000, 5000]],
            ['slug' => '800m', 'name' => ['fr' => '800 m enfants', 'en' => 'Kids 800 m', 'es' => '800 m infantil', 'ar' => '800 م للأطفال', 'ary' => '800 م ديال الدراري'], 'distance_m' => 800, 'starts_at' => $raceDay->copy()->subDay()->setTime(10, 0), 'min_age' => 6, 'max_age' => 9, 'capacity' => 500, 'bib_from' => 9000, 'bib_to' => 9499, 'is_kids' => true, 'price' => [3000, 4000, 5000]],
        ])->mapWithKeys(function (array $data) use ($edition, $raceDay) {
            $prices = $data['price'];
            unset($data['price']);
            $race = Race::create($data + [
                'edition_id' => $edition->id,
                'registration_opens_at' => now()->subMonth(), 'registration_closes_at' => $raceDay->copy()->subDays(7),
                'transfer_fee_cents' => 5000, 'transfer_deadline_at' => $raceDay->copy()->subDays(14),
            ]);
            $race->prices()->createMany([
                ['label' => 'Early bird', 'amount_cents' => $prices[0], 'starts_at' => now()->subMonths(2), 'ends_at' => now()->subWeek()],
                ['label' => 'Normal', 'amount_cents' => $prices[1], 'starts_at' => now()->subWeek(), 'ends_at' => $raceDay->copy()->subDays(30)],
                ['label' => 'Tardif', 'amount_cents' => $prices[2], 'starts_at' => $raceDay->copy()->subDays(30), 'ends_at' => $raceDay->copy()->subDays(7)],
            ]);

            return [$race->slug => $race];
        });

        PromoCode::create(['code' => 'TANGER10', 'type' => 'percent', 'value' => 10, 'max_uses' => 200]);

        // 50 coureurs, dont 10 parents avec un enfant.
        $orders = app(OrderService::class);
        $payments = app(PaymentService::class);
        $locales = config('deuxmers.locales');
        foreach (range(1, 50) as $i) {
            $user = User::factory()->create(['email' => "coureur$i@demo.test", 'password' => $password, 'locale' => $locales[$i % 5], 'country' => 'MA']);
            $user->assignRole(Role::Runner->value);
            $adult = Participant::factory()->for($user)->create(['first_name' => explode(' ', $user->name)[0], 'last_name' => explode(' ', $user->name, 2)[1] ?? 'Demo']);
            $items = [['race_id' => $races[$i % 2 ? 'semi' : '10km']->ulid, 'participant_id' => $adult->ulid, 'tshirt_size' => 'M', 'target_time' => $i % 2 ? '1:55:00' : '0:55:00']];

            if ($i <= 10) {
                $child = Participant::factory()->child($i % 2 ? 8 : 12)->for($user)->create(['last_name' => $adult->last_name]);
                $items[] = ['race_id' => $races[$i % 2 ? '800m' : '1500m']->ulid, 'participant_id' => $child->ulid, 'parental_consent' => true, 'parental_consent_name' => $user->name];
            }

            $order = $orders->create($user, ['items' => $items]);
            if ($i <= 40) {
                $payments->payCash($order, 'DEMO-'.$i, $admin);
            }
        }

        // 30 bénévoles, 4 groupes avec responsables et tâches.
        $shifts = collect([
            ['name' => ['fr' => 'Retrait des dossards', 'en' => 'Bib pickup', 'ar' => 'سحب أرقام الصدر'], 'starts_at' => $raceDay->copy()->subDays(2)->setTime(10, 0), 'ends_at' => $raceDay->copy()->subDays(2)->setTime(18, 0)],
            ['name' => ['fr' => 'Courses enfants', 'en' => 'Kids races', 'ar' => 'سباقات الأطفال'], 'starts_at' => $raceDay->copy()->subDay()->setTime(8, 0), 'ends_at' => $raceDay->copy()->subDay()->setTime(13, 0)],
            ['name' => ['fr' => 'Course principale', 'en' => 'Main race', 'ar' => 'السباق الرئيسي'], 'starts_at' => $raceDay->copy()->setTime(6, 0), 'ends_at' => $raceDay->copy()->setTime(13, 0)],
            ['name' => ['fr' => 'Rangement', 'en' => 'Clean-up', 'ar' => 'الترتيب'], 'starts_at' => $raceDay->copy()->setTime(13, 0), 'ends_at' => $raceDay->copy()->setTime(17, 0)],
        ])->map(fn (array $shift) => VolunteerShift::create($shift + ['edition_id' => $edition->id]));

        $groups = collect([
            ['name' => 'Retrait des dossards', 'zone' => 'Village de la course', 'shift' => 0, 'color' => '#0B2545', 'needed_skills' => ['reception']],
            ['name' => 'Accueil enfants', 'zone' => 'Ligne de départ', 'shift' => 1, 'color' => '#F4A259', 'needed_skills' => ['first_aid']],
            ['name' => 'Ravitaillement km 10', 'zone' => 'Corniche', 'shift' => 2, 'color' => '#13A3A8', 'needed_skills' => ['logistics']],
            ['name' => 'Ligne d\'arrivée', 'zone' => 'Place des Nations', 'shift' => 2, 'color' => '#E4572E', 'needed_languages' => ['en', 'es']],
        ])->map(fn (array $group) => VolunteerGroup::create([
            'edition_id' => $edition->id, 'shift_id' => $shifts[$group['shift']]->id, 'name' => $group['name'], 'zone' => $group['zone'],
            'description' => 'Groupe de démonstration.', 'meeting_point' => 'Place des Nations, Tanger', 'lat' => 35.7806, 'lng' => -5.8136,
            'required_count' => 6, 'color' => $group['color'], 'needed_skills' => $group['needed_skills'] ?? [], 'needed_languages' => $group['needed_languages'] ?? [],
        ]));

        $volunteers = app(VolunteerService::class);
        foreach (range(1, 30) as $i) {
            $user = User::factory()->create(['email' => "benevole$i@demo.test", 'password' => $password, 'phone' => '+2126000000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT)]);
            $profile = VolunteerProfile::create([
                'user_id' => $user->id, 'edition_id' => $edition->id, 'status' => $i <= 26 ? 'approved' : 'applied', 'birth_date' => '1995-06-15',
                'languages' => array_values(array_unique(['fr', 'ar', $i % 3 ? 'en' : 'es'])), 'skills' => [VolunteerProfile::SKILLS[$i % 6]],
                'tshirt_size' => 'L', 'emergency_contact' => ['name' => 'Contact démo', 'phone' => '+212600000000'],
            ]);
            $group = $groups[$i % 4];
            $profile->shifts()->attach($group->shift_id);

            if ($i <= 24) {
                $user->assignRole(Role::Volunteer->value);
                $volunteers->addMember($group, $profile, $i <= 4 ? 'lead' : 'member');
            }
        }

        foreach ($groups as $group) {
            $members = $group->members()->wherePivot('role', 'member')->get();
            $group->tasks()->create(['title' => 'Installer le poste', 'description' => 'Tables, banderoles et signalétique.', 'priority' => 'high', 'starts_at' => $group->shift->starts_at, 'created_by' => $admin->id]);
            $task = $group->tasks()->create(['title' => 'Vérifier le matériel', 'priority' => 'normal', 'status' => 'in_progress', 'created_by' => $admin->id]);
            $task->assignees()->attach($members->take(2)->pluck('id'));
            $group->tasks()->create(['title' => 'Ranger le poste', 'priority' => 'low', 'starts_at' => $group->shift->ends_at, 'created_by' => $admin->id]);
        }

        // Salons de chat
        app(ChatService::class)->ensureSystemChannels();
        $general = ChatChannel::create(['type' => 'public', 'name' => ['fr' => 'Général', 'en' => 'General', 'es' => 'General', 'ar' => 'عام', 'ary' => 'عام']]);
        ChatChannel::create(['type' => 'public', 'name' => ['fr' => 'Questions et réponses', 'en' => 'Questions and answers', 'es' => 'Preguntas y respuestas', 'ar' => 'أسئلة وأجوبة', 'ary' => 'أسئلة وأجوبة']]);
        ChatChannel::create(['type' => 'announcement', 'name' => ['fr' => 'Annonces officielles', 'en' => 'Official announcements', 'es' => 'Anuncios oficiales', 'ar' => 'الإعلانات الرسمية', 'ary' => 'الإعلانات الرسمية']]);
        $general->messages()->create(['user_id' => $admin->id, 'body' => 'Bienvenue dans la communauté de la Course des Deux Mers !']);
        BannedWord::create(['word' => 'spam']);

        // 5 publications
        $posts = app(PostService::class);
        foreach ([
            ['type' => 'news', 'title' => ['fr' => 'Les inscriptions sont ouvertes', 'en' => 'Registration is open', 'ar' => 'التسجيل مفتوح'], 'body' => ['fr' => '<p>Choisissez votre course et inscrivez-vous en quelques minutes.</p>', 'en' => '<p>Pick your race and sign up in minutes.</p>', 'ar' => '<p>اختر سباقك وسجّل في دقائق.</p>'], 'targets' => [['target_type' => 'all']]],
            ['type' => 'news', 'title' => ['fr' => 'Le parcours du semi-marathon dévoilé', 'en' => 'Half marathon course revealed'], 'body' => ['fr' => '<p>De l\'Atlantique à la Méditerranée, découvrez le parcours.</p>'], 'targets' => [['target_type' => 'all']]],
            ['type' => 'news', 'title' => ['fr' => 'Merci à nos bénévoles'], 'body' => ['fr' => '<p>Votre groupe et vos tâches sont visibles dans l\'onglet Bénévoles.</p>'], 'targets' => [['target_type' => 'volunteers']]],
            ['type' => 'sponsor', 'sponsor_name' => 'Sponsor Démo', 'title' => ['fr' => '-10 % sur votre équipement de course'], 'body' => ['fr' => '<p>Offre réservée aux inscrits.</p>'], 'link' => 'https://example.com', 'promo_code' => 'DEMO10', 'targets' => [['target_type' => 'all']]],
            ['type' => 'alert', 'title' => ['fr' => 'Retrait des dossards : pensez à votre certificat médical', 'ar' => 'سحب أرقام الصدر: لا تنسَ شهادتك الطبية'], 'body' => ['fr' => 'Le certificat doit être validé avant le retrait.', 'ar' => 'يجب قبول الشهادة قبل السحب.'], 'expires_at' => now()->addDays(10), 'targets' => [['target_type' => 'race', 'target_id' => $races['semi']->ulid], ['target_type' => 'race', 'target_id' => $races['10km']->ulid]]],
        ] as $data) {
            $targets = $data['targets'];
            unset($data['targets']);
            $post = Post::create($data + ['status' => 'draft', 'created_by' => $admin->id]);
            $post->targets()->createMany($targets);
            $posts->publish($post);
        }
    }
}
