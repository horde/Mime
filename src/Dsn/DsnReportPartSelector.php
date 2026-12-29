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

use Horde\Mime\Encoding\EncodingDetector;
use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\MdnReport;
use Horde\Mime\MessageRenderer;
use Horde\Mime\Part;
use Horde\Mime\Rfc6532Mode;
use Horde\Mime\Headers\ContentType;

final class DsnReportPartSelector
{
    public function select(
        GlobalDeliveryStatus $report,
        ServerCapabilities $capabilities,
    ): DsnReportOutput {
        return $this->selectBody(
            $report->toString(),
            'message/global-delivery-status',
            $capabilities,
        );
    }

    public function selectMdn(
        MdnReport $report,
        ServerCapabilities $capabilities,
    ): DsnReportOutput {
        return $this->selectBody(
            $report->toString(),
            'message/global-disposition-notification',
            $capabilities,
        );
    }

    private function selectBody(
        string $body,
        string $contentType,
        ServerCapabilities $capabilities,
    ): DsnReportOutput {
        $detected = EncodingDetector::detect($body);
        $mask = EncodingDetector::ALLOW_7BIT;
        if ($capabilities->supports8BitMime()) {
            $mask |= EncodingDetector::ALLOW_8BIT;
        }
        if ($capabilities->supportsBinaryMime()) {
            $mask |= EncodingDetector::ALLOW_BINARY;
        }

        $part = new Part(
            headers: (new HeaderCollection())->with(
                new ContentType('Content-Type', $contentType),
            ),
            body: $body,
        );
        $bytes = MessageRenderer::renderHeaders(
            $part,
            new HeaderCollection(),
            encodingMask: $mask,
            mode: Rfc6532Mode::Enabled,
        ) . "\r\n" . MessageRenderer::renderBody(
            $part,
            encodingMask: $mask,
            mode: Rfc6532Mode::Enabled,
        );
        $encoding = EncodingDetector::recommend($detected, 'message', $mask);

        return new DsnReportOutput(
            bytes: $bytes,
            requirements: new DsnTransportRequirements(
                smtpUtf8: preg_match('/[^\x00-\x7F]/', $body) === 1,
                eightBitMime: $encoding->value === '8bit',
                binaryMime: $encoding->value === 'binary',
            ),
        );
    }
}
