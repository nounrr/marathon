<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('races', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('is_kids');
        });
        Schema::table('editions', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('venue');
        });
    }

    public function down(): void
    {
        Schema::table('races', fn (Blueprint $table) => $table->dropColumn('image_path'));
        Schema::table('editions', fn (Blueprint $table) => $table->dropColumn('image_path'));
    }
};
