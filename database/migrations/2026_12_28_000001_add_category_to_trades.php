<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A key of Trade::CATEGORIES. DatabaseSeeder sets the right one for every trade.
        Schema::table('trades', function (Blueprint $table) {
            $table->string('category', 16)->default('build')->index();
        });
    }

    public function down(): void
    {
        Schema::table('trades', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropColumn('category');
        });
    }
};
