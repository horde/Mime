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

use Horde\Mime\Dsn\DsnReportPartSelector;
use Horde\Mime\Dsn\GlobalDeliveryStatusBuilder;
use Horde\Mime\Dsn\SmtpRecipientResult;
use Horde\Mime\Dsn\DsnAddress;
use Horde\Mime\MimeException;
use Horde\Mime\MdnReport;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SmtpRecipientResult::class)]
#[CoversClass(GlobalDeliveryStatusBuilder::class)]
#[CoversClass(DsnReportPartSelector::class)]
class SmtpDsnTest extends TestCase
{
    public function testBuildsReportFromSmtpResults(): void
    {
        $report = (new GlobalDeliveryStatusBuilder('mx.example.test'))
            ->fromSmtpResults([
                new SmtpRecipientResult(
                    recipient: DsnAddress::fromMailbox('δοκιμή@example.ελ'),
                    smtpCode: 550,
                    enhancedStatus: '5.1.1',
                    diagnostic: 'user unknown',
                ),
            ]);

        $this->assertSame('dns', $report->perMessage->reportingMtaType);
        $this->assertSame('failed', $report->recipients[0]->action);
        $this->assertSame('smtp;user unknown', $report->recipients[0]->diagnostic?->fieldValue());
    }

    public function testSelectorFallsBackToBase64OnSevenBitPath(): void
    {
        $report = (new GlobalDeliveryStatusBuilder('mx.example.test'))
            ->fromSmtpResults([
                new SmtpRecipientResult(
                    recipient: DsnAddress::fromMailbox('δοκιμή@example.ελ'),
                    smtpCode: 550,
                    enhancedStatus: '5.1.1',
                    diagnostic: 'άγνωστος χρήστης',
                ),
            ]);

        $output = (new DsnReportPartSelector())->select(
            $report,
            new TestCapabilities(smtpUtf8: false),
        );

        $this->assertTrue($output->requirements->smtpUtf8);
        $this->assertFalse($output->requirements->eightBitMime);
        $this->assertStringContainsString('Content-Transfer-Encoding: base64', $output->bytes);
    }

    public function testSelectorUsesEightBitWhenAvailable(): void
    {
        $report = (new GlobalDeliveryStatusBuilder('mx.example.test'))
            ->fromSmtpResults([
                new SmtpRecipientResult(
                    recipient: DsnAddress::fromMailbox('δοκιμή@example.ελ'),
                    smtpCode: 250,
                    enhancedStatus: '2.0.0',
                    diagnostic: 'delivered',
                ),
            ]);

        $output = (new DsnReportPartSelector())->select(
            $report,
            new TestCapabilities(smtpUtf8: true, eightBit: true),
        );

        $this->assertTrue($output->requirements->smtpUtf8);
        $this->assertTrue($output->requirements->eightBitMime);
        $this->assertStringContainsString('Content-Transfer-Encoding: 8bit', $output->bytes);
    }

    public function testOutputRejectsUnsupportedCapabilities(): void
    {
        $report = (new GlobalDeliveryStatusBuilder('mx.example.test'))
            ->fromSmtpResults([
                new SmtpRecipientResult(
                    recipient: DsnAddress::fromMailbox('δοκιμή@example.ελ'),
                    smtpCode: 550,
                    enhancedStatus: '5.1.1',
                    diagnostic: 'άγνωστος χρήστης',
                ),
            ]);
        $output = (new DsnReportPartSelector())->select(
            $report,
            new TestCapabilities(smtpUtf8: false),
        );

        $this->expectException(MimeException::class);
        $output->assertSupported(new TestCapabilities(smtpUtf8: false));
    }

    public function testSelectorSupportsInternationalizedMdn(): void
    {
        $output = (new DsnReportPartSelector())->selectMdn(
            new MdnReport(
                reportingUa: 'ua.example.test',
                disposition: 'displayed',
                failures: ['παράδειγμα'],
            ),
            new TestCapabilities(smtpUtf8: true, eightBit: true),
        );

        $this->assertStringContainsString(
            'Content-Type: message/global-disposition-notification',
            $output->bytes,
        );
        $this->assertTrue($output->requirements->eightBitMime);
    }
}
