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
 * Configuration DTO for the MIME parser.
 */
final readonly class MimeParserConfig
{
    public function __construct(
        /** Treat input as MIME even without MIME-Version header. */
        public bool $forceMime = false,
        /** Skip loading body content. Only populate sizeHint. */
        public bool $noBody = false,
        /** Apply strict RFC 6532 header validation while parsing. */
        public bool $strictHeaders = false,
    ) {}
}
