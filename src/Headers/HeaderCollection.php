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

namespace Horde\Mime\Headers;

use ArrayIterator;
use Countable;
use Horde\Mail\Rfc822\Rfc822Parser;
use Horde\Mail\Rfc822\Rfc822ParserConfig;
use Horde\Mail\Rfc822\ValidationMode;
use Horde\Mime\Rfc6532Mode;
use Horde\Mime\TransferEncoding;
use IteratorAggregate;
use Traversable;
use Normalizer;
use Throwable;

final class HeaderCollection implements IteratorAggregate, Countable
{
    /** @var array<string, HeaderElement> keyed by lowercase name */
    private array $headers = [];

    /** @var string[] original insertion order of lowercase names */
    private array $order = [];

    /** @var array<string, list<list<string>>> */
    private array $rawLines = [];

    public function __construct(
        private readonly HeaderRegistry $registry = new HeaderRegistry(),
    ) {}

    public function get(string $name): ?HeaderElement
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function has(string $name): bool
    {
        return isset($this->headers[strtolower($name)]);
    }

    /**
     * @return HeaderElement[]
     */
    public function all(): array
    {
        $result = [];
        foreach ($this->order as $key) {
            if (isset($this->headers[$key])) {
                $result[] = $this->headers[$key];
            }
        }

        return $result;
    }

    public function count(): int
    {
        return count($this->headers);
    }

    public function contentType(): ?ContentType
    {
        $h = $this->get('content-type');

        return ($h instanceof ContentType) ? $h : null;
    }

    public function contentDisposition(): ?ContentDisposition
    {
        $h = $this->get('content-disposition');

        return ($h instanceof ContentDisposition) ? $h : null;
    }

    public function contentTransferEncoding(): ?ContentTransferEncoding
    {
        $h = $this->get('content-transfer-encoding');

        return ($h instanceof ContentTransferEncoding) ? $h : null;
    }

    public function subject(): ?Subject
    {
        $h = $this->get('subject');

        return ($h instanceof Subject) ? $h : null;
    }

    public function date(): ?DateHeader
    {
        $h = $this->get('date');

        return ($h instanceof DateHeader) ? $h : null;
    }

    public function messageId(): ?MessageId
    {
        $h = $this->get('message-id');

        return ($h instanceof MessageId) ? $h : null;
    }

    public function from(): ?Addresses
    {
        $h = $this->get('from');

        return ($h instanceof Addresses) ? $h : null;
    }

    public function to(): ?Addresses
    {
        $h = $this->get('to');

        return ($h instanceof Addresses) ? $h : null;
    }

    public function with(HeaderElement $header): self
    {
        $clone = clone $this;
        $key = strtolower($header->name());

        if (!isset($clone->headers[$key])) {
            $clone->order[] = $key;
        }

        $clone->headers[$key] = $header;
        unset($clone->rawLines[$key]);

        return $clone;
    }

    public function without(string $name): self
    {
        $clone = clone $this;
        $key = strtolower($name);
        unset($clone->headers[$key]);
        unset($clone->rawLines[$key]);
        $clone->order = array_values(array_filter(
            $clone->order,
            fn(string $k) => $k !== $key,
        ));

        return $clone;
    }

    public function withRaw(string $name, string $value): self
    {
        $className = $this->registry->resolve($name);
        $header = self::instantiate($className, $name, $value);

        return $this->with($header);
    }

    public static function parse(string $raw, ?HeaderRegistry $registry = null): self
    {
        $registry ??= new HeaderRegistry();
        $collection = new self($registry);

        $lines = explode("\n", str_replace("\r\n", "\n", $raw));
        $currentName = null;
        $currentValue = '';

        foreach ($lines as $line) {
            if ($line === '') {
                break;
            }

            if (($line[0] === ' ' || $line[0] === "\t") && $currentName !== null) {
                $currentValue .= ' ' . ltrim($line);
                continue;
            }

            if ($currentName !== null) {
                $collection = $collection->addParsedHeader($currentName, $currentValue);
            }

            $colon = strpos($line, ':');
            if ($colon === false) {
                $currentName = null;
                continue;
            }

            $currentName = substr($line, 0, $colon);
            $currentValue = ltrim(substr($line, $colon + 1));
        }

        if ($currentName !== null) {
            $collection = $collection->addParsedHeader($currentName, $currentValue);
        }

        return $collection;
    }

    /**
     * Parse headers using RFC 6532 syntax and field line limits.
     *
     * Malformed input is rejected.
     * Use parse() if you'd rather ignore/skip malformed input items.
     */
    public static function parseStrict(
        string $raw,
        ?HeaderRegistry $registry = null,
        bool $preserveFolding = false,
    ): self {
        $registry ??= new HeaderRegistry();
        $collection = new self($registry);
        $lines = self::strictLines($raw);
        $currentName = null;
        $currentValue = '';
        $currentRawLines = [];

        foreach ($lines as $lineNumber => $line) {
            if ($line === '') {
                break;
            }

            if ($line[0] === ' ' || $line[0] === "\t") {
                if ($currentName === null) {
                    throw self::error(
                        'Orphaned header continuation.',
                        null,
                        $lineNumber,
                        'orphaned-continuation',
                    );
                }
                self::validateValue(substr($line, 1), $currentName, $lineNumber);
                $currentValue .= ' ' . ltrim($line);
                $currentRawLines[] = $line;
                continue;
            }

            if ($currentName !== null) {
                $collection = self::addStrictHeader(
                    $collection,
                    $currentName,
                    $currentValue,
                );
                if ($preserveFolding) {
                    $collection = $collection->rememberRawLines(
                        $currentName,
                        $currentRawLines,
                    );
                }
            }

            $colon = strpos($line, ':');
            if ($colon === false || $colon === 0) {
                throw self::error(
                    'Malformed header field line.',
                    null,
                    $lineNumber,
                    'malformed-field-line',
                );
            }

            $name = substr($line, 0, $colon);
            if (!preg_match('/^[\x21-\x39\x3B-\x7E]+$/D', $name)) {
                throw self::error(
                    'Header field name must contain only ASCII field name characters.',
                    $name,
                    $lineNumber,
                    'non-ascii-field-name',
                );
            }

            $currentName = $name;
            $currentValue = ltrim(substr($line, $colon + 1));
            $currentRawLines = [$line];
            self::validateValue($currentValue, $currentName, $lineNumber);
        }

        if ($currentName !== null) {
            $collection = self::addStrictHeader(
                $collection,
                $currentName,
                $currentValue,
            );
            if ($preserveFolding) {
                $collection = $collection->rememberRawLines(
                    $currentName,
                    $currentRawLines,
                );
            }
        }

        $collection->validateStructured();

        return $collection;
    }

    /**
     * Validate raw headers.
     *
     * The resulting collection is discarded.
     */
    public static function validateStrict(string $raw): void
    {
        self::parseStrict($raw);
    }

    /**
     * @return list<list<string>>
     */
    public function rawFieldLines(string $name): array
    {
        return $this->rawLines[strtolower($name)] ?? [];
    }

    /**
     * Report NFC/NFKC differences.
     *
     * Transmitted values are kept as-is.
     *
     * @return list<HeaderNormalizationDiagnostic>
     */
    public function normalizationDiagnostics(): array
    {
        if (!class_exists(Normalizer::class)) {
            return [];
        }

        $diagnostics = [];
        foreach ($this->all() as $header) {
            $values = $header instanceof GenericHeader
                || $header instanceof Received
                || $header instanceof AddressesMulti
                || $header instanceof IdentificationMulti
                ? $header->values()
                : [$header->value()];
            $mailboxLocalPart = $header instanceof Addresses
                || $header instanceof AddressesMulti;

            foreach ($values as $value) {
                foreach ([
                    'NFC' => Normalizer::FORM_C,
                    'NFKC' => Normalizer::FORM_KC,
                ] as $form => $normalizerForm) {
                    $normalized = Normalizer::normalize($value, $normalizerForm);
                    if ($normalized !== false && $normalized !== $value) {
                        $diagnostics[] = new HeaderNormalizationDiagnostic(
                            $header->name(),
                            $form,
                            $value,
                            $normalized,
                            $mailboxLocalPart,
                        );
                    }
                }
            }
        }

        return $diagnostics;
    }

    /**
     * Normalize header values to NFC.
     *
     * Mailbox values are returned unchanged.
     * Mailbox local part gets skipped.
     */
    public function withNfcNormalized(): self
    {
        if (!class_exists(Normalizer::class)) {
            return $this;
        }

        $result = new self($this->registry);
        foreach ($this->all() as $header) {
            if ($header instanceof Addresses || $header instanceof AddressesMulti) {
                $result = $result->with($header);
                continue;
            }

            if ($header instanceof GenericHeader
                || $header instanceof Received
                || $header instanceof IdentificationMulti) {
                $values = array_map(
                    static fn(string $value): string => self::normalizeNfc($value),
                    $header->values(),
                );
                $normalized = match (true) {
                    $header instanceof GenericHeader => new GenericHeader($header->name(), $values),
                    $header instanceof Received => new Received($header->name(), $values),
                    default => new IdentificationMulti($header->name(), $values),
                };
                $result = $result->with($normalized);
                continue;
            }

            $result = $result->withRaw(
                $header->name(),
                self::normalizeNfc($header->value()),
            );
        }

        return $result;
    }

    private function addParsedHeader(string $name, string $value): self
    {
        $key = strtolower($name);
        $className = $this->registry->resolve($name);

        if (isset($this->headers[$key])) {
            $existing = $this->headers[$key];
            if ($existing instanceof GenericHeader) {
                $clone = clone $this;
                $clone->headers[$key] = $existing->withValue($value);

                return $clone;
            }
            if ($existing instanceof Received) {
                $clone = clone $this;
                $clone->headers[$key] = $existing->withValue($value);

                return $clone;
            }
            if ($existing instanceof AddressesMulti) {
                $clone = clone $this;
                $clone->headers[$key] = $existing->withValue($value);

                return $clone;
            }
            if ($existing instanceof IdentificationMulti) {
                $clone = clone $this;
                $clone->headers[$key] = $existing->withValue($value);

                return $clone;
            }

            return $this;
        }

        $header = self::instantiate($className, $name, $value);

        $clone = clone $this;
        $clone->headers[$key] = $header;
        $clone->order[] = $key;

        return $clone;
    }

    private static function instantiate(string $className, string $name, string $value): HeaderElement
    {
        if ($className === ContentType::class) {
            return ContentType::fromRaw($name, $value);
        }

        if ($className === ContentDisposition::class) {
            return ContentDisposition::fromRaw($name, $value);
        }

        if ($className === GenericHeader::class) {
            return new GenericHeader($name, [$value]);
        }

        if ($className === Received::class) {
            return new Received($name, [$value]);
        }

        if ($className === AddressesMulti::class) {
            return new AddressesMulti($name, [$value]);
        }

        if ($className === IdentificationMulti::class) {
            return new IdentificationMulti($name, [$value]);
        }

        return new $className($name, $value);
    }

    private static function addStrictHeader(
        self $collection,
        string $name,
        string $value,
    ): self {
        try {
            self::validateRawStructuredValue($name, $value);
            return $collection->addParsedHeader($name, $value);
        } catch (HeaderValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new HeaderValidationException(
                'Invalid ' . $name . ' header: ' . $e->getMessage(),
                $name,
                reason: 'invalid-structured-field',
                previous: $e,
            );
        }
    }

    public function toString(
        string $eol = "\r\n",
        Rfc6532Mode $mode = Rfc6532Mode::Legacy,
        bool $preserveFolding = false,
    ): string {
        $lines = [];
        foreach ($this->all() as $header) {
            if ($preserveFolding && isset($this->rawLines[strtolower($header->name())])) {
                foreach ($this->rawLines[strtolower($header->name())] as $rawField) {
                    foreach ($rawField as $line) {
                        $lines[] = $line;
                    }
                }
                continue;
            }

            $encoded = $header instanceof Subject
                ? $header->sendEncode(mode: $mode)
                : $header->sendEncode();
            foreach ($encoded as $line) {
                $lines[] = $line;
            }
        }

        if ($mode === Rfc6532Mode::Enabled) {
            foreach ($lines as $line) {
                if (strlen($line) > 998) {
                    throw new HeaderValidationException(
                        'Header field line exceeds the 998-octet limit.',
                        str_contains($line, ':') ? substr($line, 0, strpos($line, ':')) : null,
                        reason: 'line-too-long',
                    );
                }
            }
            self::parseStrict(implode("\r\n", $lines) . "\r\n");
        }

        return implode($eol, $lines);
    }

    /**
     * @param list<string> $lines
     */
    private function rememberRawLines(string $name, array $lines): self
    {
        $clone = clone $this;
        $key = strtolower($name);
        $clone->rawLines[$key] ??= [];
        $clone->rawLines[$key][] = $lines;

        return $clone;
    }

    private static function normalizeNfc(string $value): string
    {
        $normalized = Normalizer::normalize($value, Normalizer::FORM_C);

        return $normalized === false ? $value : $normalized;
    }

    /**
     * @return list<string>
     */
    private static function strictLines(string $raw): array
    {
        if (preg_match("/\r(?!\n)/", $raw)) {
            throw self::error('Bare carriage return in headers.', reason: 'bare-cr');
        }

        $lines = explode("\n", str_replace("\r\n", "\n", $raw));
        foreach ($lines as $lineNumber => $line) {
            if (strlen($line) > 998) {
                throw self::error(
                    'Header field line exceeds the 998 octet limit.',
                    lineNumber: $lineNumber,
                    reason: 'line-too-long',
                );
            }
        }

        return $lines;
    }

    private static function validateValue(string $value, string $field, int $line): void
    {
        if (!preg_match('//u', $value)) {
            throw self::error(
                'Header field value is not valid UTF-8.',
                $field,
                $line,
                'invalid-utf8',
            );
        }

        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value)) {
            throw self::error(
                'Header field value contains a forbidden control character.',
                $field,
                $line,
                'forbidden-control',
            );
        }
    }

    private static function error(
        string $message,
        ?string $field = null,
        ?int $lineNumber = null,
        ?string $reason = null,
    ): HeaderValidationException {
        return new HeaderValidationException($message, $field, $lineNumber, $reason);
    }

    private function validateStructured(): void
    {
        foreach ($this->all() as $header) {
            if ($header instanceof ContentType) {
                self::validateTokenPair(
                    $header->primaryType,
                    $header->subType,
                    $header->name(),
                    'invalid-content-type',
                );
                self::validateParameterNames($header->params(), $header->name());
            }

            if ($header instanceof ContentDisposition) {
                if ($header->dispositionType() !== ''
                    && !self::isToken($header->dispositionType())) {
                    throw self::error(
                        'Invalid Content-Disposition type.',
                        $header->name(),
                        reason: 'invalid-content-disposition',
                    );
                }
                self::validateParameterNames($header->params(), $header->name());
            }

            if ($header instanceof ContentTransferEncoding
                && TransferEncoding::tryFrom(strtolower(trim($header->value()))) === null) {
                throw self::error(
                    'Invalid content-transfer-encoding value.',
                    $header->name(),
                    reason: 'invalid-transfer-encoding',
                );
            }

            if ($header instanceof ContentId) {
                if (!preg_match('/^\s*<' . self::messageIdPattern() . '>\s*$/u', $header->value())) {
                    throw self::error(
                        'Invalid Content-ID field.',
                        $header->name(),
                        reason: 'invalid-content-id',
                    );
                }
            }

            if ($header instanceof Addresses || $header instanceof AddressesMulti) {
                $values = $header instanceof AddressesMulti
                    ? $header->values()
                    : [$header->value()];
                foreach ($values as $value) {
                    $this->validateAddress($header->name(), $value);
                }
            }

            if ($header instanceof Identification
                || $header instanceof MessageId
                || $header instanceof IdentificationMulti) {
                $values = $header instanceof IdentificationMulti
                    ? $header->values()
                    : [$header->value()];
                foreach ($values as $value) {
                    $pattern = $header instanceof MessageId
                        ? '/^\s*<' . self::messageIdPattern() . '>\s*$/u'
                        : '/^(?:\s*<' . self::messageIdPattern() . '>\s*)+$/u';
                    if (!preg_match($pattern, $value)) {
                        throw self::error(
                            'Invalid message ID field.',
                            $header->name(),
                            reason: 'invalid-message-id',
                        );
                    }
                }
            }

            if ($header instanceof Received) {
                $this->validateReceived($header);
            }
        }
    }

    private function validateAddress(string $field, string $value): void
    {
        try {
            (new Rfc822Parser())->parseAddressList(
                $value,
                new Rfc822ParserConfig(validation: ValidationMode::Eai),
            );
        } catch (Throwable $e) {
            throw new HeaderValidationException(
                'Invalid address header: ' . $e->getMessage(),
                $field,
                reason: 'invalid-address',
                previous: $e,
            );
        }
    }

    private function validateReceived(Received $header): void
    {
        foreach ($header->values() as $value) {
            preg_match_all(
                '/\b(?:from|by|for)\s+(\[[^\]\r\n]+\]|[^\s;,\r\n]+)/iu',
                $value,
                $matches,
            );
            foreach ($matches[1] as $address) {
                if (str_contains($address, '@')) {
                    $this->validateAddress($header->name(), $address);
                    continue;
                }

                if (str_starts_with($address, '[')
                    && (!str_ends_with($address, ']')
                        || preg_match('/[\x00-\x1F\x7F\[\]\\\\]/', substr($address, 1, -1)))) {
                    throw self::error(
                        'Invalid address literal in Received: header.',
                        $header->name(),
                        reason: 'invalid-address-literal',
                    );
                }
            }
        }
    }

    private static function messageIdPattern(): string
    {
        return '[^\s<>]+@[^\s<>]+';
    }

    private static function validateRawStructuredValue(string $name, string $value): void
    {
        if (in_array(strtolower($name), ['content-type', 'content-disposition'], true)
            && !self::hasBalancedQuotes($value)) {
            throw self::error(
                'Unterminated quoted parameter value.',
                $name,
                reason: 'unterminated-quote',
            );
        }
    }

    private static function hasBalancedQuotes(string $value): bool
    {
        $quoted = false;
        $escaped = false;
        for ($i = 0, $length = strlen($value); $i < $length; $i++) {
            $char = $value[$i];
            if ($escaped) {
                $escaped = false;
                continue;
            }
            if ($quoted && $char === '\\') {
                $escaped = true;
                continue;
            }
            if ($char === '"') {
                $quoted = !$quoted;
            }
        }

        return !$quoted && !$escaped;
    }

    private static function validateTokenPair(
        string $primary,
        string $subtype,
        string $field,
        string $reason,
    ): void {
        if (!self::isToken($primary) || !self::isToken($subtype)) {
            throw self::error('Invalid structured media type.', $field, reason: $reason);
        }
    }

    private static function validateParameterNames(array $params, string $field): void
    {
        foreach (array_keys($params) as $name) {
            if (!self::isToken($name)) {
                throw self::error(
                    'Invalid structured parameter name.',
                    $field,
                    reason: 'invalid-parameter-name',
                );
            }
        }
    }

    private static function isToken(string $value): bool
    {
        return preg_match('/^[!#$%&\'*+\-.^_`|~0-9A-Za-z]+$/D', $value) === 1;
    }

    /**
     * @return array<string, string|string[]>
     */
    public function toArray(): array
    {
        $result = [];
        foreach ($this->all() as $header) {
            $name = $header->name();
            if ($header instanceof Received || $header instanceof AddressesMulti || $header instanceof IdentificationMulti || $header instanceof GenericHeader) {
                $result[$name] = ($header instanceof GenericHeader)
                    ? $header->values()
                    : (method_exists($header, 'values') ? $header->values() : [$header->value()]);
            } else {
                $result[$name] = $header->value();
            }
        }

        return $result;
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->all());
    }

    public function registry(): HeaderRegistry
    {
        return $this->registry;
    }
}
