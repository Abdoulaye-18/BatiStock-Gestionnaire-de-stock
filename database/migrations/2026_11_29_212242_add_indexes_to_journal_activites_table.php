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
    Schema::table('journal_activites', function (Blueprint $t) {
        $t->index('created_at');
        $t->index('action');
    });
}

public function down(): void
{
    Schema::table('journal_activites', function (Blueprint $t) {
        $t->dropIndex(['created_at']);
        $t->dropIndex(['action']);
    });
}
};
