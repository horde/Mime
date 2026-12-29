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

namespace Horde\Mime\Dsn;

use ValueError;

final readonly class DsnReportConfig
{
    public function __construct(
        public DsnAddressValidationMode $validation = DsnAddressValidationMode::Lax,
        public int $maxRecipientBlocks = 100,
        public int $maxFieldLength = 998,
    ) {
        if ($this->maxRecipientBlocks < 1 || $this->maxFieldLength < 1) {
            throw new ValueError('DSN report limits must be positive.');
        }
    }
}
