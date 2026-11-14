<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('editions', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->json('name');
            $table->unsignedSmallInteger('year');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('venue')->nullable();
            $table->string('timezone')->default('Africa/Casablanca');
            $table->boolean('is_current')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('races', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('edition_id')->constrained()->cascadeOnDelete();
            $table->json('name');
            $table->string('slug');
            $table->unsignedInteger('distance_m');
            $table->dateTime('starts_at');
            $table->unsignedTinyInteger('min_age')->default(0);
            $table->unsignedTinyInteger('max_age')->nullable();
            $table->unsignedInteger('capacity');
            $table->unsignedInteger('bib_from');
            $table->unsignedInteger('bib_to');
            $table->dateTime('registration_opens_at');
            $table->dateTime('registration_closes_at');
            $table->boolean('is_kids')->default(false);
            $table->boolean('requires_certificate')->default(true);
            $table->json('options')->nullable();
            $table->unsignedInteger('transfer_fee_cents')->default(0);
            $table->dateTime('transfer_deadline_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['edition_id', 'slug']);
        });

        Schema::create('race_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('race_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->unsignedInteger('amount_cents');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->timestamps();
        });

        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('type', 16);
            $table->unsignedInteger('value');
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->json('race_ids')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // Table volontairement générique : elle accueillera les inscriptions de groupe en V2.
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('user_id')->constrained();
            $table->string('kind', 24)->default('registration');
            $table->unsignedInteger('total_cents');
            $table->unsignedInteger('discount_cents')->default(0);
            $table->foreignId('promo_code_id')->nullable()->constrained();
            $table->string('status', 24)->index();
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('terms_accepted_at')->nullable();
            $table->string('receipt_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('transfers', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->unsignedBigInteger('registration_id')->index();
            $table->foreignId('from_participant_id')->constrained('participants');
            $table->foreignId('from_user_id')->constrained('users');
            $table->string('to_email');
            $table->foreignId('to_user_id')->nullable()->constrained('users');
            $table->foreignId('order_id')->nullable()->constrained();
            $table->string('status', 24)->default('pending');
            $table->unsignedInteger('fee_cents')->default(0);
            $table->timestamps();
        });

        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('order_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('race_id')->constrained();
            $table->foreignId('participant_id')->constrained();
            $table->foreignId('transfer_id')->nullable()->constrained();
            $table->string('status', 24)->index();
            $table->unsignedInteger('price_cents')->default(0);
            $table->unsignedInteger('bib_number')->nullable();
            $table->string('start_wave', 4)->nullable();
            $table->string('target_time', 8)->nullable();
            $table->string('tshirt_size', 4)->nullable();
            $table->json('options')->nullable();
            $table->dateTime('parental_consent_at')->nullable();
            $table->string('parental_consent_name')->nullable();
            $table->dateTime('kit_collected_at')->nullable();
            $table->foreignId('kit_collected_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['race_id', 'bib_number']);
        });

        Schema::create('medical_certificates', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('registration_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('file_path')->nullable();
            $table->string('status', 16);
            $table->dateTime('consent_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->dateTime('reviewed_at')->nullable();
            $table->string('reject_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('order_id')->constrained();
            $table->string('gateway', 16);
            $table->unsignedInteger('amount_cents');
            $table->string('status', 16)->index();
            $table->string('gateway_ref')->nullable();
            $table->json('payload')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('refunded_at')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('waitlist_entries', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('race_id')->constrained()->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->unsignedInteger('position');
            $table->dateTime('notified_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->string('status', 16)->default('waiting');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['waitlist_entries', 'payments', 'medical_certificates', 'registrations', 'transfers', 'orders', 'promo_codes', 'race_prices', 'races', 'editions'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
