<?php

declare(strict_types=1);

namespace armorshard\libslocal\renderer;

interface MessageRenderer {
    /**
     * @param array<string, mixed> $params
     */
    public function render(string $template, array $params = []): string;
}
