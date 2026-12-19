<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const KEYS = [
        'OUTLET' => ['stores', 'OUTLET_ID'],
        'USER' => ['users', 'USER_ID'],
        'CUSTOMER' => ['customers', 'CUSTOMER_ID'],
        'PRODUCT' => ['products', 'PRODUCT_ID'],
        'REFRACTIONIST' => ['refractionists', 'REFRACTIONIST_ID'],
        'ANAMNESIS' => ['anamneses', 'ANAMNESIS_ID'],
        'ANAMNESIS_ATTACHMENT' => ['anamnesis_attachments', 'ATTACHMENT_ID'],
        'ANAMNESIS_PURPOSE' => ['anamnesis_purpose', 'ANAMNESIS_ID,PURPOSE'],
        'ANAMNESIS_GLASSES_USAGE' => ['anamnesis_glasses_usage', 'ANAMNESIS_ID,GLASSES_TYPE'],
        'ANAMNESIS_LIFESTYLE' => ['anamnesis_lifestyle', 'ANAMNESIS_ID,LIFESTYLE_TYPE'],
        'ANAMNESIS_HEALTH_HISTORY' => ['anamnesis_health_history', 'ANAMNESIS_ID,HEALTH_HISTORY'],
    ];

    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) || DB::scalar('select @@lower_case_table_names') != 0) {
            return;
        }
        $views = [];
        foreach (self::KEYS as $table => [$view,$key]) {
            $views[$table] = Schema::getColumnListing($view);
            DB::statement("DROP VIEW `$view`");
            foreach (['INSERT', 'UPDATE'] as $event) {
                DB::statement("DROP TRIGGER IF EXISTS `sync_{$table}_{$event}`");
            }
        }
        DB::statement('ALTER TABLE `USER` ADD USER_ID CHAR(32) FIRST');
        DB::statement("UPDATE `USER` SET USER_ID=CONCAT('ESY-U-',LPAD(id,GREATEST(6,LENGTH(id)), '0'))");
        DB::statement('ALTER TABLE ANAMNESIS_ATTACHMENT ADD ATTACHMENT_ID CHAR(32) FIRST');
        DB::statement("UPDATE ANAMNESIS_ATTACHMENT SET ATTACHMENT_ID=CONCAT('ESY-A-',id)");
        foreach (DB::select("SELECT TABLE_NAME, CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=database() AND REFERENCED_COLUMN_NAME='id'") as $fk) {
            if (isset(self::KEYS[$fk->TABLE_NAME]) || $fk->TABLE_NAME === 'transactions') {
                DB::statement("ALTER TABLE `{$fk->TABLE_NAME}` DROP FOREIGN KEY `{$fk->CONSTRAINT_NAME}`");
            }
        }
        foreach (['CUSTOMER', 'ANAMNESIS'] as $table) {
            DB::statement("UPDATE $table t JOIN `USER` u ON u.id=t.internal_input_by SET t.INPUT_BY=u.USER_ID");
        }
        DB::statement('ALTER TABLE CUSTOMER MODIFY USER_ID CHAR(32)');
        DB::statement('UPDATE CUSTOMER c JOIN `USER` u ON c.USER_ID=u.id SET c.USER_ID=u.USER_ID');
        DB::statement('ALTER TABLE transactions MODIFY customer_id CHAR(18)');
        DB::statement('UPDATE transactions t JOIN CUSTOMER c ON t.customer_id=c.id SET t.customer_id=c.CUSTOMER_ID');
        foreach (self::KEYS as $table => [$view,$key]) {
            $changes = ['DROP PRIMARY KEY', 'DROP COLUMN id'];
            foreach (Schema::getColumnListing($table) as $column) {
                if (str_starts_with($column, 'internal_')) {
                    $changes[] = "DROP COLUMN `$column`";
                }
            }
            if (str_contains($key, ',')) {
                $changes[] = 'DROP INDEX unique_'.strtolower(explode(',', $key)[1]);
            }
            $changes[] = "ADD PRIMARY KEY ($key)";
            DB::statement("ALTER TABLE `$table` ".implode(',', $changes));
            $aliases = match ($table) {
                'OUTLET' => ['code' => 'OUTLET_ID', 'name' => 'OUTLET_NAME', 'phone' => 'OUTLET_PHONE', 'email' => 'OUTLET_EMAIL', 'address' => 'OUTLET_ADDRESS'],
                'CUSTOMER' => ['member_id' => 'CUSTOMER_ID', 'name' => 'CUSTOMER_FULLNAME', 'registered_at' => 'INPUT_DATE', 'gender' => 'SEX', 'birth_date' => 'DOB', 'status' => 'STATUS_CUSTOMER'],
                'PRODUCT' => ['code' => 'PRODUCT_ID', 'name' => 'PRODUCT_NAME', 'is_active' => 'STATUS'],
                'REFRACTIONIST' => ['code' => 'REFRACTIONIST_ID', 'name' => 'REFRACTIONIST_NAME', 'is_active' => 'STATUS'],
                'ANAMNESIS' => ['code' => 'ANAMNESIS_ID'],
                default => [],
            };
            $aliases['store_id'] = 'OUTLET_ID';
            $projection = [];
            foreach (array_diff($views[$table], ['id']) as $field) {
                $physical = $aliases[$field] ?? strtoupper($field);
                $projection[] = "`$physical` AS `$field`";
            }
            if (in_array($table, ['USER', 'ANAMNESIS_ATTACHMENT'], true)) {
                $projection[] = $key.' AS '.strtolower($key);
            }
            DB::statement("CREATE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW `$view` AS SELECT ".implode(',', $projection)." FROM `$table`");
        }
        foreach (['ANAMNESIS', 'CUSTOMER'] as $table) {
            DB::statement("ALTER TABLE $table ADD FOREIGN KEY (INPUT_BY) REFERENCES `USER`(USER_ID)");
        }
        DB::statement('ALTER TABLE CUSTOMER ADD FOREIGN KEY (USER_ID) REFERENCES `USER`(USER_ID)');
        DB::statement('ALTER TABLE transactions ADD FOREIGN KEY (customer_id) REFERENCES CUSTOMER(CUSTOMER_ID)');
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) && DB::scalar('select @@lower_case_table_names') == 0) {
            throw new RuntimeException('Restore the pre-migration database backup to recover numeric keys.');
        }
    }
};
