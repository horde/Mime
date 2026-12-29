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

use Horde\Mime\Dsn\DsnAddressValidationMode;
use Horde\Mime\Dsn\DsnReportConfig;
use Horde\Mime\Dsn\GlobalDeliveryStatusParser;
use Horde\Mime\MimeException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(GlobalDeliveryStatusParser::class)]
#[CoversClass(DsnReportConfig::class)]
class GlobalDeliveryStatusTest extends TestCase
{
    public function testParseAndRenderInternationalizedReport(): void
    {
        $body = implode("\r\n", [
            'Original-Envelope-Id: envelope-1',
            'Reporting-MTA: dns; mta.example',
            'Arrival-Date: Tue, 29 Dec 2026 17:00:00 +0000',
            '',
            'Original-Recipient: utf-8;δοκιμή@example.ελ',
            'Final-Recipient: utf-8;δοκιμή@example.ελ',
            'Action: failed',
            'Status: 5.1.1',
            'Remote-MTA: dns; remote.example',
            'Diagnostic-Code: smtp;550 No such user',
            'Localized-Diagnostic: el; Δεν υπάρχει χρήστης',
            'Localized-Diagnostic: de; Benutzer nicht gefunden',
            'Final-Log-ID: log-1',
            'X-Correlation-ID: abc',
            '',
        ]);

        $report = (new GlobalDeliveryStatusParser())->parse($body);

        $this->assertSame('mta.example', $report->perMessage->reportingMta);
        $this->assertCount(1, $report->recipients);
        $this->assertSame(
            'δοκιμή@example.ελ',
            $report->recipients[0]->finalRecipient->mailbox?->bareAddress(),
        );
        $this->assertCount(2, $report->recipients[0]->localizedDiagnostics);
        $this->assertStringContainsString(
            'Localized-Diagnostic: de;Benutzer nicht gefunden',
            $report->toString(),
        );
        $this->assertStringContainsString('X-Correlation-ID: abc', $report->toString());
    }

    public function testRequiredRecipientFieldsAreEnforced(): void
    {
        $this->expectException(MimeException::class);

        (new GlobalDeliveryStatusParser())->parse(
            "Reporting-MTA: dns; mta.example\r\n\r\n"
            . "Final-Recipient: utf-8;δοκιμή@example.ελ\r\n"
            . "Status: 5.1.1\r\n",
        );
    }

    public function testStrictModeChecksFieldOrder(): void
    {
        $this->expectException(MimeException::class);

        (new GlobalDeliveryStatusParser())->parse(
            "Reporting-MTA: dns; mta.example\r\n\r\n"
            . "Status: 5.1.1\r\n"
            . "Action: failed\r\n"
            . "Final-Recipient: utf-8;δοκιμή@example.ελ\r\n",
            new DsnReportConfig(validation: DsnAddressValidationMode::Strict),
        );
    }

    public function testDuplicateLocalizedLanguageIsRejected(): void
    {
        $this->expectException(MimeException::class);

        (new GlobalDeliveryStatusParser())->parse(
            "Reporting-MTA: dns; mta.example\r\n\r\n"
            . "Final-Recipient: utf-8;δοκιμή@example.ελ\r\n"
            . "Action: failed\r\n"
            . "Status: 5.1.1\r\n"
            . "Localized-Diagnostic: el; one\r\n"
            . "Localized-Diagnostic: EL; two\r\n",
        );
    }

    public function testInvalidStatusAndLanguageAreRejected(): void
    {
        $this->expectException(MimeException::class);

        (new GlobalDeliveryStatusParser())->parse(
            "Reporting-MTA: dns; mta.example\r\n\r\n"
            . "Final-Recipient: utf-8;δοκιμή@example.ελ\r\n"
            . "Action: failed\r\n"
            . "Status: 6.1.1\r\n",
        );
    }

    public function testInvalidLanguageTagIsRejected(): void
    {
        $this->expectException(MimeException::class);

        (new GlobalDeliveryStatusParser())->parse(
            "Reporting-MTA: dns; mta.example\r\n\r\n"
            . "Final-Recipient: utf-8;δοκιμή@example.ελ\r\n"
            . "Action: failed\r\n"
            . "Status: 5.1.1\r\n"
            . "Localized-Diagnostic: not a language; text\r\n",
        );
    }
}
