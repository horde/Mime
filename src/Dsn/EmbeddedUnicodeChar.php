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

final readonly class EmbeddedUnicodeChar
{
    public function __construct(public int $codePoint)
    {
        self::validateCodePoint($this->codePoint);
    }

    public static function parse(string $value): self
    {
        if (preg_match('/^\\\\x\{([0-9A-Fa-f]{2,6})\}$/D', $value, $matches) !== 1) {
            throw new MimeException('Invalid EmbeddedUnicodeChar value.');
        }

        $codePoint = hexdec($matches[1]);
        self::validateCodePoint($codePoint);

        if ($codePoint === 0
            || ($codePoint < 0x80 && (new DsnAddressCodec())->isQchar($codePoint))) {
            throw new MimeException('EmbeddedUnicodeChar must encode a reserved character.');
        }

        return new self($codePoint);
    }

    public function __toString(): string
    {
        return sprintf('\\x{%X}', $this->codePoint);
    }

    private static function validateCodePoint(int $codePoint): void
    {
        if ($codePoint < 0
            || $codePoint > 0x10FFFF
            || ($codePoint >= 0xD800 && $codePoint <= 0xDFFF)) {
            throw new MimeException('Invalid Unicode scalar value.');
        }
    }
}
