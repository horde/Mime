<?php

/**
 * Copyright 2012-2026 The Horde Project (https://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see https://www.horde.org/licenses/lgpl21.
 *
 * @author    Michael Slusarz <slusarz@horde.org>
 * @category  Horde
 * @license   https://www.horde.org/licenses/lgpl21 LGPL 2.1
 * @package   Mime
 */

declare(strict_types=1);

namespace Horde\Mime\Headers;

use Horde\Mail\Rfc2047;
use Horde\Mime\Rfc6532Mode;

final readonly class Subject implements HeaderElement
{
    use SingleValueHeader;

    public function __construct(
        private string $headerName,
        private string $headerValue,
    ) {}

    public function name(): string
    {
        return $this->headerName;
    }

    public function sendEncode(
        string $charset = 'UTF-8',
        Rfc6532Mode $mode = Rfc6532Mode::Legacy,
    ): array
    {
        if ($mode === Rfc6532Mode::Enabled
            && preg_match('//u', $this->headerValue)
            && preg_match('/[^\x00-\x7F]/', $this->headerValue)) {
            return [$this->headerName . ': ' . $this->headerValue];
        }

        return [$this->headerName . ': ' . Rfc2047::encode($this->headerValue, $charset)];
    }

    public static function handles(): array
    {
        return ['subject'];
    }
}
