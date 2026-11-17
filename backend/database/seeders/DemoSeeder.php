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
        $password = config('deuxmers.demo_password');

        $names = new DemoNames;

        $admin = User::firstOrCreate(['email' => 'admin@demo.test'], ['name' => 'Équipe organisation', 'password' => $password, 'email_verified_at' => now()]);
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
            [$first, $last, $gender] = $names->person($i);
            $user = User::factory()->create(['name' => "$first $last", 'email' => "coureur$i@demo.test", 'password' => $password, 'locale' => $locales[$i % 5], 'country' => 'MA', 'phone' => $names->phone($i)]);
            $user->assignRole(Role::Runner->value);
            $adult = Participant::factory()->for($user)->create([
                'first_name' => $first, 'last_name' => $last, 'gender' => $gender, 'city' => $names->city($i),
                'club' => $i % 4 === 0 ? $names->club($i) : null,
                'emergency_contact' => ['name' => $names->person($i + 109)[0].' '.$last, 'phone' => $names->phone($i + 100)],
            ]);
            $items = [['race_id' => $races[$i % 2 ? 'semi' : '10km']->ulid, 'participant_id' => $adult->ulid, 'tshirt_size' => 'M', 'target_time' => $i % 2 ? '1:55:00' : '0:55:00']];

            if ($i <= 10) {
                [$childFirst, , $childGender] = $names->person($i + 213);
                $child = Participant::factory()->child($i % 2 ? 8 : 12)->for($user)->create([
                    'first_name' => $childFirst, 'last_name' => $last, 'gender' => $childGender, 'city' => $adult->city,
                    'emergency_contact' => $adult->emergency_contact,
                ]);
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
            ['name' => 'Retrait des dossards', 'zone' => 'Village de la course', 'shift' => 0, 'color' => '#0A6CD6', 'needed_skills' => ['reception'],
                'description' => 'Remise des dossards et des t-shirts. Vérifier le QR code et la pièce d\'identité.',
                'meeting_point' => 'Tente d\'accueil, place des Nations', 'lat' => 35.7806, 'lng' => -5.8136],
            ['name' => 'Accueil enfants', 'zone' => 'Ligne de départ des courses enfants', 'shift' => 1, 'color' => '#F26B1D', 'needed_skills' => ['first_aid'],
                'description' => 'Placer les enfants par course, accompagner les plus jeunes jusqu\'au sas, rendre les enfants aux parents à l\'arrivée.',
                'meeting_point' => 'Stade Ibn Batouta, entrée principale', 'lat' => 35.7487, 'lng' => -5.8364],
            ['name' => 'Ravitaillement km 10', 'zone' => 'Boulevard Mohammed VI', 'shift' => 2, 'color' => '#0A6CD6', 'needed_skills' => ['logistics'],
                'description' => 'Préparer les tables, servir eau et oranges, ramasser les gobelets après le passage des derniers coureurs.',
                'meeting_point' => 'Corniche, à hauteur de la plage Malabata', 'lat' => 35.7728, 'lng' => -5.7811],
            ['name' => 'Ligne d\'arrivée', 'zone' => 'Place des Nations', 'shift' => 2, 'color' => '#F26B1D', 'needed_languages' => ['en', 'es'],
                'description' => 'Remise des médailles, orientation vers la zone de récupération, aide aux coureurs étrangers.',
                'meeting_point' => 'Arche d\'arrivée, place des Nations', 'lat' => 35.7806, 'lng' => -5.8136],
        ])->map(fn (array $group) => VolunteerGroup::create([
            'edition_id' => $edition->id, 'shift_id' => $shifts[$group['shift']]->id, 'name' => $group['name'], 'zone' => $group['zone'],
            'description' => $group['description'], 'meeting_point' => $group['meeting_point'], 'lat' => $group['lat'], 'lng' => $group['lng'],
            'required_count' => 6, 'color' => $group['color'], 'needed_skills' => $group['needed_skills'] ?? [], 'needed_languages' => $group['needed_languages'] ?? [],
        ]));

        $volunteers = app(VolunteerService::class);
        foreach (range(1, 30) as $i) {
            [$first, $last] = $names->person($i + 317);
            $user = User::factory()->create(['name' => "$first $last", 'email' => "benevole$i@demo.test", 'password' => $password, 'phone' => $names->phone($i + 300)]);
            $profile = VolunteerProfile::create([
                'user_id' => $user->id, 'edition_id' => $edition->id, 'status' => $i <= 26 ? 'approved' : 'applied', 'birth_date' => '1995-06-15',
                'languages' => array_values(array_unique(['fr', 'ar', $i % 3 ? 'en' : 'es'])), 'skills' => [VolunteerProfile::SKILLS[$i % 6]],
                'tshirt_size' => 'L', 'emergency_contact' => ['name' => $names->person($i + 431)[0].' '.$last, 'phone' => $names->phone($i + 400)],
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
            $group->tasks()->create(['title' => 'Installer le poste', 'description' => 'Tables, barrières et panneaux. Photo du poste au responsable une fois prêt.', 'priority' => 'high', 'starts_at' => $group->shift->starts_at, 'created_by' => $admin->id]);
            $task = $group->tasks()->create(['title' => 'Vérifier le matériel', 'priority' => 'normal', 'status' => 'in_progress', 'created_by' => $admin->id]);
            $task->assignees()->attach($members->take(2)->pluck('id'));
            $group->tasks()->create(['title' => 'Ranger le poste', 'priority' => 'low', 'starts_at' => $group->shift->ends_at, 'created_by' => $admin->id]);
        }

        // Salons de chat
        app(ChatService::class)->ensureSystemChannels();
        $general = ChatChannel::create(['type' => 'public', 'name' => ['fr' => 'Général', 'en' => 'General', 'es' => 'General', 'ar' => 'عام', 'ary' => 'عام']]);
        ChatChannel::create(['type' => 'public', 'name' => ['fr' => 'Questions et réponses', 'en' => 'Questions and answers', 'es' => 'Preguntas y respuestas', 'ar' => 'أسئلة وأجوبة', 'ary' => 'أسئلة وأجوبة']]);
        ChatChannel::create(['type' => 'announcement', 'name' => ['fr' => 'Annonces officielles', 'en' => 'Official announcements', 'es' => 'Anuncios oficiales', 'ar' => 'الإعلانات الرسمية', 'ary' => 'الإعلانات الرسمية']]);
        $general->messages()->create(['user_id' => $admin->id, 'body' => 'Bonjour à tous. Ce salon sert aux questions sur l\'organisation : retrait des dossards, parkings, consignes.']);
        BannedWord::create(['word' => 'spam']);

        // 5 publications
        $posts = app(PostService::class);
        foreach ([
            ['type' => 'news', 'title' => ['fr' => 'Inscriptions ouvertes jusqu\'au 10 avril', 'en' => 'Registration open until 10 April', 'ar' => 'التسجيل مفتوح حتى 10 أبريل'], 'body' => ['fr' => '<p>Le tarif early bird s\'arrête une semaine après l\'ouverture. Les courses enfants sont limitées à 500 places chacune.</p>', 'en' => '<p>Early bird pricing ends one week after opening. Kids races are limited to 500 places each.</p>', 'ar' => '<p>تنتهي تعرفة التسجيل المبكر بعد أسبوع من الافتتاح. سباقات الأطفال محدودة في 500 مكان لكل سباق.</p>'], 'targets' => [['target_type' => 'all']]],
            ['type' => 'news', 'title' => ['fr' => 'Parcours du semi : du cap Malabata à la place des Nations', 'en' => 'Half marathon course: from Cape Malabata to Place des Nations'], 'body' => ['fr' => '<p>Départ boulevard Mohammed VI, passage par la corniche puis montée vers le centre-ville. Deux ravitaillements, au km 5 et au km 10, puis tous les 5 km.</p>', 'en' => '<p>Start on Boulevard Mohammed VI, along the seafront, then up to the city centre. Water at km 5 and km 10, then every 5 km.</p>'], 'targets' => [['target_type' => 'all']]],
            ['type' => 'news', 'title' => ['fr' => 'Réunion des bénévoles le 10 avril'], 'body' => ['fr' => '<p>Rendez-vous à 18 h à la tente d\'accueil, place des Nations. Les responsables de groupe présenteront les postes et remettront les t-shirts.</p>'], 'targets' => [['target_type' => 'volunteers']]],
            ['type' => 'sponsor', 'sponsor_name' => 'Partenaire équipement', 'title' => ['fr' => '-10 % sur les chaussures de course'], 'body' => ['fr' => '<p>Sur présentation de votre dossard numérique en magasin, jusqu\'au jour de la course.</p>'], 'link' => 'https://example.com', 'promo_code' => 'DEUXMERS10', 'targets' => [['target_type' => 'all']]],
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
