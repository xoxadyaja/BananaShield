<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('preferred_image_source', 20)->default('ask')->after('text_size');
            $table->json('notification_preferences')->nullable()->after('preferred_image_source');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['preferred_image_source', 'notification_preferences']);
        });
    }
};
