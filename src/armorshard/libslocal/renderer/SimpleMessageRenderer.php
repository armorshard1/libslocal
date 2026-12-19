<?php

declare(strict_types=1);

namespace armorshard\libslocal\renderer;

use InvalidArgumentException;
use Override;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;
use Stringable;

use function array_key_exists;
use function get_debug_type;
use function is_float;
use function is_int;
use function is_string;
use function sprintf;
use function strlen;
use function strpos;
use function substr;

final class SimpleMessageRenderer implements MessageRenderer {
    /**
     * @param array<string, mixed> $params
     *
     * @throws InvalidArgumentException
     */
    #[Override]
    public function render(string $template, array $params = []): string {
        $out = '';
        for ($i = 0, $max = strlen($template); $i < $max; ++$i) {
            $char = $template[$i];

            if ($char === '{') {
                if (($i + 1) < $max && $template[$i + 1] === '{') {
                    $out .= '{';
                    ++$i;
                    continue;
                }

                $end = strpos($template, needle: '}', offset: $i + 1);
                if ($end === false) {
                    throw new InvalidArgumentException(sprintf('Unmatched "{" at position %d', $i));
                }

                $key = substr($template, $i + 1, $end - $i - 1);
                if (!array_key_exists($key, $params)) {
                    throw new InvalidArgumentException(sprintf('Missing template parameter "%s"', $key));
                }

                $out .= self::toString($params[$key]);
                $i = $end;
                continue;
            }

            if ($char === '}') {
                if (($i + 1) < $max && $template[$i + 1] === '}') {
                    $out .= '}';
                    ++$i;
                    continue;
                }
                throw new InvalidArgumentException(sprintf('Unmatched "}" at position %d', $i));
            }

            $out .= $char;
        }
        return TextFormat::colorize($out);
    }

    /**
     * @throws InvalidArgumentException
     */
    private static function toString(mixed $v): string {
        //Check this first because Player is Stringable...
        if ($v instanceof CommandSender) {
            return $v instanceof Player ? $v->getDisplayName() : $v->getName();
        }
        if (is_string($v) || $v instanceof Stringable || is_int($v) || is_float($v)) {
            return (string) $v;
        }
        throw new InvalidArgumentException(sprintf('Unknown template parameter type %s', get_debug_type($v)));
    }
}
