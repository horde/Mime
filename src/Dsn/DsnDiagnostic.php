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

use Horde\Mime\MimeException;

final readonly class DsnDiagnostic
{
    public function __construct(
        public string $type,
        public string $text,
    ) {
        $validator = new DsnFieldValidator();
        $validator->type($this->type, 'Diagnostic-Code');
        $validator->value($this->text, 'Diagnostic-Code');
    }

    public function fieldValue(): string
    {
        return $this->type . ';' . $this->text;
    }
}
