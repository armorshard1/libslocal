<?php

declare(strict_types=1);

namespace armorshard\libslocal\renderer;

use Override;
use pocketmine\plugin\Plugin;
use SOFe\InfoAPI\InfoAPI;

final class InfoApiMessageRenderer implements MessageRenderer {
    public function __construct(
        private readonly Plugin $plugin,
    ) {}

    /**
     * @param array<string, mixed> $params
     */
    #[Override]
    public function render(string $template, array $params = []): string {
        return InfoAPI::render($this->plugin, $template, $params);
    }
}
