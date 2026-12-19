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
        Schema::table('anamneses', function (Blueprint $table): void {
            foreach (['prev', 'final'] as $stage) {
                $table->string($stage.'_add_pd', 32)->nullable();
                foreach (['r', 'l'] as $eye) {
                    $table->decimal($stage.'_'.$eye.'_add_cyl', 6, 2)->nullable();
                    $table->unsignedSmallInteger($stage.'_'.$eye.'_add_axis')->nullable();
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('anamneses', function (Blueprint $table): void {
            foreach (['prev', 'final'] as $stage) {
                $table->dropColumn([$stage.'_add_pd', $stage.'_r_add_cyl', $stage.'_r_add_axis', $stage.'_l_add_cyl', $stage.'_l_add_axis']);
            }
        });
    }
};
