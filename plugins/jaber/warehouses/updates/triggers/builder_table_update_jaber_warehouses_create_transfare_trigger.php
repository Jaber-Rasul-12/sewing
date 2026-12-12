<?php

namespace Jaber\Warehouses\Updates\Triggers;

use Schema;
use Winter\Storm\Database\Updates\Migration;
use Winter\Storm\Support\Facades\DB;
use Config;

class BuilderTableUpdateJaberWarehousesCreateTransfareTrigger extends Migration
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

    public function down()
    {
        $connection = Config::get('database.default');

        if ($connection === 'mysql') {
            $this->downMysql();
        } elseif ($connection === 'pgsql') {
            $this->downPgsql();
        }
    }

   public function upMysql()
{
    DB::unprepared('CREATE TRIGGER after_transfare_insert
        AFTER INSERT ON jaber_warehouses_transfares
        FOR EACH ROW
        BEGIN
            DECLARE from_warehouse_level VARCHAR(255);
            DECLARE to_warehouse_level VARCHAR(255);
            DECLARE new_card_product_id INT;
            DECLARE new_category_id INT;
            DECLARE new_product_id INT;
            DECLARE v_report_output_id INT;
            DECLARE v_report_input_id INT;
            DECLARE price_setting BOOLEAN;
            DECLARE new_price DOUBLE PRECISION;

            -- مستوى المخزن المُرسِل
            SELECT level INTO from_warehouse_level
            FROM jaber_warehouses_warehouses
            WHERE id = NEW.from_warehouse_id;

            -- إنشاء تقرير الإخراج
            INSERT INTO jaber_warehouses_report_outputs
                (user_id, name, uuid, level, created_at, updated_at, warehouse_id)
            VALUES
                (NEW.user_id, CONCAT(\'Report Output for Transfare \', NEW.id), UUID(), from_warehouse_level, NOW(), NOW(), NEW.from_warehouse_id);
            SET v_report_output_id = LAST_INSERT_ID();

            -- مستوى المخزن المُستقبِل
            SELECT level INTO to_warehouse_level
            FROM jaber_warehouses_warehouses
            WHERE id = NEW.to_warehouse_id;

            -- إنشاء تقرير الإدخال
            INSERT INTO jaber_warehouses_report_inputs
                (user_id, name, level, uuid, created_at, updated_at, warehouse_id)
            VALUES
                (NEW.user_id, CONCAT(\'Report Input for Transfare \', NEW.id), to_warehouse_level, UUID(), NOW(), NOW(), NEW.to_warehouse_id);
            SET v_report_input_id = LAST_INSERT_ID();

            -- قراءة إعداد السعر بشكل آمن (يدعم 1 / true / "true") — متوافق مع MariaDB و MySQL
            SELECT CASE
                WHEN JSON_UNQUOTE(JSON_EXTRACT(value, \'$.price\')) IN (\'1\', \'true\') THEN TRUE
                ELSE FALSE
            END
            INTO price_setting
            FROM system_settings
            WHERE item = \'jaber_warehouses_settings\'
            LIMIT 1;

            IF price_setting THEN
                SELECT price INTO new_price
                FROM jaber_warehouses_units_card_products
                WHERE card_product_id = NEW.card_product_id
                  AND unit_id = NEW.unit_id
                LIMIT 1;

                SET new_price = new_price * NEW.quantity;

                INSERT INTO jaber_warehouses_output_details
                    (price, report_output_id, user_id, warehouse_id, card_product_id, unit_id, quantity, created_at, updated_at, zone_id)
                VALUES
                    (new_price, v_report_output_id, NEW.user_id, NEW.from_warehouse_id, NEW.card_product_id, NEW.unit_id, NEW.quantity, NOW(), NOW(), NEW.from_zone_id);
            ELSE
                INSERT INTO jaber_warehouses_output_details
                    (report_output_id, user_id, warehouse_id, card_product_id, unit_id, quantity, created_at, updated_at, zone_id)
                VALUES
                    (v_report_output_id, NEW.user_id, NEW.from_warehouse_id, NEW.card_product_id, NEW.unit_id, NEW.quantity, NOW(), NOW(), NEW.from_zone_id);
            END IF;

            -- جلب product_id و product_category_id
            SELECT product_id, product_category_id
            INTO new_product_id, new_category_id
            FROM jaber_warehouses_card_products
            WHERE id = NEW.card_product_id;

            -- إيجاد card_product_id الجديد في المخزن المستقبِل
            SELECT id INTO new_card_product_id
            FROM jaber_warehouses_card_products
            WHERE product_id = new_product_id
              AND product_category_id = new_category_id
              AND warehouse_id = NEW.to_warehouse_id
            LIMIT 1;

            IF price_setting THEN
                INSERT INTO jaber_warehouses_input_details
                    (price, user_id, card_product_id, unit_id, supplier_id, quantity, zone_id, created_at, updated_at, warehouse_id, report_input_id)
                VALUES
                    (new_price, NEW.user_id, new_card_product_id, NEW.unit_id, NULL, NEW.quantity, NEW.to_zone_id, NOW(), NOW(), NEW.to_warehouse_id, v_report_input_id);
            ELSE
                INSERT INTO jaber_warehouses_input_details
                    (user_id, card_product_id, unit_id, supplier_id, quantity, zone_id, created_at, updated_at, warehouse_id, report_input_id)
                VALUES
                    (NEW.user_id, new_card_product_id, NEW.unit_id, NULL, NEW.quantity, NEW.to_zone_id, NOW(), NOW(), NEW.to_warehouse_id, v_report_input_id);
            END IF;

            -- تحديث صف التحويل بمعرّفات التقارير
            UPDATE jaber_warehouses_transfares
            SET report_input_id  = v_report_input_id,
                report_output_id = v_report_output_id
            WHERE id = NEW.id;
        END
    ');
}

    public function downMysql()
    {
        DB::unprepared('DROP TRIGGER IF EXISTS after_transfare_insert');
    }

    public function upPgsql()
    {
        // ... (بدون تغيير - الكود الأصلي للـ PostgreSQL)
    }

    public function downPgsql()
    {
        DB::unprepared('DROP TRIGGER IF EXISTS after_transfare_insert ON jaber_warehouses_transfares CASCADE;');
        DB::unprepared('DROP FUNCTION IF EXISTS create_reports_for_transfare() CASCADE');
    }
}