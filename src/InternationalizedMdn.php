<?php

/**
 * Copyright 2026 The Horde Project (https://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see https://www.horde.org/licenses/lgpl21 LGPL 2.1.
 *
 * @author    Ralf Lang <ralf.lang@horde.org>
 * @category  Horde
 * @license   https://www.horde.org/licenses/lgpl21 LGPL 2.1
 * @package   Mime
 */

declare(strict_types=1);

namespace Horde\Mime;

use Horde\Mime\Dsn\DsnFieldValidator;

final class InternationalizedMdn extends Mdn
{
    protected function machineContentType(): string
    {
        return 'message/global-disposition-notification';
    }

    protected function originalContentType(): string
    {
        return 'message/global';
    }

    protected function machineAddressType(): string
    {
        return 'utf-8';
    }

    protected function machineTextValue(string $value): string
    {
        $validator = new DsnFieldValidator();
        $validator->value($value, 'MDN diagnostic field');

        return $value;
    }
}
