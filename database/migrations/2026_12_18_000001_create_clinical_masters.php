<?php

use App\Services\ImportLegacyProducts;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table): void {
            $table->string('email', 100)->nullable();
        });
        foreach (['ESY001' => 'EYESEEYOU TUKAD BARITO DENPASAR', 'ESY002' => 'EYESEEYOU DEWI SRI KUTA'] as $code => $name) {
            if (! DB::table('stores')->where('code', $code)->exists()) {
                DB::table('stores')->insert(compact('code', 'name') + ['created_at' => now(), 'updated_at' => now()]);
            }
        }
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('legacy_key')->nullable()->unique();
            $table->string('name');
            $table->string('category')->index();
            $table->string('brand')->nullable();
            $table->string('type')->nullable();
            $table->decimal('price', 14, 2);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('refractionists', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->foreignId('store_id')->constrained();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        (new ImportLegacyProducts)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('refractionists');
        Schema::dropIfExists('products');
        Schema::table('stores', function (Blueprint $table): void {
            $table->dropColumn('email');
        });
    }
};
