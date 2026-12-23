<?php

namespace Classes;

use Classes\Validator;

class Database
{
    private string $driver;
    private string $host;
    private string $database;
    private string $port;
    private string $user;
    private string $password;
    private string $dsn;

    /** @var array<mixed> */
    private array $pdo_options;
    private \PDO $connection;
    protected static string $table;
    protected static string $sourceTable;

    // The column's own collation takes "Günter" for "Gynter" and "René" for "Rene"; this one only ignores case
    private const NAME_MATCHES = 'CONVERT(firstName USING utf8mb4) COLLATE utf8mb4_0900_as_ci = :name';

    public function __construct()
    {
        $this->driver = $_ENV['DB_CONNECTION_DRIVER'];
        $this->host = $_ENV['DB_HOST'];
        $this->database = $_ENV['DB_DATABASE'];
        $this->user = $_ENV['DB_USER'];
        $this->password = $_ENV['DB_PASSWORD'];
        $this->port = $_ENV['DB_PORT'];
        self::$table = 'filtered_names';
        self::$sourceTable = 'people';

        $this->dsn = $this->driver . ':dbname=' . $this->database . ';host=' . $this->host .
        ';port=' . $this->port . ';charset=utf8';

        $this->pdo_options = [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        // Set the DB connection
        $this->setConnection();
    }

    /**
     * Set the DB connection
     * @throws HttpException when the database is down
     */
    public function setConnection(): void
    {
        try {
            $this->connection = new \PDO($this->dsn, $this->user, $this->password, $this->pdo_options);
        } catch (\PDOException $e) {
            error_log("Database Connection Error: " . $e->getMessage());
            throw new HttpException('The database is not available, please try again later.', 503);
        }
    }

    /**
     * Get table name
     * @return string
     */
    protected static function getTable(): string
    {
        return self::$table;
    }

    /**
     * Get DB connection
     * @return \PDO
     */
    public function getConnection(): \PDO
    {
        return $this->connection;
    }

    /**
     * Get the last record ID from the table
     * @return int|string
     */
    public function getLastRecordId(): int|string
    {
        $sql = "SELECT id FROM {$this::getTable()} ORDER BY id DESC LIMIT 1";
        $id = $this->getConnection()->query($sql)->fetch(\PDO::FETCH_COLUMN, 0);

        return $id;
    }

     /**
     * Get the last record
     * @return array<mixed> array
     */
    public function getLastRecord(): array
    {
        $sql = "SELECT id, firstName, gender, probability, counter
            FROM {$this::getTable()}
            ORDER BY id DESC
            LIMIT 1";

        $lastRecord = $this->getConnection()->query($sql, \PDO::FETCH_ASSOC);

        return $lastRecord->fetch(\PDO::FETCH_ASSOC);
    }

    /**
     * Get data to be displayed
     * @return array<mixed> array
     */
    public function all(): array
    {
        $sql = "SELECT id, firstName, gender, probability, counter FROM {$this::getTable()}";
        $result = $this->getConnection()->query($sql, \PDO::FETCH_ASSOC);

        return $result->fetchAll();
    }

    /**
     * Get one page of names, newest first
     * @param string|null $gender only this gender, null for all
     * @param int|null $beforeId continue after this record, null for the first page
     * @param int $limit
     * @return array<mixed>
     */
    public function page(?string $gender, ?int $beforeId, int $limit): array
    {
        $sql = "SELECT id, firstName, gender, probability, counter
            FROM {$this::getTable()}
            WHERE (:anyGender = 1 OR gender = :gender) AND id < :beforeId
            ORDER BY id DESC
            LIMIT :limit";

        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':anyGender', (int) ($gender === null), \PDO::PARAM_INT);
        $stmt->bindValue(':gender', (string) $gender);
        $stmt->bindValue(':beforeId', $beforeId ?? PHP_INT_MAX, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Count the stored names
     * @param string|null $gender only this gender, null for all
     * @return int
     */
    public function count(?string $gender): int
    {
        $sql = "SELECT COUNT(*) FROM {$this::getTable()} WHERE :anyGender = 1 OR gender = :gender";
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':anyGender', (int) ($gender === null), \PDO::PARAM_INT);
        $stmt->bindValue(':gender', (string) $gender);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * Find a stored name
     * @param string $name
     * @return array<mixed>|null
     */
    public function find(string $name): ?array
    {
        $sql = "SELECT id, firstName, gender, probability, counter
            FROM {$this::getTable()}
            WHERE " . self::NAME_MATCHES . "
            ORDER BY id DESC
            LIMIT 1";

        $stmt = $this->getConnection()->prepare($sql);
        $stmt->execute([':name' => $name]);

        return $stmt->fetch() ?: null;
    }

    /**
     * Get the full names that follow the given source row
     * @param int $afterId
     * @param int $limit
     * @return array<mixed>
     */
    public function getSourceRows(int $afterId, int $limit): array
    {
        $sql = "SELECT id, name FROM " . self::$sourceTable . " WHERE id > :afterId ORDER BY id LIMIT :limit";

        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':afterId', $afterId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get the last source row that gave us a stored name, 0 if there is none
     * @return int
     */
    public function getLastSourceId(): int
    {
        $sql = "SELECT MAX(CAST(person_id AS UNSIGNED)) FROM {$this::getTable()}";

        return (int) $this->getConnection()->query($sql)->fetchColumn();
    }

    /**
     * Save record
     * @param array<mixed> $post
     * @return bool | string | null
     */
    public function save(array $post): bool|string|null
    {
        // Validate name
        if (!$this->validName($post['name'])) {
            return false;
        }

        // Name exists
        if ($this->exists($post['name'])) {
            return null;
        }

        try {
            $sql = "INSERT INTO {$this::getTable()} (person_id, firstName, gender, probability, counter, timestamp)
                          VALUES(:person_id, :name, :gender, :probability, :count, now())";

            $pdoStatement = $this->connection->prepare($sql);

            $dataSaved = $pdoStatement->execute([
                                         ':person_id' => $post['person_id'] ?? null,
                                         ':name' => $post['name'],
                                         ':gender' => $post['gender'],
                                         ':probability' => $post['probability'],
                                         ':count' => $post['count']
                                        ]);
            if ($dataSaved) {
                return $this->connection->lastInsertId();
            }
        } catch (\Throwable $th) {
            error_log("Error saving to database: " . $th->getMessage());
        }

        return false;
    }

    /**
     * Check if name exists
     * @param string $name
     * @return bool
     * @throws \PDOException
     */
    public function exists($name)
    {
        $sql = "SELECT id FROM {$this::getTable()} WHERE " . self::NAME_MATCHES;
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->execute([':name' => $name]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Validate name
     * @param string $name
     * @return bool
     */
    public function validName(string $name): bool
    {
        $validator = new Validator();

        if (!$validator->validateString($name)) {
            return false;
        }

        return true;
    }
}
