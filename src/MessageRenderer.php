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

namespace Horde\Mime;

use Horde\Mime\Encoding\EncodingDetector;
use Horde\Mime\Encoding\TransferEncoder;
use Horde\Mime\Headers\ContentTransferEncoding;
use Horde\Mime\Headers\ContentType;
use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Headers\MimeVersion;

/**
 * Serializes an immutable Part tree to RFC 2822/2045 format.
 *
 * This class handles rendering only.
 * The caller is responsible for passing the rendered output to a
 * Mail Transport.
 */
final class MessageRenderer
{
    private const RFC_EOL = "\r\n";
    private const PREAMBLE = 'This is a MIME message.';

    /**
     * Render a complete RFC 2822 message (headers + body).
     */
    public static function render(
        Part $part,
        HeaderCollection $messageHeaders,
        string $eol = self::RFC_EOL,
        int $encodingMask = EncodingDetector::ALLOW_7BIT,
        Rfc6532Mode $mode = Rfc6532Mode::Legacy,
    ): string {
        $headers = self::renderHeaders($part, $messageHeaders, $eol, $encodingMask, $mode);
        $body = self::renderBody($part, $eol, $encodingMask, $mode);

        return $headers . $eol . $body;
    }

    /**
     * Render only the MIME body. No message level headers.
     * This is what gets passed to a Transport's $body parameter.
     */
    public static function renderBody(
        Part $part,
        string $eol = self::RFC_EOL,
        int $encodingMask = EncodingDetector::ALLOW_7BIT,
        Rfc6532Mode $mode = Rfc6532Mode::Legacy,
    ): string {
        (new MultipartReportValidator())->validatePart($part);

        if ($part->primaryType() === 'message'
            && in_array($part->subType(), ['rfc822', 'global'], true)
            && isset($part->children[0])) {
            return self::renderEmbeddedMessageBody($part, $eol, $encodingMask, $mode);
        }

        if ($part->isMultipart()) {
            return self::renderMultipartBody($part, $eol, $encodingMask, $mode);
        }

        return self::renderLeafBody($part, $eol, $encodingMask);
    }

    /**
     * Render message level headers as a string.
     * Ensures MIME-Version and Content-Type are present.
     */
    public static function renderHeaders(
        Part $part,
        HeaderCollection $messageHeaders,
        string $eol = self::RFC_EOL,
        int $encodingMask = EncodingDetector::ALLOW_7BIT,
        Rfc6532Mode $mode = Rfc6532Mode::Legacy,
    ): string {
        $headers = self::prepareMessageHeaders($part, $messageHeaders, $encodingMask);

        return $headers->toString($eol, $mode) . $eol;
    }

    /**
     * Export headers as array suitable for Transport::send().
     *
     * @return array<string, string|string[]>
     */
    public static function headersToArray(
        Part $part,
        HeaderCollection $messageHeaders,
        int $encodingMask = EncodingDetector::ALLOW_7BIT,
    ): array {
        $headers = self::prepareMessageHeaders($part, $messageHeaders, $encodingMask);

        return $headers->toArray();
    }

    /**
     * Prepare message level headers: Add MIME-Version and Content-Type from
     * root Part and Content-Transfer-Encoding for leaf roots.
     */
    private static function prepareMessageHeaders(
        Part $part,
        HeaderCollection $messageHeaders,
        int $encodingMask,
    ): HeaderCollection {
        $headers = $messageHeaders;

        if (!$headers->has('mime-version')) {
            $headers = $headers->with(new MimeVersion('MIME-Version', '1.0'));
        }

        $ct = $part->headers->contentType();
        if ($ct !== null) {
            $headers = $headers->with($ct);
        } else {
            $headers = $headers->with(ContentType::default());
        }

        if (!$part->isMultipart()) {
            $encoding = self::resolveEncoding($part, $encodingMask);
            $headers = $headers->with(
                new ContentTransferEncoding('Content-Transfer-Encoding', $encoding->value),
            );
        }

        return $headers;
    }

    /**
     * Render a multipart body with boundaries.
     */
    private static function renderMultipartBody(
        Part $part,
        string $eol,
        int $encodingMask,
        Rfc6532Mode $mode,
    ): string {
        $boundary = $part->boundary();
        if ($boundary === null) {
            throw new MimeException('Multipart MIME part is missing a boundary parameter.');
        }

        $output = self::PREAMBLE . $eol;

        foreach ($part->children as $child) {
            $output .= $eol . '--' . $boundary . $eol;
            $output .= self::renderPart($child, $eol, $encodingMask, $mode);
        }

        $output .= $eol . '--' . $boundary . '--' . $eol;

        return $output;
    }

    /**
     * Render a leaf part body (encode content).
     */
    private static function renderLeafBody(
        Part $part,
        string $eol,
        int $encodingMask,
    ): string {
        $encoding = self::resolveEncoding($part, $encodingMask);

        return TransferEncoder::encode($part->bodyString(), $encoding, $eol);
    }

    /**
     * Render a single Part (headers + body) for inclusion in a multipart message.
     */
    private static function renderPart(
        Part $part,
        string $eol,
        int $encodingMask,
        Rfc6532Mode $mode,
    ): string {
        $headers = $part->headers;

        if ($part->primaryType() === 'message'
            && in_array($part->subType(), ['rfc822', 'global'], true)
            && isset($part->children[0])) {
            return $headers->toString($eol, $mode) . $eol . $eol
                . self::renderEmbeddedMessageBody($part, $eol, $encodingMask, $mode);
        }

        (new MultipartReportValidator())->validatePart($part);

        if ($part->isMultipart()) {
            $headerStr = $headers->toString($eol, $mode);
            $body = self::renderMultipartBody($part, $eol, $encodingMask, $mode);

            return $headerStr . $eol . $eol . $body;
        }

        $encoding = self::resolveEncoding($part, $encodingMask);

        $headers = $headers->with(
            new ContentTransferEncoding('Content-Transfer-Encoding', $encoding->value),
        );

        $headerStr = $headers->toString($eol, $mode);
        $body = TransferEncoder::encode($part->bodyString(), $encoding, $eol);

        return $headerStr . $eol . $eol . $body;
    }

    private static function renderEmbeddedMessageBody(
        Part $part,
        string $eol,
        int $encodingMask,
        Rfc6532Mode $mode,
    ): string {
        $embedded = self::renderPart($part->children[0], $eol, $encodingMask, $mode);
        $encoding = $part->headers->contentTransferEncoding()?->encoding;
        if ($encoding === null) {
            $encoding = EncodingDetector::recommend(
                EncodingDetector::detect($embedded),
                'message',
                $encodingMask,
            );
        }

        return TransferEncoder::encode($embedded, $encoding, $eol);
    }

    /**
     * Determine the transfer encoding for a Part.
     *
     * If the Part has an explicit Content-Transfer-Encoding header, use it.
     * Otherwise detect from body content and recommend based on constraints.
     */
    private static function resolveEncoding(
        Part $part,
        int $encodingMask,
    ): TransferEncoding {
        $explicit = $part->headers->contentTransferEncoding();
        if ($explicit !== null) {
            return $explicit->encoding;
        }

        $detected = EncodingDetector::detect($part->bodyString());

        return EncodingDetector::recommend($detected, $part->primaryType(), $encodingMask);
    }
}
