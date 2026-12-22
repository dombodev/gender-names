<?php

namespace Classes;

class Api
{
    private const TIMEOUT_SECONDS = 8;

    /**
     * Look up a single name and flag whether it is eligible for saving
     * @param array<string> $chunk
     * @return array<mixed>
     */
    public function requestGenderizeIO(array $chunk): array
    {
        return $this->checkProbability($this->requestNames($chunk)[0]);
    }

    /**
     * Look up several names in one request, results come back in the same order
     * @param array<string> $names
     * @return array<int, array<mixed>>
     * @throws \RuntimeException with the HTTP status to answer with as its code
     */
    public function requestNames(array $names): array
    {
        $curl = curl_init($_ENV['API_GENDER_URI'] . '?' . http_build_query(['name' => array_values($names)]));

        curl_setopt($curl, CURLOPT_HEADER, false);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_TIMEOUT, self::TIMEOUT_SECONDS);

        $result = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        curl_close($curl);

        if ($status === 429) {
            throw new \RuntimeException('The daily limit of genderize.io is reached, please try again tomorrow.', 429);
        }

        $names = is_string($result) ? json_decode($result, true) : null;

        if ($status !== 200 || !is_array($names) || !isset($names[0])) {
            error_log("Genderize API error, HTTP status: $status");
            throw new \RuntimeException('genderize.io is not responding, please try again later.', 502);
        }

        return $names;
    }

    /**
     * Check probability criteria
     * @param array<mixed> $apiResponse
     * @return array<mixed>
     */
    private function checkProbability(array $apiResponse): array
    {
        $apiResponse['eligible'] = $apiResponse['probability'] > 0.5;

        return $apiResponse;
    }
}
