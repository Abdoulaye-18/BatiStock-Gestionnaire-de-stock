<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::table('users', function (Blueprint $t) {
        $t->boolean('doit_changer_mot_de_passe')->default(false)->after('actif');
    });
}

public function down(): void
{
    Schema::table('users', function (Blueprint $t) {
        $t->dropColumn('doit_changer_mot_de_passe');
    });
}
};
