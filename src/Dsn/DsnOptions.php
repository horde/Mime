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

/**
 * Immutable SMTP DSN extension parameters.
 *
 * @param list<DsnNotifyOption> $notify
 */
final readonly class DsnOptions
{
    /**
     * @param list<DsnNotifyOption> $notify
     */
    public function __construct(
        public ?DsnReturnMode $ret = null,
        public ?string $envid = null,
        public array $notify = [],
        public ?DsnAddress $orcpt = null,
    ) {
        if ($this->envid !== null
            && preg_match('/^[\x21-\x7E]+$/', $this->envid) !== 1
        ) {
            throw new MimeException('ENVID must contain printable ASCII characters.');
        }

        if (count(array_unique(array_map(
            static fn(DsnNotifyOption $option): string => $option->value,
            $this->notify,
        ))) !== count($this->notify)) {
            throw new MimeException('NOTIFY options must be unique.');
        }

        if (in_array(DsnNotifyOption::Never, $this->notify, true)
            && count($this->notify) !== 1
        ) {
            throw new MimeException('NOTIFY=NEVER cannot be combined with another option.');
        }
    }

    public function toString(ServerCapabilities $capabilities): string
    {
        return implode(' ', array_filter([
            $this->mailParameters(),
            $this->orcptParameter($capabilities),
        ]));
    }

    public function mailParameters(): string
    {
        $parameters = [];
        if ($this->ret !== null) {
            $parameters[] = 'RET=' . $this->ret->value;
        }
        if ($this->envid !== null) {
            $parameters[] = 'ENVID=' . self::encodeXtext($this->envid);
        }
        if ($this->notify !== []) {
            $parameters[] = 'NOTIFY=' . implode(',', array_map(
                static fn(DsnNotifyOption $option): string => strtolower($option->value),
                $this->notify,
            ));
        }
        return implode(' ', $parameters);
    }

    public function orcptParameter(ServerCapabilities $capabilities): ?string
    {
        return $this->orcpt === null
            ? null
            : 'ORCPT=' . $this->orcpt->forOrcpt($capabilities);
    }

    private static function encodeXtext(string $value): string
    {
        $encoded = '';
        for ($offset = 0, $length = strlen($value); $offset < $length; ++$offset) {
            $byte = ord($value[$offset]);
            if ($byte < 0x21 || $byte > 0x7E || in_array($byte, [0x2B, 0x3D], true)) {
                $encoded .= sprintf('+%02X', $byte);
                continue;
            }
            $encoded .= $value[$offset];
        }

        return $encoded;
    }
}
