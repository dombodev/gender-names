<?php

namespace Classes;

use Classes\Validator;

class Database
{
    private $driver;
    private $host;
    private $database;
    private $port;
    private $user;
    private $password;
    private $dsn;
    private $pdo_options = [];
    private $connection;
    // private $sourceDBTable;
    protected static string $table;
    // private $recordsLimit; //TODO: implement getter/setter

    public function __construct()
    {
        $this->driver = $_ENV['DB_CONNECTION_DRIVER'];
        $this->host = $_ENV['DB_HOST'];
        $this->database = $_ENV['DB_DATABASE'];
        $this->user = $_ENV['DB_USER'];
        $this->password = $_ENV['DB_PASSWORD'];
        $this->port = $_ENV['DB_PORT'];
        self::$table = 'filtered_names';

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
     */
    public function setConnection()
    {
        try {
            $this->connection = new \PDO($this->dsn, $this->user, $this->password, $this->pdo_options);
        } catch (\PDOException $e) {
            print "Database Connection Error: " . $e->getMessage();
            die();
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
     * @return array
     */
    public function getLastRecordId(): int|string|array
    {
        $sql = "SELECT id FROM {$this::getTable()} ORDER BY id DESC LIMIT 1";
        $id = $this->getConnection()->query($sql)->fetch(\PDO::FETCH_COLUMN, 0);

        return $id;
    }

     /**
     * Get the last record
     * @return array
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
     * @return array
     */
    public function all(): array
    {
        // $dbSource = $this->setSourceDBTable('filtered_names');

        $sql = "SELECT id, firstName, gender, probability, counter FROM {$this::getTable()}";
        $result = $this->getConnection()->query($sql, \PDO::FETCH_ASSOC);

        return $result->fetchAll();
    }

    /**
     * Save record
     * @param array $post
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

        $sql = "INSERT INTO {$this::getTable()} (firstName, gender, probability, counter, timestamp)
                      VALUES(:name, :gender, :probability, :count, now())";

        $pdoStatement = $this->connection->prepare($sql);

        try {
            $dataSaved = $pdoStatement->execute([
                                         ':name' => $post['name'],
                                         ':gender' => $post['gender'],
                                         ':probability' => $post['probability'],
                                         ':count' => $post['count']
                                        ]);
            if ($dataSaved) {
                return $this->connection->lastInsertId();
            }
        } catch (\Throwable $th) {
            echo json_encode(["Error saving the data: " => $th->getMessage()]);
        }

        return $dataSaved;
    }

    /**
     * Check if name exists
     * @param string $name
     * @return bool
     * @throws \PDOException
     */
    public function exists($name)
    {
        $sql = "SELECT id FROM {$this::getTable()} WHERE firstName = :name";
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->execute([':name' => $name]);

        return $stmt->rowCount() > 0;
    }

    public function validName($name)
    {
        $validator = new Validator();

        if (!$validator->validateString($name)) {
            return false;
        }

        return true;
    }
}
