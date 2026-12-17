<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shopping_lists', function (Blueprint $table): void {
            $table->string('description')->nullable()->after('name');
            $table->string('icon')->nullable()->after('description');
            $table->string('cover_image')->nullable()->after('icon');
        });
    }

    public function down(): void
    {
        Schema::table('shopping_lists', function (Blueprint $table): void {
            $table->dropColumn(['description', 'icon', 'cover_image']);
        });
    }
};
