<?php

declare(strict_types=1);

namespace Tests\Unit;

use Classes\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    /**
     * @return array<string, array{string, bool}>
     */
    public static function names(): array
    {
        return [
            'plain' => ['Maria', true],
            'umlaut' => ['Jörg', true],
            'leading accent' => ['Élise', true],
            'sharp s' => ['Kloß', true],
            'caron stored by latin1' => ['Aleš', true],
            '25 accented letters' => [str_repeat('ö', 25), true],
            '26 accented letters' => [str_repeat('ö', 26), false],
            'two accented letters' => ['Öö', false],
            'letter latin1 cannot store' => ['Łukasz', false],
            'cyrillic' => ['Мария', false],
            'multiplication sign' => ['Ann×a', false],
            'digits' => ['mark123', false],
            'two words' => ['Anna Maria', false],
            'trailing newline' => ["Anna\n", false],
            'invalid UTF-8' => ["J\xF6rg", false],
        ];
    }

    #[DataProvider('names')]
    public function testValidateString(string $name, bool $expected): void
    {
        $this->assertSame($expected, (new Validator())->validateString($name));
    }
}
