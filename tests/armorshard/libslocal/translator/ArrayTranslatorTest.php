<?php

declare(strict_types=1);

namespace armorshard\libslocal\translator;

use armorshard\libslocal\locale\Locale;
use armorshard\libslocal\renderer\SimpleMessageRenderer;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SimpleLogger;

final class ArrayTranslatorTest extends TestCase {
    public static function getNestedReturnsCorrectValueProvider(): Generator {
        yield [
            [
                'key' => 'value',
            ],
            'key',
            'value',
        ];
        yield [
            [
                'key' => [
                    'key2' => 'value',
                ],
            ],
            'key.key2',
            'value',
        ];
    }

    #[DataProvider('getNestedReturnsCorrectValueProvider')]
    public function testGetNestedReturnsCorrectValue(array $localeData, string $messageKey, string $expected): void {
        $logger = new SimpleLogger();
        $t = new ArrayTranslator(['en_US' => $localeData], Locale::en_US, new SimpleMessageRenderer(), $logger);
        $this->assertSame($t->getNested(Locale::en_US, $messageKey), $expected);
    }

    public function testFallsBackToDefaultLocaleOnMissingKey(): void {
        $this->expectOutputString('[WARNING] Message with key "key" was not found in locale de_DE' . PHP_EOL);
        $logger = new SimpleLogger();
        $t = new ArrayTranslator(
            ['en_US' => ['key' => 'value'], 'de_DE' => []],
            Locale::en_US,
            new SimpleMessageRenderer(),
            $logger,
        );
        $this->assertSame($t->translate(Locale::de_DE, 'key'), 'value');
    }

    public function testDoesNotFallsBackToDefaultLocaleOnCorrectKey(): void {
        $this->expectOutputString('');
        $logger = new SimpleLogger();
        $t = new ArrayTranslator(
            ['en_US' => ['key' => 'value'], 'de_DE' => ['key' => 'wert']],
            Locale::en_US,
            new SimpleMessageRenderer(),
            $logger,
        );
        $this->assertSame($t->translate(Locale::de_DE, 'key'), 'wert');
    }

    public function testFailsOnPartialKey(): void {
        $this->expectOutputString(
            '[WARNING] Message with key "key1" was not found in locale en_US'
            . PHP_EOL
            . '[ERROR] Message with key "key1" was not found in default locale en_US'
            . PHP_EOL,
        );
        $logger = new SimpleLogger();
        $t = new ArrayTranslator(
            ['en_US' => ['key1' => ['key2' => 'value']]],
            Locale::en_US,
            new SimpleMessageRenderer(),
            $logger,
        );
        $this->assertSame($t->translate(Locale::en_US, 'key1'), 'key1');
    }
}
