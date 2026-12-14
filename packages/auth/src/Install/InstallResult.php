<?php

declare(strict_types=1);

namespace SmileCore\Auth\Install;

final class InstallResult
{
    /**
     * @param list<string> $written
     * @param list<string> $skipped
     * @param list<string> $merged
     */
    public function __construct(
        public readonly array $written,
        public readonly array $skipped,
        public readonly array $merged,
    ) {
    }
}
