<?php

require __DIR__ . '/../bootstrap.php';

use Classes\ExportCSV;

ExportCSV::export('gender-names.csv');
