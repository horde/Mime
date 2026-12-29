<?php

/**
 * Copyright 2026 The Horde Project (https://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see https://www.horde.org/licenses/lgpl21.
 *
 * @author    Ralf Lang <ralf.lang@horde.org>
 * @category  Horde
 * @license   https://www.horde.org/licenses/lgpl21 LGPL 2.1
 * @package   Mime
 */
declare(strict_types=1);

namespace Horde\Mime;

final readonly class MimeValidationResult
{
    public function __construct(
        public int $partCount,
        public bool $hasUtf8Headers,
    ) {}

    public function requiresSmtpUtf8(): bool
    {
        return $this->hasUtf8Headers;
    }

    public function merge(self $other): self
    {
        return new self(
            $this->partCount + $other->partCount,
            $this->hasUtf8Headers || $other->hasUtf8Headers,
        );
    }
}
