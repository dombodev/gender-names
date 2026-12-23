<?php

namespace Classes;

class JsonError
{
    /**
     * Exception handler of the JSON endpoints. Only an HttpException is meant for the visitor.
     */
    public static function respond(\Throwable $e): void
    {
        $known = $e instanceof HttpException;

        if (!$known) {
            error_log((string) $e);
        }

        http_response_code($known ? $e->getCode() : 500);
        echo json_encode(['message' => $known ? $e->getMessage() : 'Something went wrong, please try again.']);
    }
}
