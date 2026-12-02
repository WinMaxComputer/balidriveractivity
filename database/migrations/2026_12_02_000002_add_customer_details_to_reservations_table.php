<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->string('guest_phone', 30)->nullable()->after('guest_email');
            $table->string('nationality', 100)->nullable()->after('guest_name');
            $table->string('pickup_location', 255)->nullable()->after('adult');
            $table->text('customer_notes')->nullable()->after('pickup_location');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn(['guest_phone', 'nationality', 'pickup_location', 'customer_notes']);
        });
    }
};
