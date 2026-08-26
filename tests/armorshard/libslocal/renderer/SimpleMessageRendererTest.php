<?php

declare(strict_types=1);

namespace armorshard\libslocal\renderer;

use Generator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SimpleMessageRendererTest extends TestCase {
    public static function rendersCorrectlyProvider(): Generator {
        $renderer = new SimpleMessageRenderer();
        yield [
            $renderer,
            'hello',
            [],
            'hello',
        ];
        yield [
            $renderer,
            'hello',
            ['foo' => 'world'],
            'hello',
        ];
        yield [
            $renderer,
            'hello {foo}',
            ['foo' => 'world'],
            'hello world',
        ];
        yield [
            $renderer,
            'hello {}',
            ['' => 'world'],
            'hello world',
        ];
        yield [
            $renderer,
            'hello {{world}}',
            [],
            'hello {world}',
        ];
    }

    #[DataProvider('rendersCorrectlyProvider')]
    public function testRendersCorrectly(
        SimpleMessageRenderer $messageRenderer,
        string $template,
        array $params,
        string $expected,
    ): void {
        $this->assertSame($messageRenderer->render($template, $params), $expected);
    }

    public static function throwsWithInvalidSyntaxProvider(): Generator {
        $renderer = new SimpleMessageRenderer();
        yield [
            $renderer,
            'hello {foo',
            []
        ];
        yield [
            $renderer,
            'hello foo}',
            []
        ];
        yield [
            $renderer,
            'hello {{foo}',
            []
        ];
        yield [
            $renderer,
            'hello {foo}{',
            ['foo' => 'world']
        ];
        yield [
            $renderer,
            '{',
            []
        ];
        yield [
            $renderer,
            '}',
            []
        ];
    }

    #[DataProvider('throwsWithInvalidSyntaxProvider')]
    public function testThrowsWithInvalidSyntax(SimpleMessageRenderer $messageRenderer, string $template, array $params): void {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Unmatched');
        $messageRenderer->render($template, $params);
    }

    public function testThrowsOnMissingArgument(): void {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Missing');
        $messageRenderer = new SimpleMessageRenderer();
        $messageRenderer->render('{foo}', []);
    }
}
