<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un livreur peut avoir un compte (connexion à l'application mobile)
        Schema::table('livreurs', function (Blueprint $t) {
            $t->foreignId('user_id')->nullable()->unique()->after('id')->constrained('users')->nullOnDelete();
        });

        // Étapes réelles d'une livraison : chargement, départ, fin, retour en stock
        Schema::table('livraisons', function (Blueprint $t) {
            $t->dateTime('chargee_le')->nullable();
            $t->foreignId('chargee_par')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('demarree_le')->nullable();
            $t->dateTime('terminee_le')->nullable();
            $t->dateTime('retour_stock_le')->nullable();
            $t->string('receptionnaire')->nullable();
            $t->string('preuve_photo')->nullable();
        });

        // Évite les doublons quand l'application renvoie une action après une coupure réseau
        Schema::create('operations_livreur', function (Blueprint $t) {
            $t->uuid('uuid')->primary();
            $t->foreignId('livraison_id')->constrained('livraisons')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('action');
            $t->timestamps();
        });

        // Jetons de l'application mobile (Sanctum 4 ne charge plus sa migration automatiquement)
        if (! Schema::hasTable('personal_access_tokens')) {
            Schema::create('personal_access_tokens', function (Blueprint $table) {
                $table->id();
                $table->morphs('tokenable');
                $table->text('name');
                $table->string('token', 64)->unique();
                $table->text('abilities')->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('expires_at')->nullable()->index();
                $table->timestamps();
            });
        }

        if (! DB::table('roles')->where('code', 'livreur')->exists()) {
            DB::table('roles')->insert([
                'code' => 'livreur',
                'nom' => 'Livreur',
                'description' => 'Effectue les livraisons qui lui sont affectées',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('operations_livreur');

        Schema::table('livraisons', function (Blueprint $t) {
            $t->dropConstrainedForeignId('chargee_par');
            $t->dropColumn(['chargee_le', 'demarree_le', 'terminee_le', 'retour_stock_le', 'receptionnaire', 'preuve_photo']);
        });

        Schema::table('livreurs', function (Blueprint $t) {
            $t->dropConstrainedForeignId('user_id');
        });

        DB::table('roles')->where('code', 'livreur')->delete();
    }
};