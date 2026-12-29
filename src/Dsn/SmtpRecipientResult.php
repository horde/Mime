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

final readonly class SmtpRecipientResult
{
    public function __construct(
        public DsnAddress $recipient,
        public int $smtpCode,
        public string $enhancedStatus,
        public string $diagnostic,
    ) {
        if ($this->smtpCode < 200 || $this->smtpCode > 599) {
            throw new MimeException('SMTP status code must be between 200 and 599.');
        }
        if (preg_match('/^[245]\.[0-7]\.[0-9]+$/', $this->enhancedStatus) !== 1) {
            throw new MimeException('Invalid enhanced SMTP status.');
        }
        if (preg_match('/[\x00\r\n]/', $this->diagnostic) === 1) {
            throw new MimeException('SMTP diagnostic contains forbidden control characters.');
        }
    }

    public function action(): string
    {
        return match (intdiv($this->smtpCode, 100)) {
            2 => 'delivered',
            4 => 'delayed',
            5 => 'failed',
            default => 'relayed',
        };
    }
}
