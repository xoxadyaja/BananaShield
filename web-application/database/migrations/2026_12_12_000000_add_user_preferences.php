<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('preferred_language', 10)->default('en');
            $table->foreignId('default_farm_profile_id')->nullable()->constrained('farm_profiles')->nullOnDelete();
            $table->string('text_size', 20)->default('standard');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('default_farm_profile_id');
            $table->dropColumn(['preferred_language', 'text_size']);
        });
    }
};
