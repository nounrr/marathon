<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // --- Bénévoles
        Schema::create('volunteer_profiles', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('edition_id')->constrained()->cascadeOnDelete();
            $table->date('birth_date')->nullable();
            $table->json('languages')->nullable();
            $table->json('skills')->nullable();
            $table->string('tshirt_size', 4)->nullable();
            $table->string('diet')->nullable();
            $table->json('emergency_contact')->nullable();
            $table->string('status', 16)->default('applied')->index();
            $table->unsignedInteger('points')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['user_id', 'edition_id']);
        });

        Schema::create('volunteer_shifts', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('edition_id')->constrained()->cascadeOnDelete();
            $table->json('name');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->timestamps();
        });

        Schema::create('volunteer_shift_user', function (Blueprint $table) {
            $table->foreignId('shift_id')->constrained('volunteer_shifts')->cascadeOnDelete();
            $table->foreignId('volunteer_profile_id')->constrained()->cascadeOnDelete();
            $table->primary(['shift_id', 'volunteer_profile_id']);
        });

        Schema::create('volunteer_groups', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('edition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shift_id')->constrained('volunteer_shifts');
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('zone')->nullable();
            $table->string('meeting_point')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->unsignedSmallInteger('required_count')->default(1);
            $table->string('color', 9)->default('#13A3A8');
            $table->json('needed_languages')->nullable();
            $table->json('needed_skills')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('volunteer_group_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('volunteer_groups')->cascadeOnDelete();
            $table->foreignId('volunteer_profile_id')->constrained()->cascadeOnDelete();
            $table->string('role', 8)->default('member');
            $table->timestamps();
            $table->unique(['group_id', 'volunteer_profile_id']);
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('group_id')->constrained('volunteer_groups')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->string('priority', 8)->default('normal');
            $table->string('status', 12)->default('todo');
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('task_assignees', function (Blueprint $table) {
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('volunteer_profile_id')->constrained()->cascadeOnDelete();
            $table->dateTime('done_at')->nullable();
            $table->primary(['task_id', 'volunteer_profile_id']);
        });

        Schema::create('checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('volunteer_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('group_id')->constrained('volunteer_groups')->cascadeOnDelete();
            $table->string('type', 3);
            $table->foreignId('scanned_by')->constrained('users');
            $table->dateTime('scanned_at');
            $table->dateTime('synced_at');
            // Identifiant créé par le téléphone : un scan hors ligne renvoyé deux fois n'est compté qu'une fois.
            $table->string('client_uuid', 64)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('help_alerts', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('volunteer_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('volunteer_groups')->nullOnDelete();
            $table->string('message')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('volunteer_certificates', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('volunteer_profile_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('hours', 6, 2);
            $table->string('file_path');
            $table->dateTime('issued_at');
            $table->timestamps();
        });

        // --- Chat
        Schema::create('chat_channels', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('type', 16)->index();
            $table->json('name');
            $table->foreignId('race_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('volunteer_groups')->cascadeOnDelete();
            $table->boolean('is_archived')->default(false);
            $table->dateTime('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('chat_channel_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('channel_id')->constrained('chat_channels')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('last_read_message_id')->nullable();
            // Sourdine choisie par l'utilisateur (notifications coupées).
            $table->dateTime('muted_until')->nullable();
            // Sourdine de modération : l'utilisateur ne peut plus écrire dans ce salon.
            $table->dateTime('blocked_until')->nullable();
            $table->timestamps();
            $table->unique(['channel_id', 'user_id']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('channel_id')->constrained('chat_channels')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->text('body')->nullable();
            $table->string('type', 8)->default('text');
            $table->string('attachment_path')->nullable();
            $table->json('meta')->nullable();
            $table->foreignId('reply_to_id')->nullable()->constrained('messages')->nullOnDelete();
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_urgent')->default(false);
            $table->foreignId('deleted_by')->nullable()->constrained('users');
            $table->dateTime('deleted_at')->nullable();
            $table->timestamps();
            $table->index(['channel_id', 'id']);
        });

        Schema::create('poll_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('option_index');
            $table->timestamps();
            $table->unique(['message_id', 'user_id']);
        });

        Schema::create('message_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reported_by')->constrained('users');
            $table->string('reason')->nullable();
            $table->string('status', 12)->default('open');
            $table->timestamps();
            $table->unique(['message_id', 'reported_by']);
        });

        Schema::create('banned_words', function (Blueprint $table) {
            $table->id();
            $table->string('word');
            $table->string('locale', 5)->nullable();
            $table->timestamps();
        });

        // --- Publications
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('type', 12)->index();
            $table->json('title');
            $table->json('body')->nullable();
            $table->string('image_path')->nullable();
            $table->string('video_url')->nullable();
            $table->string('link')->nullable();
            $table->string('promo_code')->nullable();
            $table->string('sponsor_name')->nullable();
            $table->string('placement', 8)->default('feed');
            $table->string('banner_screen', 24)->nullable();
            $table->dateTime('publish_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->boolean('send_push')->default(false);
            $table->string('status', 12)->default('draft')->index();
            $table->unsignedInteger('recipients_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('post_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->string('target_type', 12);
            $table->string('target_id')->nullable();
            $table->timestamps();
        });

        Schema::create('post_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event', 12);
            $table->timestamp('created_at')->nullable();
            $table->index(['post_id', 'event']);
        });
    }

    public function down(): void
    {
        foreach ([
            'post_events', 'post_targets', 'posts', 'banned_words', 'message_reports', 'poll_votes', 'messages',
            'chat_channel_members', 'chat_channels', 'volunteer_certificates', 'help_alerts', 'checkins',
            'task_assignees', 'tasks', 'volunteer_group_members', 'volunteer_groups', 'volunteer_shift_user',
            'volunteer_shifts', 'volunteer_profiles',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
