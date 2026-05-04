<?php

/**
 * Database Analysis Script
 * 
 * This script connects to the new database and lists all tables
 * to help with the migration mapping process.
 * 
 * Usage: php database/analyze_new_database.php
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "=== Database Analysis Script ===\n\n";

try {
    $database = config('database.connections.mysql.database');
    echo "Database: {$database}\n\n";
    
    // Get all tables
    $tables = DB::select("SHOW TABLES");
    $tableKey = "Tables_in_{$database}";
    
    echo "Total Tables: " . count($tables) . "\n\n";
    echo "=== All Tables ===\n";
    
    $allTables = [];
    foreach ($tables as $table) {
        $tableName = $table->$tableKey;
        $allTables[] = $tableName;
        echo "- {$tableName}\n";
    }
    
    echo "\n=== Tables by Prefix ===\n";
    
    // Group by prefix
    $prefixes = [
        'reg_' => [],
        'tbl_' => [],
        'tbl_ref' => [],
        'institute' => [],
        'login' => [],
        'other' => []
    ];
    
    foreach ($allTables as $table) {
        if (strpos($table, 'reg_') === 0) {
            $prefixes['reg_'][] = $table;
        } elseif (strpos($table, 'tbl_ref') === 0) {
            $prefixes['tbl_ref'][] = $table;
        } elseif (strpos($table, 'tbl_') === 0) {
            $prefixes['tbl_'][] = $table;
        } elseif (stripos($table, 'institute') !== false) {
            $prefixes['institute'][] = $table;
        } elseif (stripos($table, 'login') !== false) {
            $prefixes['login'][] = $table;
        } else {
            $prefixes['other'][] = $table;
        }
    }
    
    foreach ($prefixes as $prefix => $tables) {
        if (!empty($tables)) {
            echo "\n{$prefix}:\n";
            foreach ($tables as $table) {
                echo "  - {$table}\n";
            }
        }
    }
    
    echo "\n=== Critical Tables for Registration ===\n";
    $criticalTables = ['login', 'institute', 'tbl_institute', 'institute_applications', 'reg_facilities_compliance'];
    
    foreach ($criticalTables as $critical) {
        $found = false;
        foreach ($allTables as $table) {
            if (stripos($table, $critical) !== false) {
                echo "✓ Found: {$table}\n";
                $found = true;
                
                // Get column information
                try {
                    $columns = DB::select("DESCRIBE `{$table}`");
                    echo "  Columns:\n";
                    foreach ($columns as $column) {
                        echo "    - {$column->Field} ({$column->Type})\n";
                    }
                } catch (\Exception $e) {
                    echo "  Error getting columns: " . $e->getMessage() . "\n";
                }
                break;
            }
        }
        if (!$found) {
            echo "✗ Not found: {$critical}\n";
        }
    }
    
    echo "\n=== Analysis Complete ===\n";
    
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
