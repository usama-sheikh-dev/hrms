<?php

namespace App\Data;

class NvqfSystemSwitchTarget
{
    public function __construct(
        public int $systemId,
        public string $slug,
        public string $name,
        public string $url,
        public bool $usesSso,
    ) {}
}
