<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (config('app.business_keys')) {
            $relations = DB::select("SELECT TABLE_NAME, COLUMN_NAME, CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=database() AND REFERENCED_TABLE_NAME='USER' AND REFERENCED_COLUMN_NAME='USER_ID'");
            foreach ($relations as $relation) {
                $table = $relation->TABLE_NAME;
                $column = $relation->COLUMN_NAME;
                $name = $relation->CONSTRAINT_NAME;
                DB::statement("ALTER TABLE `$table` DROP FOREIGN KEY `$name`, ADD CONSTRAINT `cascade_{$table}_{$column}` FOREIGN KEY (`$column`) REFERENCES `USER` (USER_ID) ON UPDATE CASCADE");
            }
        } else {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('user_id', 32)->nullable()->unique();
            });
        }
        DB::transaction(function (): void {
            $key = config('app.business_keys') ? 'user_id' : 'id';
            $counts = [];
            foreach (DB::table('users')->where('role', 'staff')->orderBy('created_at')->orderBy($key)->get() as $person) {
                $year = substr($person->created_at ?? now()->toDateString(), 2, 2);
                $counts[$year] = ($counts[$year] ?? 0) + 1;
                $data = ['user_id' => sprintf('ESY-SP-%s-%03d', $year, $counts[$year])];
                if (in_array($person->email, ['denpasar@example.test', 'kuta@example.test'], true) && str_starts_with($person->name, 'Demo Sales ')) {
                    $data['name'] = str_replace('Demo Sales ', 'Demo Sales Person ', $person->name);
                }
                DB::table('users')->where($key, $person->$key)->update($data);
            }
        });
    }

    public function down(): void
    {
        if (config('app.business_keys')) {
            throw new RuntimeException('Restore the pre-migration backup to recover original user keys.');
        }
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['user_id']);
            $table->dropColumn('user_id');
        });
    }
};
