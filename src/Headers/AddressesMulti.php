<?php

/**
 * Copyright 2012-2026 The Horde Project (https://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see https://www.horde.org/licenses/lgpl21.
 *
 * @author    Michael Slusarz <slusarz@horde.org>
 * @category  Horde
 * @license   https://www.horde.org/licenses/lgpl21 LGPL 2.1
 * @package   Mime
 */

declare(strict_types=1);

namespace Horde\Mime\Headers;

final readonly class AddressesMulti implements HeaderElement
{
    use MultiValueHeader;
    use AddressHeader;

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
        return [
            'resent-to',
            'resent-cc',
            'resent-bcc',
            'resent-from',
        ];
    }

    public function withValue(string $value): self
    {
        return new self($this->headerName, [...$this->headerValues, $value]);
    }
}
