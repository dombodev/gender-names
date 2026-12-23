<?php

declare(strict_types=1);

namespace Tests\Unit;

use Classes\Api;
use Classes\Database;
use Classes\NameProcessor;
use Classes\Validator;
use PHPUnit\Framework\TestCase;

final class NameProcessorTest extends TestCase
{
    /**
     * @param array<mixed> $rows source rows
     * @param array<string> $stored names already in the database
     */
    private function database(array $rows, array $stored = []): Database
    {
        $database = $this->createStub(Database::class);
        $database->method('getSourceRows')->willReturn($rows);
        $database->method('validName')->willReturnCallback((new Validator())->validateString(...));
        $database->method('exists')->willReturnCallback(fn ($name) => in_array($name, $stored, true));
        $database->method('save')->willReturn('1');

        return $database;
    }

    public function testStoresOnlyClearFirstNames(): void
    {
        $api = $this->createMock(Api::class);
        $api->expects($this->once())
            ->method('requestNames')
            ->with(['Michael', 'Mondschein', 'Nobody'])
            ->willReturn([
                ['name' => 'Michael', 'gender' => 'male', 'probability' => 0.99, 'count' => 10],
                ['name' => 'Mondschein', 'gender' => 'male', 'probability' => 0.94, 'count' => 10],
                ['name' => 'Nobody', 'gender' => null, 'probability' => 0.0, 'count' => 0],
            ]);

        $rows = [['id' => 7, 'name' => 'Dr. Hans-Michael Mondschein und Nobody']];
        $result = (new NameProcessor($this->database($rows, ['Hans']), $api))->processNext(0);

        $this->assertSame(
            ['Dr.' => 'rejected', 'Hans' => 'exists', 'Michael' => 'stored', 'Mondschein' => 'rejected', 'Nobody' => 'rejected'],
            array_column($result['parts'], 'status', 'name')
        );
        $this->assertSame(1, $result['saved']);
        $this->assertSame(7, $result['lastId']);
    }

    public function testNameStoredInTheMeantimeIsNotCountedAsSaved(): void
    {
        $api = $this->createStub(Api::class);
        $api->method('requestNames')
            ->willReturn([['name' => 'Hans', 'gender' => 'male', 'probability' => 0.99, 'count' => 10]]);
        $database = $this->createStub(Database::class);
        $database->method('getSourceRows')->willReturn([['id' => 1, 'name' => 'Hans']]);
        $database->method('validName')->willReturn(true);
        $database->method('save')->willReturn(null);

        $result = (new NameProcessor($database, $api))->processNext(0);

        $this->assertSame([['name' => 'Hans', 'status' => 'exists']], $result['parts']);
        $this->assertSame(0, $result['saved']);
    }

    public function testRowsWithNothingNewDoNotCallTheApi(): void
    {
        $api = $this->createMock(Api::class);
        $api->expects($this->never())->method('requestNames');

        $rows = [['id' => 1, 'name' => 'Dr. Hans'], ['id' => 2, 'name' => 'Hans und Hans']];
        $result = (new NameProcessor($this->database($rows, ['Hans']), $api))->processNext(0);

        $this->assertSame(2, $result['skipped']);
        $this->assertSame(2, $result['lastId']);
        $this->assertNull($result['source']);
    }
}
