
# Cahier des charges — Application Course des Deux Mers
 · 
## 1. Contexte et objectifs
La Fondation Marathon Internationale de Tanger organise la Course des Deux Mers : un semi-marathon et un 10 km pour amateurs, plus deux courses enfants (800 m et 1500 m) la veille. Il faut une application mobile officielle (iOS et Android) avec un back-office, pour gérer les inscriptions, les bénévoles et la communication.
Ce document est destiné à Claude Code. Il décrit la version 1 (V1) à développer : backend Laravel (API REST + panneau d'administration) et application mobile React Native avec Expo.
Objectifs de la V1 :
- Inscrire les coureurs à une ou plusieurs courses, y compris les enfants via le compte d'un parent, avec paiement en ligne et dossard numérique (QR code).
- Recruter les bénévoles, les organiser en groupes avec un responsable et des tâches, et pointer leur présence par QR code.
- Offrir un chat : salons de la communauté et chat privé de chaque groupe de bénévoles.
- Permettre à l'admin de publier des actualités, annonces urgentes et pubs sponsors, ciblées et programmables, avec notifications push.
- Fonctionner en 5 langues : français, arabe (de droite à gauche), darija (en écriture arabe), anglais et espagnol.
Hors V1 (à prévoir dans l'architecture, sans les développer) : suivi en direct, photos par selfie, course virtuelle, Passeport des Deux Mers, défi collectif, assistant intelligent.
Terminologie : une édition = une année de l'événement ; une course = une épreuve d'une édition (semi, 10 km, 800 m, 1500 m) ; un participant = la personne qui court (adulte ou enfant) ; un compte = l'utilisateur connecté (un parent peut gérer plusieurs participants).
## 3. Rôles et permissions
Cinq rôles, gérés avec spatie/laravel-permission. Un même compte peut cumuler plusieurs rôles (par exemple coureur et bénévole). Le rôle de responsable est lié à un groupe (colonne role dans volunteer_group_members), pas global.
| Action | Super admin | Admin | Responsable de groupe | Bénévole | Coureur / parent | | Gérer les admins, éditions, courses et tarifs | Oui | Non | Non | Non | Non | | Créer des groupes et nommer les responsables | Oui | Oui | Non | Non | Non | | Créer, modifier et attribuer les tâches | Oui | Oui | Son groupe | Non | Non | | Pointer les bénévoles (scan QR) et voir les présences | Oui | Oui | Son groupe | Non | Non | | Voir son groupe, son responsable et ses tâches | Oui | Oui | Oui | Oui | Non | | Chat privé du groupe | Tous les groupes | Tous les groupes | Son groupe | Son groupe | Non | | Épingler une consigne, envoyer un message urgent au groupe | Oui | Oui | Son groupe | Non | Non | | Salons publics de la communauté | Oui | Oui | Oui | Oui | Oui | | Publier actualités, annonces et pubs sponsors | Oui | Oui | Non | Non | Non | | Modérer le chat (supprimer, bloquer) | Oui | Oui | Son groupe | Non | Non | | S'inscrire à une course, inscrire ses enfants | Oui | Oui | Oui | Oui | Oui | Règle de sécurité : chaque permission est vérifiée côté serveur par une Policy Laravel. L'application mobile masque les boutons, mais ne fait jamais confiance au client.
## 4. Module inscription aux courses
Un compte inscrit un ou plusieurs participants (lui-même et ses enfants) à une ou plusieurs courses, dans un seul panier et un seul paiement.
Parcours dans l'application (5 écrans) :
- Choix des courses : liste des courses de l'édition en cours, avec la distance, la date, l'heure, le prix, les places restantes et l'âge autorisé. Une course complète affiche « Liste d'attente ».
- Participants : « Moi » ou « Ajouter un enfant » (nom, prénom, date de naissance, sexe). L'âge est contrôlé côté serveur selon les limites de chaque course.
- Informations : téléphone, nationalité, ville, contact d'urgence, club (facultatif), temps visé pour le sas de départ. Les données déjà connues sont préremplies.
- Documents et options : certificat médical (photo ou PDF, 5 Mo maximum), autorisation parentale signée dans l'app pour un enfant (case à cocher + nom du parent + horodatage), taille du t-shirt, options payantes, code promo.
- Récapitulatif et paiement : total, conditions générales à accepter, puis paiement (section 8).
Règles métier :
- Statuts d'une inscription : draft → pending_payment → paid → confirmed (certificat validé). Plus cancelled, refunded et transferred.
- Les places sont réservées 20 minutes pendant le paiement, puis libérées par une tâche planifiée (valeur configurable).
- Le certificat médical passe par uploaded → approved ou rejected (avec motif). Il est validé par un admin. Des rappels automatiques sont envoyés s'il manque (J-30, J-14, J-7).
- Liste d'attente : quand une place se libère, la première personne reçoit une notification et a 48 heures pour payer, sinon la place passe à la suivante.
- Transfert de dossard : le titulaire saisit l'email du nouveau participant. Celui-ci complète ses informations et son certificat. Des frais de transfert sont configurables, et une date limite est fixée par course.
- Codes promo : pourcentage ou montant fixe, date de début et de fin, nombre d'utilisations maximum, limités à certaines courses.
- Inscription de groupe (club ou entreprise) : prévue dans le modèle de données (group_orders), mais l'interface est en V2. En V1, l'admin peut importer un fichier CSV.
- Le tarif dépend de la période (early bird, normal, tardif), définie par l'admin pour chaque course.
## 5. Module bénévoles : groupes, responsables, tâches, pointage
L'admin organise les bénévoles en groupes, chacun avec un responsable et une liste de tâches. Chaque bénévole voit uniquement son groupe.
5.1 Candidature (côté bénévole)
- Formulaire : langues parlées (choix multiple), compétences (secourisme, logistique, accueil, photo, médical, conduite, autre), taille du t-shirt, régime alimentaire, contact d'urgence, âge (18 ans minimum en V1).
- Choix des créneaux proposés par l'admin (exemple : retrait des dossards, courses enfants, course principale, rangement).
- Statuts : applied → approved ou rejected → assigned (placé dans un groupe).
5.2 Groupes (côté admin, dans le panneau web)
- Créer un groupe : nom, description, zone ou poste, point de rendez-vous (adresse + latitude et longitude), créneau(x), nombre de bénévoles nécessaires, couleur.
- Nommer un ou plusieurs responsables parmi les bénévoles du groupe.
- Ajouter des bénévoles : manuellement, ou par une suggestion automatique qui classe les candidats selon leurs langues, leurs compétences et leurs disponibilités par rapport aux besoins du groupe. L'admin valide toujours.
- Un bénévole appartient à un seul groupe par créneau. Le serveur vérifie qu'il n'y a pas de chevauchement.
- La création d'un groupe crée automatiquement son salon de chat privé (section 6). Les membres y sont ajoutés et retirés automatiquement.
- Indicateur de couverture : membres présents sur le nombre requis (vert si complet, orange au-dessus de 70 %, rouge en dessous).
5.3 Tâches
- Une tâche a un titre, une description, une heure de début et de fin, une priorité (basse, normale, haute) et est assignée au groupe entier ou à un ou plusieurs membres.
- Statuts : todo → in_progress → done. Le bénévole coche la tâche dans l'app, et le responsable voit l'avancement en temps réel.
- Toute création ou modification de tâche envoie une notification push aux personnes concernées.
5.4 Écran « Mon groupe » (côté bénévole)
- Nom du groupe, poste, créneau, point de rendez-vous (bouton qui ouvre l'itinéraire dans Google Maps ou Apple Plans).
- Carte du responsable : photo, nom, boutons Appeler et Écrire. Le téléphone du responsable n'est visible que par les membres de son groupe.
- Mes tâches (liste à cocher), la liste des membres avec leurs langues, et un bouton « Chat du groupe ».
5.5 Pointage par QR code
- Chaque bénévole a un QR code personnel dans l'app. Il contient un jeton signé côté serveur, sans données personnelles en clair.
- Le responsable scanne le code avec la caméra de l'app (expo-camera) pour enregistrer l'arrivée et le départ (check_in et check_out, avec l'heure).
- Si le réseau est absent, les scans sont gardés en local puis envoyés dès que la connexion revient.
- Le bouton « Besoin d'aide » envoie une alerte au responsable et aux admins, avec la position GPS si le bénévole l'autorise.
5.6 Après l'événement
- Génération automatique d'une attestation PDF (nom, groupe, poste, nombre d'heures calculé d'après les pointages), téléchargeable dans l'app.
- Points bénévole : chaque créneau terminé donne des points. La règle « 2 créneaux = 1 dossard offert » est paramétrable. En V1, seuls le calcul et l'affichage des points sont développés.
## 6. Chat : communauté et groupe
Un seul système de chat, basé sur des salons (chat_channels). Chaque salon a un type qui décide qui peut le lire. Le temps réel passe par Laravel Reverb (WebSocket) avec des canaux privés autorisés.
Types de salons :
| Type | Qui peut lire et écrire | Création | | public | Tous les comptes connectés (exemple : Général, Questions et réponses) | Admin | | race | Les comptes inscrits à cette course (exemple : Semi-marathon, 10 km) | Automatique pour chaque course | | parents | Les comptes qui ont inscrit au moins un enfant | Automatique | | volunteers | Tous les bénévoles approuvés | Automatique | | group | Les membres d'un groupe, ses responsables et les admins | Automatique à la création du groupe | | announcement | Lecture pour tous, écriture par les admins seulement | Admin | Fonctions V1 :
- Un bouton Chat dans l'onglet Communauté ouvre la liste des salons accessibles, avec le nombre de messages non lus.
- Messages texte, photos (5 Mo maximum, compressées côté app) et messages vocaux (60 secondes maximum). Réponse à un message, accusé de lecture par salon (dernier message lu).
- Message épinglé (responsable ou admin) : affiché en haut du salon.
- Message urgent (responsable ou admin, dans un salon de groupe) : notification push prioritaire à tous les membres, même si le salon est en sourdine.
- Sondage rapide (responsable ou admin) : une question et 2 à 4 réponses.
- Modération : bouton « Signaler » sur chaque message, filtre de mots interdits (liste modifiable par l'admin, en 5 langues), suppression d'un message, et mise en sourdine d'un utilisateur pour une durée donnée.
- Pagination par curseur : 30 messages par page, du plus récent au plus ancien.
- Limite d'envoi : 20 messages par minute par utilisateur.
- Archivage des salons de groupe 30 jours après l'événement : lecture seule, puis suppression selon la politique de conservation (section 12).
Pas de messages privés entre utilisateurs en V1. C'est plus simple à modérer, et cela protège les familles. Seule exception : le bouton « Écrire » au responsable ouvre le salon du groupe.
Protection des enfants : les enfants n'ont jamais de compte. Seul le parent accède au chat.
## 7. Actualités, annonces et pubs sponsors
L'admin publie depuis le panneau web. Chaque publication a un type, un public ciblé, une date d'envoi et des statistiques.
| Type | Où elle apparaît | Notification push | | news (actualité) | Fil d'accueil : titre, image, texte enrichi, vidéo YouTube facultative | Facultative | | alert (annonce urgente) | Bandeau rouge en haut de l'accueil jusqu'à sa date d'expiration | Obligatoire, prioritaire | | sponsor (pub) | Carte « Sponsorisé » dans le fil, ou bannière en haut d'un écran choisi, avec un lien (URL ou écran de l'app) et un code promo facultatif | Non par défaut | | reminder (rappel automatique) | Notifications seulement, déclenchées par une règle (certificat manquant, retrait des dossards J-1, etc.) | Oui | Ciblage (combinable) : tout le monde, les inscrits d'une ou plusieurs courses, les parents, les bénévoles, un ou plusieurs groupes de bénévoles, une langue, un pays. Avant l'envoi, le panneau affiche le nombre de destinataires.
Contenu multilingue : un champ titre et un champ texte par langue. Si la langue de l'utilisateur manque, l'app affiche le français.
Programmation : publier maintenant, ou à une date et une heure données (fuseau Africa/Casablanca), avec une date d'expiration facultative. L'envoi passe par une file d'attente (job en arrière-plan), par lots de 100 jetons Expo.
Statistiques : nombre de destinataires, notifications livrées, vues (publication affichée), clics (pour les pubs sponsors). Elles sont exportables en CSV pour les rapports aux sponsors.
Garde-fous : une publication alert demande une confirmation « Êtes-vous sûr ? » avec le nombre de destinataires. Au plus 2 pubs sponsors s'affichent par écran. L'utilisateur peut désactiver les notifications marketing dans ses réglages, mais pas les annonces urgentes.
## 8. Paiement, dossard numérique et notifications
8.1 Paiement
- Monnaie : dirham marocain (MAD). Les montants sont stockés en centimes (entier).
- Créer une interface PaymentGateway avec trois fonctions : createCheckout, handleCallback et refund.
- Première implémentation : CMI (cartes marocaines et internationales, 3D Secure). Le paiement se fait sur la page hébergée par CMI, ouverte dans l'app avec expo-web-browser, puis retour à l'app par un lien profond.
- Deuxième implémentation : un faux paiement (FakeGateway) pour le développement et les tests, activé par variable d'environnement.
- Le statut payé est fixé uniquement par le callback serveur de CMI, avec vérification de la signature (hash). Jamais par l'app.
- Paiement en espèces : l'admin marque l'inscription comme payée dans le panneau, avec une référence de reçu.
- Reçu PDF envoyé par email et disponible dans l'app. Les remboursements sont faits par l'admin et tous journalisés.
8.2 Dossard numérique
- Numéro attribué à la confirmation, par plages définies pour chaque course (exemple : semi de 1 à 4999, 10 km de 5000 à 8999).
- Écran « Mon dossard » : nom, course, numéro, sas de départ et un QR code (jeton signé). Il reste disponible hors ligne (mis en cache).
- Au retrait des dossards, un admin ou un bénévole habilité scanne le QR code pour marquer le kit comme remis.
8.3 Notifications
- Notifications push via Expo Push (expo-notifications). Les jetons sont enregistrés par appareil (device_tokens), et les jetons invalides sont supprimés automatiquement.
- Emails : confirmation d'inscription, reçu, certificat refusé, rappels, attestation bénévole. Ils utilisent les modèles Laravel Mail, en 5 langues.
- SMS : non prévu en V1. Prévoir un canal SmsChannel vide pour l'ajouter plus tard.
- Réglages utilisateur : notifications marketing, chat et rappels (oui ou non). Les annonces urgentes sont toujours envoyées.
## 9. Panneau d'administration (web)
Le panneau est construit avec Filament (dernière version stable), dans le même projet Laravel, à l'adresse /admin. Il est réservé aux rôles super admin et admin. Interface en français, avec l'arabe en option.
Pages :
- Tableau de bord : inscrits par course, paiements du jour, certificats en attente, couverture des groupes de bénévoles, dernières alertes « Besoin d'aide ».
- Éditions et courses : dates, lieux, prix par période, quotas, âges, plages de dossards, ouverture et fermeture des inscriptions.
- Inscriptions : liste filtrable (course, statut, pays, certificat), fiche détaillée, validation ou refus du certificat (aperçu du fichier), paiement en espèces, remboursement, transfert, export CSV et Excel pour le chronométrage.
- Codes promo et liste d'attente.
- Bénévoles : candidatures (approuver ou refuser), créneaux, profils.
- Groupes : création, responsables, ajout de membres avec suggestions automatiques, couverture, tâches (liste et tableau par statut), présences en direct.
- Chat : liste des salons, messages signalés, utilisateurs en sourdine, mots interdits.
- Publications : création (type, langues, image, ciblage avec nombre de destinataires, programmation), historique et statistiques.
- Utilisateurs et rôles : recherche, attribution de rôles, désactivation de compte.
- Journal d'activité : qui a fait quoi et quand (spatie/laravel-activitylog), pour les paiements, remboursements, rôles et suppressions.
Les responsables de groupe n'ont pas accès au panneau web. Ils gèrent leur groupe dans l'application mobile : tâches, scan de pointage, consignes épinglées et messages urgents.
## 10. Modèle de données
Base MySQL 8. Les identifiants publics sont des ULID. Toutes les tables ont created_at et updated_at, et le soft delete est utilisé sur les données métier. Les champs traduits sont en JSON, avec spatie/laravel-translatable.
| Table | Champs principaux | Relations | | users | name, email, phone, password, locale, country, avatar, notification_prefs (json), is_active | a plusieurs participants, device_tokens | | participants | user_id, first_name, last_name, birth_date, gender, nationality, is_self, emergency_contact (json) | appartient à users | | editions | name (json), year, starts_on, ends_on, venue, timezone, is_current | a plusieurs races | | races | edition_id, name (json), slug, distance_m, starts_at, min_age, max_age, capacity, bib_from, bib_to, registration_opens_at, registration_closes_at, is_kids | a plusieurs race_prices, registrations | | race_prices | race_id, label, amount_cents, starts_at, ends_at | appartient à races | | orders | user_id, total_cents, discount_cents, promo_code_id, status, expires_at | a plusieurs registrations, payments | | registrations | order_id, race_id, participant_id, status, bib_number, start_wave, target_time, tshirt_size, options (json), parental_consent_at, parental_consent_name, kit_collected_at | appartient à orders, races, participants | | medical_certificates | registration_id, file_path, status, reviewed_by, reviewed_at, reject_reason | appartient à registrations | | payments | order_id, gateway, amount_cents, status, gateway_ref, payload (json), paid_at, refunded_at | appartient à orders | | promo_codes | code, type, value, max_uses, used_count, starts_at, ends_at, race_ids (json) |  | | waitlist_entries | race_id, participant_id, position, notified_at, expires_at, status |  | | transfers | registration_id, from_participant_id, to_email, status, fee_cents |  | | volunteer_profiles | user_id, edition_id, languages (json), skills (json), tshirt_size, diet, status, points | appartient à users | | volunteer_shifts | edition_id, name (json), starts_at, ends_at |  | | volunteer_shift_user | shift_id, volunteer_profile_id | pivot | | volunteer_groups | edition_id, shift_id, name, description, zone, meeting_point, lat, lng, required_count, color | a un chat_channel, plusieurs members, tasks | | volunteer_group_members | group_id, volunteer_profile_id, role (member ou lead) | pivot avec rôle | | tasks | group_id, title, description, starts_at, ends_at, priority, status, created_by | a plusieurs task_assignees | | task_assignees | task_id, volunteer_profile_id, done_at | pivot | | checkins | volunteer_profile_id, group_id, type (in ou out), scanned_by, scanned_at, synced_at |  | | help_alerts | volunteer_profile_id, group_id, message, lat, lng, resolved_at |  | | chat_channels | type, name (json), race_id, group_id, is_archived | a plusieurs messages, members | | chat_channel_members | channel_id, user_id, last_read_message_id, muted_until | pivot (pour les types group et race) | | messages | channel_id, user_id, body, type (texte, image, audio, sondage), attachment_path, reply_to_id, is_pinned, is_urgent, deleted_by |  | | poll_votes | message_id, user_id, option_index |  | | message_reports | message_id, reported_by, reason, status |  | | posts | type, title (json), body (json), image_path, link, promo_code, sponsor_name, publish_at, expires_at, send_push, status | a plusieurs post_targets, post_stats | | post_targets | post_id, target_type (all, race, parents, volunteers, group, locale, country), target_id |  | | post_events | post_id, user_id, event (delivered, viewed, clicked), created_at |  | | device_tokens | user_id, token, platform, last_used_at |  | | volunteer_certificates | volunteer_profile_id, hours, file_path, issued_at |  | Les inscriptions de groupe (group_orders) sont prévues pour la V2 : ne pas créer la table en V1, mais garder orders assez générique pour les accueillir.
## 11. API REST
Préfixe /api/v1, au format JSON. Authentification par Laravel Sanctum (jeton Bearer stocké dans expo-secure-store). Les réponses passent par des API Resources, les erreurs suivent le format standard de Laravel (422 avec errors). Le header Accept-Language décide de la langue des messages. Une documentation OpenAPI est générée automatiquement avec dedoc/scramble.
| Méthode et route | Rôle requis | Usage | | POST /auth/register, /auth/login, /auth/logout | Public, puis connecté | Compte, connexion par email et mot de passe | | POST /auth/otp/send, /auth/otp/verify | Public | Vérification du téléphone ou de l'email par code à 6 chiffres | | POST /auth/password/forgot, /auth/password/reset | Public | Mot de passe oublié | | GET, PATCH /me, DELETE /me | Connecté | Profil, langue, préférences, suppression du compte | | GET, POST, PATCH /me/participants | Connecté | Moi et mes enfants | | GET /editions/current, /races, /races/{id} | Public | Courses, prix actuels, places restantes | | POST /orders | Connecté | Créer le panier (courses + participants + options + code promo), réserve les places | | POST /orders/{id}/checkout | Propriétaire | Renvoie l'URL de paiement CMI | | POST /payments/cmi/callback, GET /payments/cmi/return | Serveur CMI | Confirmation du paiement (signature vérifiée) | | GET /me/registrations, GET /registrations/{id} | Propriétaire | Mes inscriptions, mon dossard et son QR code | | POST /registrations/{id}/certificate | Propriétaire | Envoi du certificat médical (multipart) | | POST /registrations/{id}/transfer, /transfers/{id}/accept | Propriétaire, puis destinataire | Transfert de dossard | | POST /races/{id}/waitlist | Connecté | S'inscrire sur la liste d'attente | | POST /promo-codes/check | Connecté | Vérifier un code promo | | GET, POST, PATCH /volunteer/profile, GET /volunteer/shifts | Connecté | Candidature bénévole, créneaux | | GET /volunteer/group | Bénévole | Mon groupe, mes responsables, les membres, le point de rendez-vous | | GET /volunteer/tasks, PATCH /volunteer/tasks/{id} | Bénévole | Mes tâches, changer leur statut | | GET /volunteer/qr | Bénévole | Jeton de mon QR code de pointage | | POST /volunteer/help | Bénévole | Alerte « Besoin d'aide » | | GET /volunteer/certificate, GET /volunteer/points | Bénévole | Attestation PDF, points | | GET, POST, PATCH, DELETE /lead/groups/{id}/tasks | Responsable de ce groupe | Gérer les tâches du groupe | | POST /lead/groups/{id}/checkins (lot) | Responsable de ce groupe | Envoyer les scans de pointage, y compris ceux faits hors ligne | | GET /lead/groups/{id}/attendance | Responsable de ce groupe | Qui est présent, qui manque | | GET /chat/channels | Connecté | Salons accessibles, avec le nombre de non lus | | GET, POST /chat/channels/{id}/messages | Membre du salon | Lire (pagination par curseur) et envoyer | | POST /chat/channels/{id}/read | Membre du salon | Marquer comme lu | | POST /chat/messages/{id}/pin, /chat/messages/{id}/report, /chat/messages/{id}/vote, DELETE /chat/messages/{id} | Selon l'action | Épingler, signaler, voter, supprimer | | POST /broadcasting/auth | Connecté | Autorisation des canaux privés Reverb | | GET /feed | Public ou connecté | Fil d'accueil : actualités, annonce urgente active, pubs | | POST /posts/{id}/events | Connecté | Enregistrer une vue ou un clic | | POST, DELETE /devices | Connecté | Enregistrer ou supprimer un jeton push Expo | Événements temps réel (canaux privés Reverb) : chat.{channelId} (MessageSent, MessageDeleted, MessagePinned), group.{groupId} (TaskUpdated, CheckinRecorded, HelpRequested), user.{userId} (notifications dans l'app).
## 12. Multilingue, arabe de droite à gauche, sécurité et données
12.1 Langues
- Codes : fr (par défaut), ar, ary (darija en écriture arabe), en, es.
- App : i18next + react-i18next + expo-localization, un fichier JSON par langue dans src/i18n/. La langue est détectée au premier lancement et modifiable dans les réglages, puis enregistrée dans le profil.
- Backend : fichiers lang/{locale} pour les emails, les notifications et les messages d'erreur.
- Aucun texte écrit en dur dans le code : toutes les chaînes passent par les traductions.
12.2 Arabe et darija (RTL)
- Quand la langue est ar ou ary, l'app passe en droite à gauche (I18nManager.forceRTL, puis redémarrage avec expo-updates ou Updates.reloadAsync).
- Styles en propriétés logiques (marginStart et paddingEnd, jamais marginLeft). Les icônes directionnelles (flèches, retour) sont inversées.
- Police arabe lisible (exemple : IBM Plex Sans Arabic ou Cairo, via expo-font). Chiffres occidentaux (0-9).
- Tester chaque écran en arabe avant de le valider.
12.3 Sécurité
- HTTPS partout. Mots de passe hachés avec bcrypt ou argon2. Limite de requêtes sur la connexion, l'OTP, le chat et les envois de fichiers.
- Validation de toutes les entrées par des Form Requests. Contrôle des droits par des Policies (section 3).
- Fichiers sensibles (certificats médicaux, pièces jointes du chat) dans un stockage privé, accessible uniquement par des URL signées valables 10 minutes. Types autorisés : JPG, PNG, PDF et M4A.
- QR codes : jetons signés (HMAC) avec expiration, jamais d'identifiant en clair.
- Callback de paiement : vérification de la signature CMI et de l'idempotence (un même paiement n'est jamais traité deux fois).
- Secrets dans .env uniquement, jamais dans le dépôt Git.
12.4 Données personnelles
- Respecter la loi marocaine 09-08 sur la protection des données personnelles, et faire les démarches auprès de la CNDP avant le lancement. Ces points sont à confirmer avec un juriste.
- Consentements explicites et horodatés : conditions générales, traitement du certificat médical (donnée de santé), autorisation parentale, notifications marketing.
- Le compte peut être supprimé depuis l'app (obligatoire pour l'App Store et le Play Store) : anonymisation des données, en gardant les données comptables légalement obligatoires.
- Conservation : certificats médicaux supprimés 3 mois après l'édition, messages de chat 6 mois après. Ces durées sont configurables et appliquées par une tâche planifiée.
- Les enfants n'ont jamais de compte ni d'accès au chat. Leurs données sont limitées au strict nécessaire.
## 13. Structure du dépôt, conventions et tests
Un seul dépôt GitHub (monorepo) avec deux dossiers :
```

```

Backend : PHP 8.3 ou plus, dernière version stable de Laravel, PSR-12 avec Laravel Pint, analyse statique avec Larastan (niveau 6 minimum). Tests avec Pest. Seeders de démonstration : une édition, les 4 courses, 50 coureurs, 30 bénévoles, 4 groupes avec leurs responsables et leurs tâches, des salons de chat et 5 publications. Environnement local avec Laravel Sail (Docker).
Mobile : dernière version stable du SDK Expo, TypeScript en mode strict, Expo Router, TanStack Query pour les appels API, Zustand pour l'état local, react-hook-form + zod pour les formulaires, laravel-echo + pusher-js pour Reverb, expo-camera pour le scan, react-native-qrcode-svg pour afficher les QR codes, expo-image-picker et expo-document-picker pour le certificat, expo-notifications pour les push. ESLint et Prettier. Tests avec Jest et React Native Testing Library sur les écrans critiques. Builds avec EAS Build, mises à jour avec EAS Update.
Charte graphique : bleu Atlantique #0B2545, turquoise Méditerranée #13A3A8, sable #F6EFE2, orange #F4A259, corail #E4572E pour les boutons d'action. Coins arrondis, icônes simples.
Règles de travail pour Claude Code :
- Avancer module par module, dans l'ordre de la section 14. Faire un commit clair à chaque étape, et une branche plus une pull request par module.
- Chaque endpoint a au moins un test feature : cas normal, refus de droit, erreur de validation.
- Ne jamais mettre de secret dans le code. Fournir un .env.example complet.
- Tenir à jour un README.md qui explique comment lancer le backend et l'app en local.
## 14. Plan de livraison et critères d'acceptation
Le travail se fait en 9 étapes, dans cet ordre. Chaque étape se termine par une démo testée avant de passer à la suivante.
- Socle : monorepo, Laravel + Sail + Sanctum + Filament + Reverb, app Expo avec Expo Router, i18n en 5 langues avec RTL, thème, client API, CI GitHub.
- Comptes : inscription, connexion, OTP, mot de passe oublié, profil, participants (moi et mes enfants), suppression de compte.
- Courses et inscriptions : éditions, courses, prix par période, panier, réservation des places, certificat médical, autorisation parentale, codes promo.
- Paiement et dossard : PaymentGateway avec CMI et le faux paiement, reçu, attribution des dossards, écran Mon dossard avec QR code, liste d'attente, transfert.
- Bénévoles : candidature, créneaux, groupes, responsables, suggestions automatiques, écran Mon groupe, tâches.
- Pointage et terrain : QR code bénévole, scan par le responsable (avec mode hors ligne), présences, bouton Besoin d'aide, attestations PDF, points.
- Chat : salons, temps réel, pièces jointes, épinglés, messages urgents, sondages, modération.
- Publications et notifications : actualités, annonces urgentes, pubs sponsors, ciblage, programmation, push Expo, statistiques, rappels automatiques.
- Finitions : tableau de bord admin, exports, journal d'activité, contrôle de tous les écrans en arabe, performances, builds EAS de test (TestFlight et test interne Play Store).
Critères d'acceptation de la V1 :
- Un parent inscrit lui-même au semi et son enfant au 800 m en un seul paiement, et reçoit deux dossards avec QR code.
- Un paiement abandonné libère les places après 20 minutes, et une course complète propose la liste d'attente.
- Un certificat refusé par l'admin envoie une notification avec le motif, et le coureur peut en envoyer un nouveau.
- L'admin crée un groupe, nomme un responsable et ajoute 10 bénévoles. Chacun voit son groupe, son responsable et ses tâches, et seulement les siens.
- Le responsable crée une tâche : les membres reçoivent une notification push, et l'avancement s'affiche en temps réel.
- Le responsable scanne un bénévole sans réseau : le pointage est envoyé automatiquement dès que la connexion revient.
- Un bénévole du groupe A ne peut ni lire ni écrire dans le chat du groupe B (test automatique de l'API et du canal Reverb).
- Un message urgent du responsable arrive en notification push même si le salon est en sourdine.
- L'admin programme une annonce pour les seuls inscrits du 10 km, en arabe et en français : seuls eux la reçoivent, chacun dans sa langue.
- Une pub sponsor enregistre ses vues et ses clics, exportables en CSV.
- Tous les écrans s'affichent correctement en arabe (de droite à gauche), sans texte coupé ni flèche dans le mauvais sens.
- Tous les tests passent dans la CI, et un compte peut être supprimé depuis l'app.
Questions ouvertes (à régler par la Fondation) :
- Contrat commerçant CMI et identifiants de test.
- Hébergement du serveur (exemples : OVH, DigitalOcean, un hébergeur marocain) et sous-domaine, par exemple api.tangermarathon.com.
- Comptes développeur Apple (payant chaque année) et Google Play, au nom de la Fondation.
- Logo, visuels et textes officiels (conditions générales, politique de confidentialité).
- Prix, quotas, âges et plages de dossards de chaque course pour la prochaine édition.
## 15. Prompt de démarrage pour Claude Code
Marche à suivre : créer un dépôt GitHub vide, exporter ce document en Markdown et l'ajouter au dépôt sous le nom docs/cahier-des-charges.md, ouvrir Claude Code sur ce dépôt, puis coller le texte ci-dessous.
```

```

Pour les étapes suivantes, il suffit d'écrire par exemple : « Étape 1 validée. Réalise maintenant l'étape 2 (Comptes) de la section 14, en respectant le cahier des charges. »