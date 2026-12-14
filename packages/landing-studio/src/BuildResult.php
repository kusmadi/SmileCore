<?php

declare(strict_types=1);

namespace SmileCore\LandingStudio;

final class BuildResult
{
    /**
     * @param list<string> $files
     * @param list<string> $notes
     */
    public function __construct(
        public readonly string $output,
        public readonly int $pages,
        public readonly array $files,
        public readonly array $notes = [],
    ) {
    }
}
