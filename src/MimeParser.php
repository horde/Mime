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

use Horde\Mime\Encoding\TransferDecoder;
use Horde\Mime\Headers\HeaderCollection;
use Throwable;

/**
 * Parses raw RFC 2822/2045 message text into an immutable Part tree.
 *
 * This is the inverse of MessageRenderer.
 */
final class MimeParser
{
    public const NESTING_LIMIT = 100;

    /**
     * Parse a raw RFC 2822 message into a Part tree.
     */
    public static function parse(string $text, ?MimeParserConfig $config = null): Part
    {
        $config ??= new MimeParserConfig();
        $text = self::normalizeEol($text);

        $headerEnd = self::findHeaderEnd($text);
        $headerText = substr($text, 0, $headerEnd);
        $body = ($headerEnd < strlen($text))
            ? substr($text, $headerEnd + 2)
            : '';

        return self::getStructure($headerText, $body, $config, 0);
    }

    /**
     * Strictly validate headers in a message and all embedded MIME parts.
     *
     * The exception message identifies the MIME part whose headers failed.
     */
    public static function validateStrict(string $text): MimeValidationResult
    {
        return self::validatePartHeaders(self::normalizeEol($text), '0', 0);
    }

    /**
     * Extract raw header or body text of a specific MIME part by ID.
     *
     * @param string $text  Full MIME message.
     * @param string $type  'header' or 'body'.
     * @param string $id    MIME ID (e.g. '0', '1', '2.1').
     */
    public static function getRawPartText(string $text, string $type, string $id): ?string
    {
        $text = self::normalizeEol($text);
        $headerEnd = self::findHeaderEnd($text);

        if ($id === '0') {
            if ($type === 'header') {
                return self::restoreEol(substr($text, 0, $headerEnd));
            }

            return self::restoreEol(
                ($headerEnd < strlen($text))
                    ? substr($text, $headerEnd + 2)
                    : '',
            );
        }

        $headerText = substr($text, 0, $headerEnd);
        $body = ($headerEnd < strlen($text))
            ? substr($text, $headerEnd + 2)
            : '';

        $headers = HeaderCollection::parse($headerText);
        $ct = $headers->contentType();

        if ($ct !== null && strtolower($ct->primaryType) === 'message'
            && in_array(strtolower($ct->subType), ['rfc822', 'global'], true)) {
            return self::getRawPartText($body, $type, $id);
        }

        $boundary = $ct?->boundary();
        if ($boundary === null) {
            return null;
        }

        return self::navigateToId($body, $boundary, $id, $type);
    }

    private static function getStructure(
        string $headerText,
        string $body,
        MimeParserConfig $config,
        int $level,
        ?string $defaultType = null,
        int $reportLevel = 0,
    ): Part {
        $headers = $config->strictHeaders
            ? HeaderCollection::parseStrict($headerText)
            : HeaderCollection::parse($headerText);

        if (!$config->forceMime && !$headers->has('mime-version') && $level === 0) {
            return self::buildLeafPart($headers, $body, $config, 'text/plain');
        }

        $ct = $headers->contentType();
        $primaryType = $ct !== null ? strtolower($ct->primaryType) : 'text';
        $subType = $ct !== null ? strtolower($ct->subType) : 'plain';
        $isReport = $primaryType === 'multipart' && $subType === 'report';

        if ($config->reportValidation === ReportValidationMode::Strict
            && $primaryType === 'message'
            && $subType === 'global-headers'
            && $ct?->charset() !== null) {
            throw new MimeException('The charset parameter MUST NOT be specified for the message/global-headers media type.');
        }

        if ($isReport && $reportLevel >= $config->maxReportNestingLevel) {
            return self::buildLeafPart($headers, $body, $config);
        }

        if ($primaryType === 'multipart') {
            return self::parseMultipart(
                $headers,
                $body,
                $config,
                $level,
                $subType,
                $isReport ? $reportLevel + 1 : $reportLevel,
            );
        }

        if ($primaryType === 'message' && in_array($subType, ['rfc822', 'global'], true)) {
            return self::parseMessageRfc822($headers, $body, $config, $level, $reportLevel);
        }

        return self::buildLeafPart($headers, $body, $config, $defaultType);
    }

    private static function parseMultipart(
        HeaderCollection $headers,
        string $body,
        MimeParserConfig $config,
        int $level,
        string $subType,
        int $reportLevel,
    ): Part {
        $ct = $headers->contentType();
        $boundary = $ct?->boundary();

        if ($boundary === null) {
            return self::buildLeafPart($headers, $body, $config);
        }

        if ($level >= $config->maxNestingLevel) {
            return self::buildLeafPart($headers, $body, $config);
        }

        $segments = self::findBoundaries($body, 0, $boundary);

        $defaultType = ($subType === 'digest') ? 'message/rfc822' : 'text/plain';
        $children = [];

        foreach ($segments as $segment) {
            $segText = substr($body, $segment['start'], $segment['length']);
            [$segHeader, $segBody] = self::splitHeaderBody($segText);

            $childConfig = new MimeParserConfig(
                forceMime: true,
                noBody: $config->noBody,
                strictHeaders: $config->strictHeaders,
                reportValidation: $config->reportValidation,
                maxNestingLevel: $config->maxNestingLevel,
                maxReportNestingLevel: $config->maxReportNestingLevel,
                maxDecodedTransferSize: $config->maxDecodedTransferSize,
            );
            $children[] = self::getStructure(
                $segHeader,
                $segBody,
                $childConfig,
                $level + 1,
                $defaultType,
                $reportLevel,
            );
        }

        $part = new Part(
            headers: $headers,
            children: $children,
        );
        if ($config->reportValidation === ReportValidationMode::Strict
            && $part->fullType() === 'multipart/report') {
            (new MultipartReportValidator())->validate($part);
        }

        return $part;
    }

    private static function parseMessageRfc822(
        HeaderCollection $headers,
        string $body,
        MimeParserConfig $config,
        int $level,
        int $reportLevel,
    ): Part {
        if ($level >= $config->maxNestingLevel) {
            return self::buildLeafPart($headers, $body, $config);
        }

        $innerConfig = new MimeParserConfig(
            forceMime: $config->forceMime,
            noBody: $config->noBody,
            strictHeaders: $config->strictHeaders,
            reportValidation: $config->reportValidation,
            maxNestingLevel: $config->maxNestingLevel,
            maxReportNestingLevel: $config->maxReportNestingLevel,
            maxDecodedTransferSize: $config->maxDecodedTransferSize,
        );
        $encoding = $headers->contentTransferEncoding()?->encoding
            ?? TransferEncoding::SevenBit;
        $body = TransferDecoder::decode($body, $encoding);
        self::assertDecodedSize($body, $config);
        [$innerHeader, $innerBody] = self::splitHeaderBody($body);
        if ($config->strictHeaders && $innerHeader === '') {
            throw new MimeException('Embedded message has no headers.');
        }
        $child = self::getStructure(
            $innerHeader,
            $innerBody,
            $innerConfig,
            $level + 1,
            reportLevel: $reportLevel,
        );

        return new Part(
            headers: $headers,
            children: [$child],
        );
    }

    private static function validatePartHeaders(
        string $text,
        string $id,
        int $level,
    ): MimeValidationResult {
        if ($level >= self::NESTING_LIMIT) {
            return new MimeValidationResult(0, false);
        }

        $headerEnd = self::findHeaderEnd($text);
        $headerText = substr($text, 0, $headerEnd);
        $body = ($headerEnd < strlen($text)) ? substr($text, $headerEnd + 2) : '';

        try {
            $headers = HeaderCollection::parseStrict($headerText);
        } catch (Throwable $e) {
            throw new MimeException(
                'MIME part ' . $id . ' has invalid headers: ' . $e->getMessage(),
                0,
                $e,
            );
        }

        $hasUtf8Headers = false;
        foreach ($headers as $header) {
            if (preg_match('/[^\x00-\x7F]/', $header->value()) === 1) {
                $hasUtf8Headers = true;
                break;
            }
        }
        $result = new MimeValidationResult(1, $hasUtf8Headers);

        $ct = $headers->contentType();
        if ($ct === null) {
            return $result;
        }

        if (strtolower($ct->primaryType) === 'message'
            && in_array(strtolower($ct->subType), ['rfc822', 'global'], true)) {
            $encoding = $headers->contentTransferEncoding()?->encoding
                ?? TransferEncoding::SevenBit;
            return $result->merge(self::validatePartHeaders(
                TransferDecoder::decode($body, $encoding),
                $id . '.0',
                $level + 1,
            ));
        }

        $boundary = $ct->boundary();
        if ($boundary === null || strtolower($ct->primaryType) !== 'multipart') {
            return $result;
        }

        foreach (self::findBoundaries($body, 0, $boundary) as $index => $segment) {
            $result = $result->merge(self::validatePartHeaders(
                substr($body, $segment['start'], $segment['length']),
                $id === '0' ? (string) ($index + 1) : $id . '.' . ($index + 1),
                $level + 1,
            ));
        }

        return $result;
    }

    private static function buildLeafPart(
        HeaderCollection $headers,
        string $body,
        MimeParserConfig $config,
        ?string $defaultType = null,
    ): Part {
        if ($defaultType !== null && !$headers->has('content-type')) {
            $headers = $headers->withRaw('Content-Type', $defaultType);
        }

        if ($config->noBody) {
            self::assertDecodedSize($body, $config);
            return new Part(
                headers: $headers,
                sizeHint: strlen($body),
            );
        }

        $cte = $headers->contentTransferEncoding();
        $encoding = $cte !== null ? $cte->encoding : TransferEncoding::SevenBit;
        $decoded = TransferDecoder::decode($body, $encoding);
        self::assertDecodedSize($decoded, $config);

        return new Part(
            headers: $headers,
            body: $decoded,
        );
    }

    private static function assertDecodedSize(string $body, MimeParserConfig $config): void
    {
        if (strlen($body) > $config->maxDecodedTransferSize) {
            throw new MimeException('Decoded MIME transfer size limit exceeded.');
        }
    }

    /**
     * Find all boundary segments within text.
     *
     * @return list<array{start: int, length: int}>
     */
    private static function findBoundaries(string $text, int $pos, string $boundary): array
    {
        $marker = '--' . $boundary;
        $markerLen = strlen($marker);
        $textLen = strlen($text);
        $segments = [];
        $starts = [];

        $searchPos = $pos;
        while (($found = strpos($text, $marker, $searchPos)) !== false) {
            if ($found !== 0 && $text[$found - 1] !== "\n") {
                $searchPos = $found + $markerLen;
                continue;
            }

            $afterMarker = $found + $markerLen;

            if ($afterMarker < $textLen && $text[$afterMarker] === '-'
                && ($afterMarker + 1) < $textLen && $text[$afterMarker + 1] === '-') {
                $starts[] = ['pos' => $found, 'end' => true];
                break;
            }

            $contentStart = $afterMarker;
            if ($contentStart < $textLen && $text[$contentStart] === "\r") {
                $contentStart++;
            }
            if ($contentStart < $textLen && $text[$contentStart] === "\n") {
                $contentStart++;
            }

            $starts[] = ['pos' => $found, 'start' => $contentStart, 'end' => false];
            $searchPos = $contentStart;
        }

        for ($i = 0, $count = count($starts); $i < $count; $i++) {
            if ($starts[$i]['end']) {
                break;
            }

            $segStart = $starts[$i]['start'];

            if ($i + 1 < $count) {
                $segLength = $starts[$i + 1]['pos'] - $segStart;
                if ($segLength > 0 && $text[$segStart + $segLength - 1] === "\n") {
                    $segLength--;
                }
                if ($segLength > 0 && $text[$segStart + $segLength - 1] === "\r") {
                    $segLength--;
                }
            } else {
                $segLength = $textLen - $segStart;
            }

            $segments[] = ['start' => $segStart, 'length' => $segLength];
        }

        return $segments;
    }

    private static function findHeaderEnd(string $text): int
    {
        if ($text === '' || $text[0] === "\n") {
            return 0;
        }

        $pos = strpos($text, "\n\n");
        if ($pos !== false) {
            return $pos;
        }

        return strlen($text);
    }

    private static function splitHeaderBody(string $text): array
    {
        $headerEnd = self::findHeaderEnd($text);
        $header = substr($text, 0, $headerEnd);

        if ($headerEnd === 0) {
            $bodyStart = ($text !== '' && $text[0] === "\n") ? 1 : 0;
        } else {
            $bodyStart = $headerEnd + 2;
        }

        $body = ($bodyStart < strlen($text)) ? substr($text, $bodyStart) : '';

        return [$header, $body];
    }

    private static function normalizeEol(string $text): string
    {
        return str_replace("\r\n", "\n", $text);
    }

    private static function restoreEol(string $text): string
    {
        $text = str_replace("\r\n", "\n", $text);

        return str_replace("\n", "\r\n", $text);
    }

    /**
     * Navigate multipart boundaries to find a specific MIME ID.
     */
    private static function navigateToId(
        string $body,
        string $boundary,
        string $id,
        string $type,
    ): ?string {
        $parts = explode('.', $id);
        $index = (int) array_shift($parts) - 1;
        $remainingId = implode('.', $parts);

        $segments = self::findBoundaries($body, 0, $boundary);
        if (!isset($segments[$index])) {
            return null;
        }

        $segText = substr($body, $segments[$index]['start'], $segments[$index]['length']);

        if ($remainingId === '') {
            [$segHeader, $segBody] = self::splitHeaderBody($segText);
            if ($type === 'header') {
                return self::restoreEol($segHeader);
            }

            return self::restoreEol($segBody);
        }

        [$segHeader, $segBody] = self::splitHeaderBody($segText);

        $headers = HeaderCollection::parse($segHeader);
        $ct = $headers->contentType();

        if ($ct !== null && strtolower($ct->primaryType) === 'message'
            && in_array(strtolower($ct->subType), ['rfc822', 'global'], true)) {
            return self::getRawPartText($segBody, $type, $remainingId);
        }

        $childBoundary = $ct?->boundary();
        if ($childBoundary === null) {
            return null;
        }

        return self::navigateToId($segBody, $childBoundary, $remainingId, $type);
    }
}
