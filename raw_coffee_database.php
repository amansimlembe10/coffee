<?php
declare(strict_types=1);

function raw_coffee_db(): PDO {
    if (function_exists('clean_db')) {
        return clean_db();
    }

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '5432';
    $name = getenv('DB_NAME') ?: 'postgres';
    $user = getenv('DB_USER') ?: 'postgres';
    $pass = getenv('DB_PASS') ?: '';

    $dsn = "pgsql:host={$host};port={$port};dbname={$name}";
    return new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

function ensure_raw_coffee_table(): void {
    $db = raw_coffee_db();
    $db->exec("
        CREATE TABLE IF NOT EXISTS public.raw_coffee_production (
            id BIGSERIAL PRIMARY KEY,
            sn INTEGER,
            supplier_name VARCHAR(200) NOT NULL DEFAULT '',
            total_weight NUMERIC(14,2) NOT NULL DEFAULT 0,
            receiving_grade VARCHAR(80) NOT NULL DEFAULT '',
            processing_method VARCHAR(80) NOT NULL DEFAULT '',
            warehouse VARCHAR(200) NOT NULL DEFAULT '',
            season VARCHAR(32) NOT NULL DEFAULT '',
            coffee_type VARCHAR(60) NOT NULL DEFAULT '',
            zone VARCHAR(100) NOT NULL DEFAULT '',
            region VARCHAR(100) NOT NULL DEFAULT '',
            created_at TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $db->exec("
        CREATE UNIQUE INDEX IF NOT EXISTS uq_raw_coffee_record_key
        ON public.raw_coffee_production (season, supplier_name, receiving_grade, processing_method, warehouse, coffee_type, COALESCE(sn, -1))
    ");

    $db->exec("
        CREATE INDEX IF NOT EXISTS idx_raw_coffee_season_type
        ON public.raw_coffee_production (season, coffee_type)
    ");
}

function raw_coffee_delete_all(): int {
    ensure_raw_coffee_table();
    $db = raw_coffee_db();
    $stmt = $db->prepare("DELETE FROM public.raw_coffee_production");
    $stmt->execute();
    return $stmt->rowCount();
}