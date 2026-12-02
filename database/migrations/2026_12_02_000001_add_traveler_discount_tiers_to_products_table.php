<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'discount_percent_2_3')) {
                $table->unsignedTinyInteger('discount_percent_2_3')->default(0);
            }
            if (! Schema::hasColumn('products', 'discount_percent_4_plus')) {
                $table->unsignedTinyInteger('discount_percent_4_plus')->default(0);
            }
        });
    }

    public function down(): void
    {
        $columns = array_values(array_filter(
            ['discount_percent_2_3', 'discount_percent_4_plus'],
            fn (string $column) => Schema::hasColumn('products', $column)
        ));

        if ($columns !== []) {
            Schema::table('products', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
