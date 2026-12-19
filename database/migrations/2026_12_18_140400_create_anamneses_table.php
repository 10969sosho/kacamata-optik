<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DETAILS = ['purpose' => 'purpose', 'glasses_usage' => 'glasses_type', 'lifestyle' => 'lifestyle_type', 'health_history' => 'health_history'];

    public function up(): void
    {
        Schema::create('anamneses', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->date('input_date')->index();
            $table->foreignId('input_by')->constrained('users');
            foreach (['store', 'customer', 'refractionist', 'product'] as $relation) {
                $table->foreignId($relation.'_id')->constrained();
            }
            $table->index(['store_id', 'input_date']);
            $table->text('discomfort')->nullable();
            foreach (['prev', 'final'] as $stage) {
                foreach (['r', 'l'] as $eye) {
                    foreach (['sph', 'cyl', 'axis', 'add'] as $field) {
                        $table->decimal("{$stage}_{$eye}_{$field}", 6, 2)->nullable();
                    }
                }
                $table->string($stage.'_pd', 32)->nullable();
            }
            foreach (['previous_lens_type', 'usage_duration', 'prescription_type', 'frame'] as $field) {
                $table->string($field)->nullable();
            }
            foreach (['price_frame', 'price_lens', 'total_price'] as $field) {
                $table->decimal($field, 16, 2);
            }
            $table->longText('customer_signature')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        foreach (self::DETAILS as $group => $column) {
            Schema::create('anamnesis_'.$group, function (Blueprint $table) use ($column): void {
                $table->id();
                $table->foreignId('anamnesis_id')->constrained('anamneses')->cascadeOnDelete();
                $table->string($column, 64);
                $table->unique(['anamnesis_id', $column], 'unique_'.$column);
            });
        }
        Schema::create('anamnesis_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('anamnesis_id')->constrained('anamneses')->cascadeOnDelete();
            $table->string('file_name');
            $table->string('file_path');
            $table->string('file_type');
            $table->timestamp('upload_date')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anamnesis_attachments');
        foreach (array_keys(self::DETAILS) as $group) {
            Schema::dropIfExists('anamnesis_'.$group);
        }
        Schema::dropIfExists('anamneses');
    }
};
