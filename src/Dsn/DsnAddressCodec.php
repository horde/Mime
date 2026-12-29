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

use Horde\Mail\Rfc822\Address;
use Horde\Mail\Rfc822\Rfc822Parser;
use Horde\Mail\Rfc822\Rfc822ParserConfig;
use Horde\Mail\Rfc822\ValidationMode;
use Horde\Mime\MimeException;
use Throwable;

final class DsnAddressCodec
{
    public function encode(
        string $address,
        DsnAddressEncoding $encoding,
    ): string {
        self::assertUtf8($address);

        if ($encoding === DsnAddressEncoding::Native) {
            self::parseMailbox($address);

            return $address;
        }

        $result = '';
        foreach (self::characters($address) as $character) {
            $codePoint = self::codePoint($character);
            if (self::isQchar($codePoint)) {
                $result .= $character;
                continue;
            }

            if ($encoding === DsnAddressEncoding::Unitext
                && $codePoint > 0x7F) {
                $result .= $character;
                continue;
            }

            $result .= new EmbeddedUnicodeChar($codePoint);
        }

        return $result;
    }

    public function decode(
        string $encoded,
        DsnAddressEncoding $encoding,
    ): string {
        if ($encoding === DsnAddressEncoding::Native) {
            self::assertUtf8($encoded);
            self::parseMailbox($encoded);

            return $encoded;
        }

        if ($encoding === DsnAddressEncoding::Xtext
            && preg_match('/[^\x00-\x7F]/', $encoded) === 1) {
            throw new MimeException('xtext address contains non-ASCII data.');
        }

        self::assertUtf8($encoded);
        $result = '';
        $length = strlen($encoded);

        for ($offset = 0; $offset < $length;) {
            if (substr($encoded, $offset, 3) === '\\x{') {
                $end = strpos($encoded, '}', $offset + 3);
                if ($end === false) {
                    throw new MimeException('Malformed EmbeddedUnicodeChar value.');
                }

                $escape = substr($encoded, $offset, $end - $offset + 1);
                $embedded = EmbeddedUnicodeChar::parse($escape);
                $result .= self::fromCodePoint($embedded->codePoint);
                $offset = $end + 1;
                continue;
            }

            $character = self::nextCharacter($encoded, $offset);
            $codePoint = self::codePoint($character);
            if (!self::isQchar($codePoint)
                && !($encoding === DsnAddressEncoding::Unitext && $codePoint > 0x7F)) {
                throw new MimeException('Address contains unencoded reserved characters.');
            }

            $result .= $character;
            $offset += strlen($character);
        }

        return $result;
    }

    public function isQchar(int $codePoint): bool
    {
        return ($codePoint >= 0x21 && $codePoint <= 0x2A)
            || ($codePoint >= 0x2C && $codePoint <= 0x3C)
            || ($codePoint >= 0x3E && $codePoint <= 0x5B)
            || ($codePoint >= 0x5D && $codePoint <= 0x7E);
    }

    public function parseMailbox(string $address): Address
    {
        self::assertUtf8($address);

        try {
            $list = (new Rfc822Parser())->parseAddressList(
                $address,
                new Rfc822ParserConfig(validation: ValidationMode::Eai),
            );
        } catch (Throwable $e) {
            throw new MimeException('Invalid UTF-8 mailbox.', 0, $e);
        }

        $addresses = $list->addresses();
        if (count($addresses) !== 1 || $list->groups() !== []) {
            throw new MimeException('Address value must contain one mailbox.');
        }

        return $addresses[0];
    }

    private static function assertUtf8(string $value): void
    {
        if (preg_match('//u', $value) !== 1) {
            throw new MimeException('Address value is not valid UTF-8.');
        }
    }

    /**
     * @return list<string>
     */
    private static function characters(string $value): array
    {
        preg_match_all('/./us', $value, $matches);

        return $matches[0];
    }

    private static function nextCharacter(string $value, int $offset): string
    {
        preg_match('/./us', substr($value, $offset), $matches);

        return $matches[0] ?? throw new MimeException('Invalid UTF-8 character.');
    }

    private static function codePoint(string $character): int
    {
        $bytes = unpack('C*', $character);
        $first = $bytes[1];

        return match (strlen($character)) {
            1 => $first,
            2 => (($first & 0x1F) << 6) | ($bytes[2] & 0x3F),
            3 => (($first & 0x0F) << 12)
                | (($bytes[2] & 0x3F) << 6)
                | ($bytes[3] & 0x3F),
            4 => (($first & 0x07) << 18)
                | (($bytes[2] & 0x3F) << 12)
                | (($bytes[3] & 0x3F) << 6)
                | ($bytes[4] & 0x3F),
            default => throw new MimeException('Invalid UTF-8 character.'),
        };
    }

    private static function fromCodePoint(int $codePoint): string
    {
        if ($codePoint <= 0x7F) {
            return chr($codePoint);
        }
        if ($codePoint <= 0x7FF) {
            return pack('C*', 0xC0 | ($codePoint >> 6), 0x80 | ($codePoint & 0x3F));
        }
        if ($codePoint <= 0xFFFF) {
            return pack(
                'C*',
                0xE0 | ($codePoint >> 12),
                0x80 | (($codePoint >> 6) & 0x3F),
                0x80 | ($codePoint & 0x3F),
            );
        }

        return pack(
            'C*',
            0xF0 | ($codePoint >> 18),
            0x80 | (($codePoint >> 12) & 0x3F),
            0x80 | (($codePoint >> 6) & 0x3F),
            0x80 | ($codePoint & 0x3F),
        );
    }
}
