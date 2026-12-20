<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('users', fn (Blueprint $table) => $table->enum('role', ['admin', 'staff', 'supervisor', 'customer'])->default('staff')->change());
        }
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $table = config('app.business_keys') ? 'USER' : 'users';
            DB::statement("ALTER TABLE `$table` MODIFY COLUMN `role` ENUM('admin','staff','supervisor','customer') NOT NULL DEFAULT 'staff'");
        }
    }

    public function down(): void
    {
        if (DB::table('users')->where('role', 'supervisor')->exists()) {
            throw new RuntimeException('Supervisor accounts must be reassigned before rollback.');
        }
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $table = config('app.business_keys') ? 'USER' : 'users';
            DB::statement("ALTER TABLE `$table` MODIFY COLUMN `role` ENUM('admin','staff','customer') NOT NULL DEFAULT 'staff'");
        }
    }
};
