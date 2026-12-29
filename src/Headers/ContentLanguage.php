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

final readonly class ContentLanguage implements HeaderElement
{
    use SingleValueHeader;
    use MimeHeaderTrait;

    /** @var string[] */
    public array $languages;

    public function __construct(
        private string $headerName,
        private string $headerValue,
    ) {
        $this->languages = array_map(
            fn(string $l) => strtolower(trim($l)),
            explode(',', $this->headerValue),
        );
    }

    public function name(): string
    {
        return $this->headerName;
    }

    public function sendEncode(string $charset = 'UTF-8'): array
    {
        return [$this->headerName . ': ' . implode(', ', $this->languages)];
    }

    public static function handles(): array
    {
        return ['content-language'];
    }
}
