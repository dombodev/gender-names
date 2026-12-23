<?php

namespace Classes;

use Classes\Database;

class ExportCSV
{
    private const COLUMNS = ['id', 'firstName', 'gender', 'probability', 'counter'];

    /**
     * Export CSV
     * @param string $fileName
     * @param Database $database
     * @param string|null $gender only this gender, null for all
     * @return void
     */
    public static function export(string $fileName, Database $database, ?string $gender = null): void
    {
        $records = $database->all($gender);

        $outputStream = fopen('php://output', 'w');
        header('Content-type: application/csv');
        header('Content-Disposition: attachment; filename=' . $fileName);

        fwrite($outputStream, "\u{FEFF}"); // Excel needs the BOM to read accented names as UTF-8
        fputcsv($outputStream, self::COLUMNS, escape: '');

        foreach ($records as $arr) {
            fputcsv($outputStream, $arr, escape: '');
        }

        fclose($outputStream);
    }
}
