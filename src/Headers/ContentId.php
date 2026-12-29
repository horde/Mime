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

use Horde\Support\Guid;

final readonly class ContentId implements HeaderElement
{
    use SingleValueHeader;
    use MimeHeaderTrait;

    public function __construct(
        private string $headerName,
        private string $headerValue,
    ) {}

    public function name(): string
    {
        return $this->headerName;
    }

    public function sendEncode(string $charset = 'UTF-8'): array
    {
        return [$this->headerName . ': ' . $this->headerValue];
    }

    public static function handles(): array
    {
        return ['content-id'];
    }

    public static function create(): self
    {
        $guid = new Guid();

        return new self('Content-ID', '<' . $guid . '@' . (gethostname() ?: 'localhost') . '>');
    }
}
