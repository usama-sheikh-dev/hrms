<?php

$rows = require __DIR__.'/../database/seeders/data/navttc_master_designations.php';

$out = __DIR__.'/../../hrms_wireframe/src/data/navttcMasterDesignationsSeed.ts';
$ts = "// Auto-generated from Master Data (30 April 2026). Re-run: php scripts/export-master-designations-ts.php\n\n";
$ts .= "export type MasterDesignationRow = { title: string; bps: number | null; level: string | null }\n\n";
$ts .= 'export const NAVTTC_MASTER_DESIGNATION_ROWS: MasterDesignationRow[] = ';
$ts .= json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
$ts .= ";\n";

file_put_contents($out, $ts);
echo "Wrote ".count($rows)." rows to {$out}\n";
