<?php

declare(strict_types=1);

namespace armorshard\libslocal\translator;

use armorshard\libslocal\locale\Locale;
use armorshard\libslocal\renderer\MessageRenderer;
use pocketmine\command\CommandSender;

/**
 * @api
 */
interface Translator {
    public function getDefaultLocale(): Locale;

    public function getMessageRenderer(): MessageRenderer;

    /**
     * @param array<string, mixed> $params
     */
    public function translate(Locale|CommandSender $localeOrSender, string $messageKey, array $params = []): string;
}
