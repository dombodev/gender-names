<?php

declare(strict_types=1);

namespace Tests\Database;

use Classes\Database;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Runs against a real MySQL with the imported dump, which ops/gate.sh starts and throws away.
 * Every test empties the names table inside a transaction that is rolled back.
 */
final class DatabaseTest extends TestCase
{
    private Database $database;

    public function setUp(): void
    {
        if (!str_ends_with($_ENV['DB_DATABASE'] ?? '', '_test')) {
            $this->markTestSkipped('Needs a database whose name ends in _test, use ops/gate.sh');
        }

        $this->database = new Database();
        $this->database->getConnection()->beginTransaction();
        $this->database->getConnection()->exec('DELETE FROM filtered_names');
    }

    public function tearDown(): void
    {
        if (isset($this->database)) {
            $this->database->getConnection()->rollBack();
        }
    }

    private function store(string $name, string $gender = 'female', ?int $personId = null): bool|string|null
    {
        return $this->database->save(
            ['name' => $name, 'gender' => $gender, 'probability' => 0.98, 'count' => 1234, 'person_id' => $personId]
        );
    }

    public function testSavedNameIsFoundWithItsData(): void
    {
        $id = $this->store('Zoë');

        $this->assertSame(
            ['id' => (int) $id, 'firstName' => 'Zoë', 'gender' => 'female', 'probability' => '0.98', 'counter' => '1234'],
            $this->database->find('Zoë')
        );
    }

    public function testUnknownNameIsNotFound(): void
    {
        $this->assertNull($this->database->find('Zoë'));
        $this->assertFalse($this->database->exists('Zoë'));
    }

    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function similarNames(): array
    {
        return [
            'other letter case' => ['Jörg', 'JÖRG', true],
            'without the accent' => ['René', 'Rene', false],
            'ü is not y' => ['Günter', 'Gynter', false],
        ];
    }

    #[DataProvider('similarNames')]
    public function testOnlyLetterCaseIsIgnored(string $stored, string $asked, bool $same): void
    {
        $this->store($stored);

        $this->assertSame($same, $this->database->exists($asked));
        $this->assertSame($same, $this->database->find($asked) !== null);
    }

    public function testStoredNameIsNotSavedAgain(): void
    {
        $this->store('Jörg');

        $this->assertNull($this->store('jörg'));
        $this->assertSame(1, $this->database->count(null));
    }

    public function testNameStoredByAnotherRequestCountsAsStored(): void
    {
        $this->store('Jörg');

        // Both requests looked before either one saved
        $late = new class ($this->database->getConnection()) extends Database {
            public function __construct(private \PDO $shared)
            {
                parent::__construct();
            }

            public function getConnection(): \PDO
            {
                return $this->shared;
            }

            public function exists($name)
            {
                return false;
            }
        };

        $this->assertNull($late->save(['name' => 'jörg', 'gender' => 'male', 'probability' => 0.98, 'count' => 1]));
        $this->assertSame(1, $this->database->count(null));
    }

    public function testInvalidNameIsNotSaved(): void
    {
        $this->assertFalse($this->store('mark123'));
        $this->assertSame(0, $this->database->count(null));
    }

    public function testPagesAreNewestFirstAndFiltered(): void
    {
        $anna = (int) $this->store('Anna');
        $paul = (int) $this->store('Paul', 'male');
        $clara = (int) $this->store('Clara');

        $ids = fn (?string $gender, ?int $before, int $limit) =>
            array_column($this->database->page($gender, $before, $limit), 'id');

        $this->assertSame([$clara, $paul], $ids(null, null, 2));
        $this->assertSame([$anna], $ids(null, $paul, 2));
        $this->assertSame([$clara, $anna], $ids('female', null, 10));
    }

    public function testCountFollowsTheGender(): void
    {
        $this->store('Anna');
        $this->store('Paul', 'male');
        $this->store('Clara');

        $this->assertSame(3, $this->database->count(null));
        $this->assertSame(2, $this->database->count('female'));
    }

    public function testAllHasTheExportedColumns(): void
    {
        $this->store('Anna');

        $this->assertSame(
            ['id', 'firstName', 'gender', 'probability', 'counter'],
            array_keys($this->database->all(null)[0])
        );
    }

    public function testAllFollowsTheGender(): void
    {
        $this->store('Anna');
        $this->store('Paul', 'male');
        $this->store('Clara');

        $this->assertSame(['Anna', 'Paul', 'Clara'], array_column($this->database->all(null), 'firstName'));
        $this->assertSame(['Anna', 'Clara'], array_column($this->database->all('female'), 'firstName'));
    }

    public function testSourceRowsContinueAfterTheGivenRow(): void
    {
        [$first, $second] = $this->database->getSourceRows(0, 2);

        $this->assertSame([$second], $this->database->getSourceRows($first['id'], 1));
    }

    public function testLastSourceIdIsComparedAsANumber(): void
    {
        $this->assertSame(0, $this->database->getLastSourceId());

        $this->store('Anna', personId: 1000);
        $this->store('Clara', personId: 999);

        $this->assertSame(1000, $this->database->getLastSourceId());
    }
}
