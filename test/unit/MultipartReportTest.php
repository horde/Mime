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

use Horde\Mime\Encoding\EncodingDetector;
use Horde\Mime\MessageRenderer;
use Horde\Mime\MimeException;
use Horde\Mime\MimeParser;
use Horde\Mime\MimeParserConfig;
use Horde\Mime\MultipartReportValidator;
use Horde\Mime\PartBuilder;
use Horde\Mime\ReportValidationMode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(MultipartReportValidator::class)]
#[CoversClass(ReportValidationMode::class)]
class MultipartReportTest extends TestCase
{
    #[DataProvider('deliveryStatusCombinations')]
    public function testStrictParserAcceptsDeliveryStatusCombinations(
        string $secondType,
        string $thirdType,
    ): void {
        $part = MimeParser::parse(
            $this->reportMessage($secondType, $thirdType),
            new MimeParserConfig(
                reportValidation: ReportValidationMode::Strict,
            ),
        );

        $this->assertSame('multipart/report', $part->fullType());
        $this->assertSame($secondType, $part->children[1]->fullType());
        $this->assertSame($thirdType, $part->children[2]->fullType());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function deliveryStatusCombinations(): iterable
    {
        foreach ([
            'message/delivery-status',
            'message/global-delivery-status',
        ] as $second) {
            foreach ([
                'message/rfc822',
                'message/global',
                'text/rfc822-headers',
            ] as $third) {
                yield $second . ' + ' . $third => [$second, $third];
            }
        }
    }

    public function testGlobalHeadersCannotHaveCharset(): void
    {
        $this->expectException(MimeException::class);

        MimeParser::parse(
            $this->reportMessage(
                'message/global-delivery-status',
                'message/global-headers',
                thirdParams: '; charset=utf-8',
            ),
            new MimeParserConfig(reportValidation: ReportValidationMode::Strict),
        );
    }

    public function testLaxModePreservesExistingGenericParsing(): void
    {
        $part = MimeParser::parse(
            $this->reportMessage(
                'message/global-delivery-status',
                'message/global-headers',
                thirdParams: '; charset=utf-8',
            ),
        );

        $this->assertSame('message/global-headers', $part->children[2]->fullType());
    }

    public function testGlobalDeliveryStatusUses8bitWhenAllowed(): void
    {
        $part = (new PartBuilder())
            ->setContentType('message/global-delivery-status')
            ->setBody("δοκιμή\r\n")
            ->build();

        $this->assertSame(
            "δοκιμή\r\n",
            MessageRenderer::renderBody(
                $part,
                encodingMask: EncodingDetector::ALLOW_7BIT | EncodingDetector::ALLOW_8BIT,
            ),
        );
        $this->assertSame(
            base64_encode("δοκιμή\r\n"),
            rtrim(MessageRenderer::renderBody($part)),
        );
    }

    public function testGlobalHeadersCharsetIsRejectedWhenRendering(): void
    {
        $part = (new PartBuilder())
            ->setContentType('message/global-headers', ['charset' => 'utf-8'])
            ->setBody("Subject: δοκιμή\r\n")
            ->build();

        $this->expectException(MimeException::class);
        MessageRenderer::renderBody($part);
    }

    /**
     * @param string $thirdParams Content-Type parameters for the third part.
     */
    private function reportMessage(
        string $secondType,
        string $thirdType,
        string $thirdParams = '',
    ): string {
        $boundary = 'report-boundary';
        $thirdContentType = $thirdType . $thirdParams;
        $thirdBody = match ($thirdType) {
            'message/rfc822', 'message/global' => "From: sender@example.com\r\n\r\nBody",
            default => "Subject: UTF-8 δοκιμή\r\n",
        };

        return "MIME-Version: 1.0\r\n"
            . "Content-Type: multipart/report; report-type=delivery-status; boundary=\"{$boundary}\"\r\n"
            . "\r\n"
            . "--{$boundary}\r\n"
            . "Content-Type: text/plain\r\n\r\n"
            . "Report\r\n"
            . "--{$boundary}\r\n"
            . "Content-Type: {$secondType}\r\n\r\n"
            . "Reporting-MTA: dns; mta.example\r\n\r\n"
            . "--{$boundary}\r\n"
            . "Content-Type: {$thirdContentType}\r\n\r\n"
            . $thirdBody . "\r\n"
            . "--{$boundary}--\r\n";
    }
}
