<?php

declare(strict_types=1);

namespace armorshard\libslocal\translator;

use armorshard\libslocal\locale\Locale;
use armorshard\libslocal\renderer\MessageRenderer;
use Logger;
use Override;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

use function explode;
use function is_array;
use function is_string;
use function sprintf;

/**
 * @phpstan-type StringArr array<string, string|StringArr>
 */
final class ArrayTranslator implements Translator {
    /** @var array<string, array<string, string>> */
    private array $nestedCache = [];

    /**
     * Example:
     * ```php
     * $a = ['en_US' => ['msg1' => 'Hello {player}!', 'category' => ['msg' => 'Test']]];
     * $defaultLocale = Locale::en_US;
     * $renderer = new MessageRenderer();
     * $logger = new SimpleLogger();
     * new ArrayTranslator($a, $defaultLocale, $renderer, $logger);
     * ```
     *
     * @param StringArr $config The array should have locale names as keys
     * (e.g. 'en_US'), and arrays mapping message keys to localized messages
     * as values. Nesting is possible (see example above). Note that if the
     * message keys contain a dot, the behaviour of this class is undefined.
     */
    public function __construct(
        private readonly array $config,
        private readonly Locale $defaultLocale,
        private readonly MessageRenderer $messageRenderer,
        private readonly Logger $logger,
    ) {}

    #[Override]
    public function getDefaultLocale(): Locale {
        return $this->defaultLocale;
    }

    #[Override]
    public function getMessageRenderer(): MessageRenderer {
        return $this->messageRenderer;
    }

    public function getNested(Locale $locale, string $messageKey): ?string {
        $base = $this->config[$locale->value] ?? null;
        if ($base === null) {
            return null;
        }

        $cache = $this->nestedCache[$locale->value][$messageKey] ?? null;
        if ($cache !== null) {
            return $cache;
        }

        foreach (explode('.', $messageKey) as $keyComponent) {
            if (!is_array($base) || !isset($base[$keyComponent])) {
                return null;
            }
            $base = $base[$keyComponent];
        }

        return is_string($base) ? ($this->nestedCache[$locale->value][$messageKey] = $base) : null;
    }

    /**
     * @param array<string, mixed> $params
     */
    #[Override]
    public function translate(Locale|CommandSender $localeOrSender, string $messageKey, array $params = []): string {
        if ($localeOrSender instanceof CommandSender) {
            $locale = $localeOrSender instanceof Player
                ? Locale::tryFrom($localeOrSender->getLocale()) ?? $this->defaultLocale
                : $this->defaultLocale;
        } else {
            $locale = $localeOrSender;
        }
        $v = $this->getNested($locale, $messageKey);
        if ($v !== null) {
            return $this->messageRenderer->render($v, $params);
        }
        $this->logger->warning(sprintf(
            'Message with key "%s" was not found in locale %s',
            $messageKey,
            $locale->value,
        ));
        $v = $this->getNested($this->defaultLocale, $messageKey);
        if ($v !== null) {
            return $this->messageRenderer->render($v, $params);
        }
        $this->logger->error(sprintf(
            'Message with key "%s" was not found in default locale %s',
            $messageKey,
            $this->defaultLocale->value,
        ));
        return $messageKey;
    }
}
