<?php

$rows = require __DIR__.'/../database/seeders/data/navttc_master_designations.php';
echo json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
