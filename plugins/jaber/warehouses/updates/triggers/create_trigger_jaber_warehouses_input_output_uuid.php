<?php

namespace Jaber\Warehouses\Updates\Triggers;

use Schema;
use Winter\Storm\Database\Updates\Migration;
use Winter\Storm\Support\Facades\DB;
use Config;

class CreateTriggerJaberWarehousesInputOutputUuid extends Migration
{
    public function up()
    {


        $connection = Config::get('database.default');

        if ($connection === 'mysql') {
            $this->upMysql();
        } elseif ($connection === 'pgsql') {
            $this->upPgsql();
        }
    }

    public function upMysql()
    {
        // Create function directly in the trigger definition
        DB::unprepared('CREATE TRIGGER setUuidOnOutput
                       BEFORE INSERT ON jaber_warehouses_report_outputs
                       FOR EACH ROW
                       BEGIN
                           IF NEW.uuid IS NULL THEN
                               SET NEW.uuid = UUID();
                           END IF;
                       END;
                       ');

        // Trigger for the `jaber_warehouses_report_inputs` table (BEFORE INSERT)
        DB::unprepared('CREATE TRIGGER setUuidOnInput
                       BEFORE INSERT ON jaber_warehouses_report_inputs
                       FOR EACH ROW
                       BEGIN
                           IF NEW.uuid IS NULL THEN
                               SET NEW.uuid = UUID();
                           END IF;
                       END;
                       ');
        // Trigger for the `jaber_warehouses_transfares` table (BEFORE INSERT)
        DB::unprepared('CREATE TRIGGER setUuidOnTransfares
                       BEFORE INSERT ON jaber_warehouses_transfares
                       FOR EACH ROW
                       BEGIN
                           IF NEW.uuid IS NULL THEN
                               SET NEW.uuid = UUID();
                           END IF;
                       END;
                       ');
    }

    public function upPgsql()
    {
        DB::unprepared('CREATE EXTENSION IF NOT EXISTS "uuid-ossp";');
        DB::unprepared('CREATE OR REPLACE FUNCTION set_uuid()
                    RETURNS TRIGGER AS $$
                    BEGIN
                        IF NEW.uuid IS NULL THEN
                            NEW.uuid := uuid_generate_v4();
                        END IF;
                        RETURN NEW;
                    END;
                    $$ LANGUAGE plpgsql;');
        // Trigger for the `jaber_warehouses_report_outputs` table (BEFORE INSERT)
        DB::unprepared('CREATE TRIGGER setUuidOnOutput
                BEFORE INSERT ON jaber_warehouses_report_outputs
                FOR EACH ROW EXECUTE FUNCTION set_uuid();');

        // Trigger for the `jaber_warehouses_report_inputs` table (BEFORE INSERT)
        DB::unprepared('CREATE TRIGGER setUuidOnInput
                BEFORE INSERT ON jaber_warehouses_report_inputs
                FOR EACH ROW EXECUTE FUNCTION set_uuid();');

        // Trigger for the `jaber_warehouses_transfares` table (BEFORE INSERT)
        DB::unprepared('CREATE TRIGGER setUuidOnTransfares
                BEFORE INSERT ON jaber_warehouses_transfares
                FOR EACH ROW EXECUTE FUNCTION set_uuid();');
    }

    public function down() {

        $connection = Config::get('database.default');

        if ($connection === 'mysql') {
            $this->downMysql();
        } elseif ($connection === 'pgsql') {
            $this->downPgsql();
        }
    }

    public function downMysql()
    {
        DB::unprepared('DROP TRIGGER IF EXISTS setUuidOnOutput;');
        DB::unprepared('DROP TRIGGER IF EXISTS setUuidOnInput;');
        DB::unprepared('DROP TRIGGER IF EXISTS setUuidOnTransfares;');
    }

    public function downPgsql()
    {

        DB::unprepared('DROP TRIGGER IF EXISTS setUuidOnInputOutput ON jaber_warehouses_report_outputs CASCADE;');
        DB::unprepared('DROP TRIGGER IF EXISTS setUuidOnInputOutput ON jaber_warehouses_report_inputs CASCADE;');
        DB::unprepared('DROP TRIGGER IF EXISTS setUuidOnTransfares ON jaber_warehouses_transfares CASCADE;');
        DB::unprepared('DROP FUNCTION IF EXISTS set_uuid() CASCADE;');
    }
}
