<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('organization_faqs', function (Blueprint $table) {
            $table->text('response_guidance')->nullable()->after('follow_up');
        });
    }
    public function down(): void
    {
        Schema::table('organization_faqs', function (Blueprint $table) {
            $table->dropColumn('response_guidance');
        });
    }
};
