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
    Schema::create('vehicules', function (Blueprint $t) {
        $t->id();
        $t->string('immatriculation')->unique();
        $t->string('type');
        $t->unsignedInteger('capacite_kg')->nullable();
        $t->boolean('disponible')->default(true);
        $t->timestamps();
    });

    Schema::table('livraisons', function (Blueprint $t) {
        $t->foreignId('vehicule_id')->nullable()->after('livreur_id')->constrained('vehicules');
    });
}

public function down(): void
{
    Schema::table('livraisons', function (Blueprint $t) {
        $t->dropConstrainedForeignId('vehicule_id');
    });
    Schema::dropIfExists('vehicules');
}
};
