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

namespace Horde\Mime\Test;

use Horde\Mime\Dsn\DsnAddress;
use Horde\Mime\Dsn\DsnAddressCodec;
use Horde\Mime\Dsn\DsnAddressEncoding;
use Horde\Mime\Dsn\DsnAddressValidationMode;
use Horde\Mime\Dsn\EmbeddedUnicodeChar;
use Horde\Mime\Dsn\ServerCapabilities;
use Horde\Mime\MimeException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DsnAddress::class)]
#[CoversClass(DsnAddressCodec::class)]
#[CoversClass(EmbeddedUnicodeChar::class)]
class DsnAddressTest extends TestCase
{
    public function testNativeAddressRoundTrip(): void
    {
        $address = DsnAddress::parse('utf-8;δοκιμή@example.ελ');

        $this->assertSame('δοκιμή@example.ελ', $address->raw);
        $this->assertSame('δοκιμή@example.ελ', $address->mailbox?->bareAddress());
        $this->assertSame(
            'utf-8;δοκιμή@example.ελ',
            $address->toString(),
        );
    }

    public function testUnitextRoundTrip(): void
    {
        $value = "δοκιμή \\\x2B\x3D@example.ελ";
        $codec = new DsnAddressCodec();
        $encoded = $codec->encode($value, DsnAddressEncoding::Unitext);

        $this->assertStringContainsString('\\x{20}', $encoded);
        $this->assertStringContainsString('\\x{5C}', $encoded);
        $this->assertStringContainsString('\\x{2B}', $encoded);
        $this->assertStringContainsString('\\x{3D}', $encoded);
        $this->assertSame($value, $codec->decode($encoded, DsnAddressEncoding::Unitext));
    }

    public function testXtextIsAsciiOnly(): void
    {
        $codec = new DsnAddressCodec();
        $encoded = $codec->encode(
            'δοκιμή@example.ελ',
            DsnAddressEncoding::Xtext,
        );

        $this->assertSame(1, preg_match('/^[\x00-\x7F]*$/', $encoded));
        $this->assertSame(
            'δοκιμή@example.ελ',
            $codec->decode($encoded, DsnAddressEncoding::Xtext),
        );
    }

    public function testOrcptCapabilitySelection(): void
    {
        $address = DsnAddress::fromMailbox('δοκιμή@example.ελ');

        $this->assertSame(
            'utf-8;δοκιμή@example.ελ',
            $address->forOrcpt(new TestCapabilities(smtpUtf8: true)),
        );
        $this->assertSame(
            'utf-8;\\x{3D}δοκιμή@example.ελ',
            DsnAddress::fromMailbox('=δοκιμή@example.ελ')
                ->forOrcpt(new TestCapabilities(smtpUtf8: true)),
        );
        $this->assertStringStartsWith(
            'utf-8;\\x{3D}\\x{',
            DsnAddress::fromMailbox('=δοκιμή@example.ελ')
                ->forOrcpt(new TestCapabilities(smtpUtf8: false)),
        );
    }

    public function testTraditionalRfc822OrcptRemainsSupported(): void
    {
        $address = DsnAddress::parse('rfc822;recipient@example.com');

        $this->assertSame(
            'rfc822;recipient@example.com',
            $address->forOrcpt(new TestCapabilities(smtpUtf8: false)),
        );
    }

    public function testMalformedAddressCanBePreservedInLaxMode(): void
    {
        $address = DsnAddress::parse(
            'utf-8;not\\x{20}a\\x{20}mailbox',
            DsnAddressValidationMode::Lax,
        );

        $this->assertNull($address->mailbox);
        $this->assertSame('not\\x{20}a\\x{20}mailbox', $address->raw);
        $this->assertSame(
            'utf-8;not\\x{20}a\\x{20}mailbox',
            $address->toString(),
        );
    }

    public function testMalformedAddressIsRejectedInStrictMode(): void
    {
        $this->expectException(MimeException::class);

        DsnAddress::parse(
            'utf-8;not a mailbox',
            DsnAddressValidationMode::Strict,
        );
    }

    public function testInvalidEmbeddedUnicodeCharIsRejected(): void
    {
        $this->expectException(MimeException::class);

        EmbeddedUnicodeChar::parse('\\x{D800}');
    }

    public function testInvalidUtf8IsRejected(): void
    {
        $this->expectException(MimeException::class);

        (new DsnAddressCodec())->decode("\xFF@example.com", DsnAddressEncoding::Xtext);
    }
}

final readonly class TestCapabilities implements ServerCapabilities
{
    public function __construct(
        private bool $smtpUtf8,
        private bool $eightBit = false,
        private bool $binary = false,
    ) {}

    public function supportsSmtpUtf8(): bool
    {
        return $this->smtpUtf8;
    }

    public function supports8BitMime(): bool
    {
        return $this->eightBit;
    }

    public function supportsBinaryMime(): bool
    {
        return $this->binary;
    }
}
