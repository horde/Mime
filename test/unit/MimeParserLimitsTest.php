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

use Horde\Mime\MimeException;
use Horde\Mime\MimeParser;
use Horde\Mime\MimeParserConfig;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ValueError;

#[CoversClass(MimeParserConfig::class)]
#[CoversClass(MimeParser::class)]
class MimeParserLimitsTest extends TestCase
{
    public function testDecodedTransferSizeIsBounded(): void
    {
        $this->expectException(MimeException::class);

        MimeParser::parse(
            "MIME-Version: 1.0\r\n"
            . "Content-Type: application/octet-stream\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . base64_encode(str_repeat('x', 32)),
            new MimeParserConfig(maxDecodedTransferSize: 16),
        );
    }

    public function testNoBodyStillRejectsOversizedRawTransfer(): void
    {
        $this->expectException(MimeException::class);

        MimeParser::parse(
            "MIME-Version: 1.0\r\n"
            . "Content-Type: text/plain\r\n\r\n"
            . str_repeat('x', 17),
            new MimeParserConfig(
                noBody: true,
                maxDecodedTransferSize: 16,
            ),
        );
    }

    public function testNestingLimitIsConfigurable(): void
    {
        $part = MimeParser::parse(
            "MIME-Version: 1.0\r\n"
            . "Content-Type: multipart/mixed; boundary=outer\r\n\r\n"
            . "--outer\r\n"
            . "Content-Type: multipart/mixed; boundary=inner\r\n\r\n"
            . "--inner\r\nContent-Type: text/plain\r\n\r\nText\r\n"
            . "--inner--\r\n"
            . "--outer--\r\n",
            new MimeParserConfig(maxNestingLevel: 1),
        );

        $this->assertSame('multipart/mixed', $part->fullType());
        $this->assertSame('multipart/mixed', $part->children[0]->fullType());
        $this->assertSame([], $part->children[0]->children);
    }

    public function testReportNestingLimitIsSeparate(): void
    {
        $part = MimeParser::parse(
            "MIME-Version: 1.0\r\n"
            . "Content-Type: multipart/report; boundary=outer\r\n\r\n"
            . "--outer\r\n"
            . "Content-Type: multipart/report; boundary=inner\r\n\r\n"
            . "--inner--\r\n"
            . "--outer--\r\n",
            new MimeParserConfig(maxReportNestingLevel: 1),
        );

        $this->assertSame('multipart/report', $part->fullType());
        $this->assertSame('multipart/report', $part->children[0]->fullType());
        $this->assertSame([], $part->children[0]->children);
    }

    public function testLimitsMustBePositive(): void
    {
        $this->expectException(ValueError::class);

        new MimeParserConfig(maxNestingLevel: 0);
    }
}
