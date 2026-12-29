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

final readonly class DsnTransportRequirements
{
    public function __construct(
        public bool $smtpUtf8,
        public bool $eightBitMime,
        public bool $binaryMime,
    ) {}

    public function isSevenBitOnly(): bool
    {
        return !$this->smtpUtf8 && !$this->eightBitMime && !$this->binaryMime;
    }

    public function assertSupported(ServerCapabilities $capabilities): void
    {
        if ($this->smtpUtf8 && !$capabilities->supportsSmtpUtf8()) {
            throw new MimeException('The report requires SMTPUTF8.');
        }
        if ($this->eightBitMime && !$capabilities->supports8BitMime()) {
            throw new MimeException('The report requires 8BITMIME.');
        }
        if ($this->binaryMime && !$capabilities->supportsBinaryMime()) {
            throw new MimeException('The report requires BINARYMIME.');
        }
    }
}
