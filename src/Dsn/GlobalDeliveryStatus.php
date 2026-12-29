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

final readonly class GlobalDeliveryStatus
{
    /**
     * @param list<DsnPerRecipientFields> $recipients
     */
    public function __construct(
        public DsnPerMessageFields $perMessage,
        public array $recipients,
    ) {}

    public function toString(string $eol = "\r\n"): string
    {
        $blocks = [];
        foreach ([$this->perMessage, ...$this->recipients] as $model) {
            $lines = [];
            foreach ($model->fields() as [$name, $value]) {
                $lines[] = $name . ': ' . $value;
            }
            $blocks[] = implode($eol, $lines);
        }

        return implode($eol . $eol, $blocks) . $eol;
    }
}
