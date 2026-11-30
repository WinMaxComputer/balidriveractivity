<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('destinations', 'meta_description')) {
            Schema::table('destinations', function (Blueprint $table) {
                $table->string('meta_description', 160)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('destinations', 'meta_description')) {
            Schema::table('destinations', function (Blueprint $table) {
                $table->dropColumn('meta_description');
            });
        }
    }
};
