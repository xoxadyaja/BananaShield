<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cases', function (Blueprint $table) {
            $table->text('owner_recommendation')->nullable();
            $table->timestamp('owner_recommendation_updated_at')->nullable();
            $table->foreignId('owner_recommendation_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_recommendation_by');
            $table->dropColumn(['owner_recommendation', 'owner_recommendation_updated_at']);
        });
    }
};
