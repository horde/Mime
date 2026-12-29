<?php

/**
 * Copyright 2026 The Horde Project (https://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see https://www.horde.org/licenses/lgpl21.
 *
 * @category  Horde
 * @author    Ralf Lang <ralf.lang@horde.org>
 * @license   https://www.horde.org/licenses/lgpl21 LGPL 2.1
 * @package   Mime
 */

declare(strict_types=1);

namespace Horde\Mime\Dsn;

use Horde\Mail\Rfc822\Address;
use Horde\Mime\MimeException;

final readonly class DsnAddress
{
    public function __construct(
        public string $addressType,
        public string $raw,
        public ?Address $mailbox,
        public DsnAddressEncoding $encoding,
    ) {
        if (!in_array(strtolower($this->addressType), ['rfc822', 'utf-8'], true)) {
            throw new MimeException('Unsupported DSN address type.');
        }
    }

    public static function fromMailbox(string $mailbox, string $addressType = 'utf-8'): self
    {
        $codec = new DsnAddressCodec();
        $address = $codec->parseMailbox($mailbox);

        return new self($addressType, $mailbox, $address, DsnAddressEncoding::Native);
    }

    public static function parse(
        string $value,
        DsnAddressValidationMode $mode = DsnAddressValidationMode::Lax,
    ): self {
        $separator = strpos($value, ';');
        if ($separator === false) {
            throw new MimeException('Invalid DSN address type value.');
        }

        $addressType = trim(substr($value, 0, $separator));
        if (!in_array(strtolower($addressType), ['rfc822', 'utf-8'], true)) {
            throw new MimeException('Unsupported DSN address type.');
        }
        $raw = substr($value, $separator + 1);
        if ($raw === '') {
            throw new MimeException('UTF-8 address value must not be empty.');
        }

        $encoding = strcasecmp($addressType, 'utf-8') === 0
            ? self::detectEncoding($raw)
            : DsnAddressEncoding::Native;
        $codec = new DsnAddressCodec();
        try {
            $decoded = $codec->decode($raw, $encoding);
            $mailbox = $codec->parseMailbox($decoded);
        } catch (MimeException $e) {
            if ($mode === DsnAddressValidationMode::Strict) {
                throw $e;
            }

            $mailbox = null;
        }

        return new self($addressType, $raw, $mailbox, $encoding);
    }

    public function encoded(DsnAddressEncoding $encoding): string
    {
        if ($this->mailbox === null) {
            if ($encoding !== $this->encoding) {
                throw new MimeException('Cannot re-encode an invalid UTF-8 address.');
            }

            return $this->raw;
        }

        return (new DsnAddressCodec())->encode(
            $this->mailbox->bareAddress(),
            $encoding,
        );
    }

    public function toString(?DsnAddressEncoding $encoding = null): string
    {
        $encoding ??= $this->mailbox === null
            ? $this->encoding
            : DsnAddressEncoding::Native;

        return $this->addressType . ';' . $this->encoded($encoding);
    }

    public function forOrcpt(ServerCapabilities $capabilities): string
    {
        if ($this->mailbox === null) {
            throw new MimeException('Cannot serialize an invalid address for ORCPT.');
        }

        $native = $this->mailbox->bareAddress();
        if ($capabilities->supportsSmtpUtf8()
            && self::isOrcptSafe($native)) {
            return $this->addressType . ';' . $native;
        }

        return $this->toString(
            $capabilities->supportsSmtpUtf8()
                ? DsnAddressEncoding::Unitext
                : DsnAddressEncoding::Xtext,
        );
    }

    private static function detectEncoding(string $value): DsnAddressEncoding
    {
        if (!str_contains($value, '\\x{')) {
            return DsnAddressEncoding::Native;
        }

        return preg_match('/[^\x00-\x7F]/', $value) === 1
            ? DsnAddressEncoding::Unitext
            : DsnAddressEncoding::Xtext;
    }

    private static function isOrcptSafe(string $value): bool
    {
        return preg_match('/[\x00-\x20\\\\+=\x7F]/', $value) !== 1;
    }
}
