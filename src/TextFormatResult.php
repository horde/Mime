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

/**
 * Result DTO returned by TextFormatter implementations.
 *
 * @param string               $text   The (possibly reformatted) text.
 * @param array<string,string> $params Extra Content-Type parameters to set (e.g. format, delsp).
 */
final readonly class TextFormatResult
{
    public function __construct(
        public string $text,
        public array $params = [],
    ) {}
}
