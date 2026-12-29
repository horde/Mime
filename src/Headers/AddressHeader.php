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

namespace Horde\Mime\Headers;

use Horde\Mail\Rfc822\AddressList;
use Horde\Mail\Rfc822\Rfc822Parser;
use Horde\Mail\Rfc822\Rfc822ParserConfig;
use Horde\Mail\Rfc822\ValidationMode;

trait AddressHeader
{
    public function addressList(): AddressList
    {
        $parser = new Rfc822Parser();

        return $parser->parseAddressList(
            $this->value(),
            new Rfc822ParserConfig(validation: ValidationMode::Eai),
        );
    }
}
