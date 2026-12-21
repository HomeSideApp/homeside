<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recipe_collections', function (Blueprint $table): void {
            $table->string('icon')->nullable()->after('path');
            $table->string('cover_image')->nullable()->after('icon');
        });
    }

    public function down(): void
    {
        Schema::table('recipe_collections', function (Blueprint $table): void {
            $table->dropColumn(['icon', 'cover_image']);
        });
    }
};
