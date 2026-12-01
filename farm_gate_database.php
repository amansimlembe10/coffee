<?php
declare(strict_types=1);

/* FARM GATE CONTRACT / MIKATABA YA KAHAWA GHAFI DATABASE LAYER */

function farm_db(): PDO {
    static $db=null;
    if($db instanceof PDO) return $db;
    $url=getenv('DATABASE_URL');
    if(!$url) throw new RuntimeException('DATABASE_URL is not configured in Render.');
    if(!in_array('pgsql',PDO::getAvailableDrivers(),true)) throw new RuntimeException('PDO PostgreSQL driver (pdo_pgsql) is not enabled.');
    $p=parse_url($url);
    if(!$p || empty($p['host']) || empty($p['user']) || empty($p['path'])) throw new RuntimeException('DATABASE_URL is invalid.');
    $dsn=sprintf('pgsql:host=%s;port=%d;dbname=%s',$p['host'],(int)($p['port']??5432),ltrim($p['path'],'/'));
    $db=new PDO($dsn,urldecode($p['user']),urldecode($p['pass']??''),[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false
    ]);
    return $db;
}
function ensure_farm_gate_table(): void {
    $db=farm_db();
    $db->exec("
      CREATE TABLE IF NOT EXISTS public.farm_gate_contracts(
        id BIGSERIAL PRIMARY KEY,
        contract_date DATE NOT NULL,
        seller_name VARCHAR(300) NOT NULL,
        seller_district VARCHAR(200),
        seller_region VARCHAR(200),
        buyer_name VARCHAR(300) NOT NULL,
        buyer_region VARCHAR(200),
        coffee_type VARCHAR(200),
        processing_method VARCHAR(100),
        kilos_to_be_sold NUMERIC(18,2) NOT NULL,
        price_per_kilo_tzs NUMERIC(18,2) NOT NULL,
        warehouse VARCHAR(300),
        row_hash VARCHAR(64),
        created_at TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
      )
    ");
    $cols=[
      'contract_date'=>'DATE','seller_name'=>'VARCHAR(300)','seller_district'=>'VARCHAR(200)',
      'seller_region'=>'VARCHAR(200)','buyer_name'=>'VARCHAR(300)','buyer_region'=>'VARCHAR(200)',
      'coffee_type'=>'VARCHAR(200)','processing_method'=>'VARCHAR(100)',
      'kilos_to_be_sold'=>'NUMERIC(18,2)','price_per_kilo_tzs'=>'NUMERIC(18,2)',
      'warehouse'=>'VARCHAR(300)','row_hash'=>'VARCHAR(64)',
      'created_at'=>'TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP',
      'updated_at'=>'TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP'
    ];
    $check=$db->prepare("SELECT 1 FROM information_schema.columns WHERE table_schema='public' AND table_name='farm_gate_contracts' AND column_name=:c");
    foreach($cols as $n=>$type){
        $check->execute(['c'=>$n]);
        if(!$check->fetchColumn()) $db->exec('ALTER TABLE public.farm_gate_contracts ADD COLUMN "'.$n.'" '.$type);
    }
    $db->exec("CREATE UNIQUE INDEX IF NOT EXISTS uq_farm_gate_row_hash ON public.farm_gate_contracts(row_hash) WHERE row_hash IS NOT NULL");
    $db->exec("CREATE INDEX IF NOT EXISTS idx_farm_gate_contract_date ON public.farm_gate_contracts(contract_date)");
    $db->exec("CREATE INDEX IF NOT EXISTS idx_farm_gate_seller_region ON public.farm_gate_contracts(seller_region)");
    $db->exec("CREATE INDEX IF NOT EXISTS idx_farm_gate_buyer ON public.farm_gate_contracts(buyer_name)");
}
function farm_delete_all(): int {
    ensure_farm_gate_table();
    return farm_db()->exec("DELETE FROM public.farm_gate_contracts");
}
