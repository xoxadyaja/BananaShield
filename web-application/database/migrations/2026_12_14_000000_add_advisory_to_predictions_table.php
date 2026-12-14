<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('predictions', 'advisory_id')) {
            Schema::table('predictions', function (Blueprint $table) {
                $table->foreignId('advisory_id')->nullable()->after('model_version_id')->constrained('advisories')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('predictions', 'advisory_id')) {
            Schema::table('predictions', function (Blueprint $table) {
                $table->dropConstrainedForeignId('advisory_id');
            });
        }
    }
};
