-- Keeps the newest row of each name and stops new duplicates. Take a backup first (ops/backup.sh).
-- The comparison is the one in Classes/Database.php: it ignores letter case, not accents.

DELETE older
FROM filtered_names older
JOIN filtered_names newer
    ON CONVERT(newer.firstName USING utf8mb4) COLLATE utf8mb4_0900_as_ci = CONVERT(older.firstName USING utf8mb4) COLLATE utf8mb4_0900_as_ci
    AND newer.id > older.id;

ALTER TABLE filtered_names
    ADD UNIQUE KEY unique_name ((CONVERT(firstName USING utf8mb4) COLLATE utf8mb4_0900_as_ci));
