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

use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\InternationalizedMdn;
use Horde\Mime\MdnReportParser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(InternationalizedMdn::class)]
#[CoversClass(MdnReportParser::class)]
class InternationalizedMdnTest extends TestCase
{
    public function testGenerateAndParseUtf8Mdn(): void
    {
        $headers = (new HeaderCollection())
            ->withRaw('From', 'sender@example.com')
            ->withRaw('To', 'recipient@example.com')
            ->withRaw('Subject', 'Original message')
            ->withRaw('Date', 'Mon, 28 Apr 2026 10:00:00 +0000')
            ->withRaw('Message-ID', '<original@example.com>')
            ->withRaw('Disposition-Notification-To', 'sender@example.com')
            ->withRaw('Original-Recipient', 'δοκιμή@example.ελ');

        $mdn = new InternationalizedMdn($headers);
        $message = $mdn->generate(
            manualAction: true,
            manualSending: true,
            type: 'displayed',
            reportingUa: 'test.example',
            opts: ['from_addr' => 'παραλήπτης@example.ελ'],
            modifiers: ['error', 'warning'],
            errors: [
                'error' => 'Δεν ήταν δυνατή η εμφάνιση',
                'warning' => 'Προειδοποίηση',
            ],
        );

        $this->assertSame(
            'message/global-disposition-notification',
            $message->part->children[1]->fullType(),
        );
        $this->assertSame('message/global', $message->part->children[2]->fullType());

        $report = (new MdnReportParser())->parse($message->part->children[1]->body);

        $this->assertSame('δοκιμή@example.ελ', $report->originalRecipient?->mailbox?->bareAddress());
        $this->assertSame('παραλήπτης@example.ελ', $report->finalRecipient?->mailbox?->bareAddress());
        $this->assertSame(['Δεν ήταν δυνατή η εμφάνιση'], $report->errors);
        $this->assertSame(['Προειδοποίηση'], $report->warnings);
    }

    public function testTraditionalMdnRemainsTraditional(): void
    {
        $headers = (new HeaderCollection())
            ->withRaw('Disposition-Notification-To', 'sender@example.com');

        $message = (new \Horde\Mime\Mdn($headers))->generate(
            manualAction: true,
            manualSending: true,
            type: 'displayed',
            reportingUa: 'test.example',
            opts: ['from_addr' => 'recipient@example.com'],
        );

        $this->assertSame(
            'message/disposition-notification',
            $message->part->children[1]->fullType(),
        );
        $this->assertSame('message/rfc822', $message->part->children[2]->fullType());
    }
}
