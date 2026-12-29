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

use Horde\Mime\MimeException;

final class DsnFieldValidator
{
    public function type(string $value, string $field): void
    {
        if (preg_match('/^[\x21-\x27\x2A-\x2B\x2D-\x39\x3B-\x7E]+$/D', $value) !== 1) {
            throw new MimeException($field . ' type must be an ASCII token.');
        }
    }

    public function value(string $value, string $field): void
    {
        if (preg_match('//u', $value) !== 1
            || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F\r\n]/', $value) === 1) {
            throw new MimeException($field . ' contains invalid characters.');
        }
    }

    public function languageTag(string $value): void
    {
        if (preg_match(
            '/^[A-Za-z]{2,8}(?:-[A-Za-z0-9]{1,8})*$/D',
            $value,
        ) !== 1) {
            throw new MimeException('Invalid BCP 47 language tag.');
        }
    }

    public function status(string $value): void
    {
        if (preg_match('/^[245]\.(?:0|[1-9][0-9]{0,2})\.(?:0|[1-9][0-9]{0,2})$/D', $value) !== 1) {
            throw new MimeException('Invalid DSN status code.');
        }
    }
}
