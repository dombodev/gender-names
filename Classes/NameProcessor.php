<?php

namespace Classes;

/**
 * Walks the source table, splits full names into parts and stores the parts that are first names
 */
class NameProcessor
{
    // Stricter than the search: the parts include surnames, which often get a weak gender match
    private const MIN_PROBABILITY = 0.95;
    private const ROWS_PER_RUN = 50;
    // Joins two people in one source row, "Marina und Volkmar Hoffmann"
    private const CONNECTOR = 'und';

    public function __construct(private Database $database, private Api $api)
    {
    }

    /**
     * Process source rows until one of them needs the API.
     * Rows with nothing new to look up are skipped, as the API has a small daily quota.
     *
     * @param int $afterId last processed source row
     * @return array<mixed>
     */
    public function processNext(int $afterId): array
    {
        $result = ['lastId' => $afterId, 'skipped' => 0, 'saved' => 0, 'source' => null, 'parts' => []];

        foreach ($this->database->getSourceRows($afterId, self::ROWS_PER_RUN) as $row) {
            $parts = $this->splitName($row['name']);
            $statuses = [];
            foreach ($parts as $part) {
                $statuses[$part] = $this->localStatus($part);
            }

            $unknown = array_keys($statuses, null, true);

            if ($unknown === []) {
                $result['lastId'] = (int) $row['id'];
                $result['skipped']++;
                continue;
            }

            foreach ($this->api->requestNames($unknown) as $index => $response) {
                $clear = $response['gender'] !== null && $response['probability'] >= self::MIN_PROBABILITY;
                $id = $clear ? $this->database->save($response + ['person_id' => $row['id']]) : false;

                // null: already stored, by another request or in another letter case within this row
                $statuses[$unknown[$index]] = $id === null ? 'exists' : ($id ? 'stored' : 'rejected');
                $result['saved'] += (int) (bool) $id;
            }

            $result['lastId'] = (int) $row['id'];
            $result['source'] = $row['name'];
            foreach ($statuses as $name => $status) {
                $result['parts'][] = ['name' => $name, 'status' => $status];
            }

            break;
        }

        return $result;
    }

    /**
     * "Dr. Hans-Michael Mondschein" => ["Dr.", "Hans", "Michael", "Mondschein"]
     * @return array<string>
     */
    public function splitName(string $fullName): array
    {
        $parts = preg_split('/[\s\-]+/u', $fullName, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_diff(array_unique($parts), [self::CONNECTOR]));
    }

    /**
     * What we can tell about a name without the API, null when it has to be asked
     */
    private function localStatus(string $name): ?string
    {
        if (!$this->database->validName($name)) {
            return 'rejected';
        }

        return $this->database->exists($name) ? 'exists' : null;
    }
}
