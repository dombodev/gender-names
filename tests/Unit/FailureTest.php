<?php

declare(strict_types=1);

namespace Tests\Unit;

use Classes\Database;
use Classes\ExportCSV;
use Classes\HttpException;
use Classes\JsonError;
use PHPUnit\Framework\TestCase;

final class FailureTest extends TestCase
{
    /** @var array<mixed> */
    private array $env;
    private string $errorLog;

    public function setUp(): void
    {
        $this->env = $_ENV;
        // The failures are logged on purpose, keep them out of the test output
        $this->errorLog = (string) ini_set('error_log', '/dev/null');
    }

    public function tearDown(): void
    {
        $_ENV = $this->env;
        ini_set('error_log', $this->errorLog);
    }

    public function testDatabaseDownIsReportedAsUnavailable(): void
    {
        $_ENV = [
            'DB_CONNECTION_DRIVER' => 'mysql',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '1',
            'DB_DATABASE' => 'none',
            'DB_USER' => 'none',
            'DB_PASSWORD' => 'secret',
        ] + $_ENV;

        $this->expectExceptionObject(
            new HttpException('The database is not available, please try again later.', 503)
        );

        new Database();
    }

    public function testExportWithoutNamesHasOnlyTheHeaderRow(): void
    {
        $database = $this->createStub(Database::class);
        $database->method('all')->willReturn([]);

        $this->expectOutputString("\u{FEFF}id,firstName,gender,probability,counter\n");

        ExportCSV::export('names.csv', $database);
    }

    public function testKnownFailureKeepsItsMessageAndStatus(): void
    {
        $this->expectOutputString('{"message":"Try tomorrow"}');

        JsonError::respond(new HttpException('Try tomorrow', 429));

        $this->assertSame(429, http_response_code());
    }

    public function testUnexpectedFailureDoesNotLeakDetails(): void
    {
        $this->expectOutputString('{"message":"Something went wrong, please try again."}');

        // PDO uses text codes like 42S02, which are no HTTP status
        JsonError::respond(new \PDOException('Table secret_table not found'));

        $this->assertSame(500, http_response_code());
    }
}
