<?php

/**
 * Copyright 2026 The Horde Project (https://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see https://www.horde.org/licenses/lgpl21.
 *
 * @author    Torben Dannhauer <torben@dannhauer.de>
 * @category  Horde
 * @copyright 2026 The Horde Project
 * @license   https://www.horde.org/licenses/lgpl21 LGPL 2.1
 * @package   Mime
 */

declare(strict_types=1);

namespace Horde\Mime\Headers;

/**
 * Identification header that may appear multiple times in a message part,
 * once per resent block (RFC 5322 [3.6.6]).
 */
final readonly class IdentificationMulti implements HeaderElement
{
    use MultiValueHeader;

    /**
     * @param string[] $headerValues
     */
    public function __construct(
        private string $headerName,
        private array $headerValues = [],
    ) {}

    public function name(): string
    {
        return $this->headerName;
    }

    public function sendEncode(string $charset = 'UTF-8'): array
    {
        return array_map(
            fn(string $v) => $this->headerName . ': ' . $v,
            $this->headerValues,
        );
    }

    public static function handles(): array
    {
        return ['resent-message-id'];
    }

    public function withValue(string $value): self
    {
        return new self($this->headerName, [...$this->headerValues, $value]);
    }

    /**
     * @return string[] Extracted message IDs of all header values, in header order.
     */
    public function ids(): array
    {
        preg_match_all('/<([^>]+)>/', implode(' ', $this->headerValues), $matches);

        return $matches[1];
    }
}
