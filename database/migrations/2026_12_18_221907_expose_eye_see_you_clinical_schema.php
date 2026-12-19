<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Laravel writes through single-table views. Legacy foreign keys retain their numeric targets. */
    private const TABLES = [
        'stores' => ['OUTLET', ['code' => 'OUTLET_ID', 'name' => 'OUTLET_NAME', 'phone' => 'OUTLET_PHONE', 'email' => 'OUTLET_EMAIL', 'address' => 'OUTLET_ADDRESS'], []],
        'users' => ['USER', [], ['store_id' => 'OUTLET']],
        'customers' => ['CUSTOMER', ['input_by' => 'internal_input_by', 'member_id' => 'CUSTOMER_ID', 'name' => 'CUSTOMER_FULLNAME', 'registered_at' => 'INPUT_DATE', 'gender' => 'SEX', 'birth_date' => 'DOB', 'status' => 'STATUS_CUSTOMER'], ['store_id' => 'OUTLET']],
        'products' => ['PRODUCT', ['code' => 'PRODUCT_ID', 'name' => 'PRODUCT_NAME', 'is_active' => 'STATUS'], []],
        'refractionists' => ['REFRACTIONIST', ['code' => 'REFRACTIONIST_ID', 'name' => 'REFRACTIONIST_NAME', 'is_active' => 'STATUS'], ['store_id' => 'OUTLET']],
        'anamneses' => ['ANAMNESIS', ['input_by' => 'internal_input_by', 'code' => 'ANAMNESIS_ID'], ['store_id' => 'OUTLET', 'customer_id' => 'CUSTOMER', 'refractionist_id' => 'REFRACTIONIST', 'product_id' => 'PRODUCT']],
        'anamnesis_purpose' => ['ANAMNESIS_PURPOSE', [], ['anamnesis_id' => 'ANAMNESIS']],
        'anamnesis_glasses_usage' => ['ANAMNESIS_GLASSES_USAGE', [], ['anamnesis_id' => 'ANAMNESIS']],
        'anamnesis_lifestyle' => ['ANAMNESIS_LIFESTYLE', [], ['anamnesis_id' => 'ANAMNESIS']],
        'anamnesis_health_history' => ['ANAMNESIS_HEALTH_HISTORY', [], ['anamnesis_id' => 'ANAMNESIS']],
        'anamnesis_attachments' => ['ANAMNESIS_ATTACHMENT', [], ['anamnesis_id' => 'ANAMNESIS']],
    ];

    private const TYPES = [
        'OUTLET' => ['OUTLET_ID' => 'CHAR(10) NOT NULL', 'OUTLET_NAME' => 'CHAR(50) NOT NULL', 'OUTLET_ADDRESS' => 'CHAR(200)', 'OUTLET_EMAIL' => 'CHAR(100)', 'OUTLET_PHONE' => 'CHAR(50)'],
        'CUSTOMER' => ['CUSTOMER_ID' => 'CHAR(18) NOT NULL', 'CUSTOMER_FULLNAME' => 'CHAR(100) NOT NULL', 'ADDRESS' => 'CHAR(200)', 'PHONE' => 'CHAR(50)', 'EMAIL' => 'CHAR(100)', 'SEX' => 'CHAR(10)', 'STATUS_CUSTOMER' => "CHAR(50) DEFAULT 'active'"],
        'REFRACTIONIST' => ['REFRACTIONIST_ID' => 'CHAR(20) NOT NULL'],
        'ANAMNESIS' => ['ANAMNESIS_ID' => 'CHAR(20) NOT NULL'],
    ];

    private function supported(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) && (int) DB::scalar('select @@lower_case_table_names') === 0;
    }

    public function up(): void
    {
        if (! $this->supported()) {
            return;
        }
        foreach (self::TABLES as $source => [$table,$names,$parents]) {
            $columns = Schema::getColumnListing($source);
            DB::statement("RENAME TABLE `$source` TO `$table`");
            $projection = [];
            foreach ($columns as $column) {
                $physical = $column === 'id' ? 'id' : ($names[$column] ?? (isset($parents[$column]) ? 'internal_'.$column : strtoupper($column)));
                if ($physical !== $column) {
                    DB::statement("ALTER TABLE `$table` RENAME COLUMN `$column` TO `$physical`");
                }
                $projection[] = "`$physical` AS `$column`";
            }
            foreach (self::TYPES[$table] ?? [] as $field => $type) {
                DB::statement("ALTER TABLE `$table` MODIFY `$field` $type");
            }
            if ($table === 'OUTLET') {
                DB::statement('ALTER TABLE OUTLET ADD OULET_NAME CHAR(50) GENERATED ALWAYS AS (OUTLET_NAME) VIRTUAL');
            }
            $assignments = [];
            if (isset($names['input_by'])) {
                DB::statement("ALTER TABLE `$table` ADD INPUT_BY CHAR(50)");
                DB::statement("UPDATE `$table` t JOIN `USER` u ON u.id=t.internal_input_by SET t.INPUT_BY=LEFT(u.name,50)");
                $assignments[] = 'NEW.INPUT_BY=(SELECT LEFT(name,50) FROM `USER` WHERE id=NEW.internal_input_by)';
            }
            foreach ($parents as $column => $parent) {
                $key = $parent.'_ID';
                $internal = 'internal_'.$column;
                $type = DB::scalar('select COLUMN_TYPE from information_schema.COLUMNS where TABLE_SCHEMA=database() and TABLE_NAME=? and COLUMN_NAME=?', [$parent, $key]);
                DB::statement("ALTER TABLE `$table` ADD `$key` $type NULL, ADD FOREIGN KEY (`$key`) REFERENCES `$parent` (`$key`) ON UPDATE CASCADE");
                DB::statement("UPDATE `$table` t JOIN `$parent` p ON p.id=t.`$internal` SET t.`$key`=p.`$key`");
                $assignments[] = "NEW.`$key`=(SELECT `$key` FROM `$parent` WHERE id=NEW.`$internal`)";
            }
            if ($assignments) {
                foreach (['INSERT', 'UPDATE'] as $event) {
                    DB::unprepared("CREATE TRIGGER `sync_{$table}_{$event}` BEFORE $event ON `$table` FOR EACH ROW SET ".implode(',', $assignments));
                }
            }
            DB::statement("CREATE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW `$source` AS SELECT ".implode(',', $projection)." FROM `$table`");
        }
    }

    public function down(): void
    {
        if (! $this->supported()) {
            return;
        }
        foreach (array_reverse(self::TABLES, true) as $source => [$table,$names,$parents]) {
            DB::statement("DROP VIEW `$source`");
            foreach (['INSERT', 'UPDATE'] as $event) {
                DB::statement("DROP TRIGGER IF EXISTS `sync_{$table}_{$event}`");
            }
            foreach ($parents as $column => $parent) {
                $key = $parent.'_ID';
                $constraint = DB::scalar('select CONSTRAINT_NAME from information_schema.KEY_COLUMN_USAGE where TABLE_SCHEMA=database() and TABLE_NAME=? and COLUMN_NAME=? and REFERENCED_TABLE_NAME=?', [$table, $key, $parent]);
                DB::statement("ALTER TABLE `$table` DROP FOREIGN KEY `$constraint`, DROP COLUMN `$key`");
                $names[$column] = 'internal_'.$column;
            }
            if ($table === 'OUTLET') {
                DB::statement('ALTER TABLE OUTLET DROP COLUMN OULET_NAME');
            }
            if (isset($names['input_by'])) {
                DB::statement("ALTER TABLE `$table` DROP COLUMN INPUT_BY");
            }
            foreach (Schema::getColumnListing($table) as $field) {
                if (! in_array($field, $names, true) && $field !== strtolower($field)) {
                    $names[strtolower($field)] = $field;
                }
            }
            foreach ($names as $column => $physical) {
                DB::statement("ALTER TABLE `$table` RENAME COLUMN `$physical` TO `$column`");
            }
            DB::statement("RENAME TABLE `$table` TO `$source`");
        }
    }
};
