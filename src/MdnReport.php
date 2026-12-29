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

use Horde\Mime\Dsn\DsnAddress;
use Horde\Mime\Dsn\DsnFieldValidator;

final readonly class MdnReport
{
    /**
     * @param list<string> $failures
     * @param list<string> $errors
     * @param list<string> $warnings
     * @param array<string, list<string>> $extensions
     */
    public function __construct(
        public string $reportingUa,
        public string $disposition,
        public ?DsnAddress $originalRecipient = null,
        public ?DsnAddress $finalRecipient = null,
        public ?string $originalMessageId = null,
        public array $failures = [],
        public array $errors = [],
        public array $warnings = [],
        public array $extensions = [],
    ) {
        $validator = new DsnFieldValidator();
        $validator->value($this->reportingUa, 'Reporting-UA');
        $validator->value($this->disposition, 'Disposition');
        if ($this->originalMessageId !== null) {
            $validator->value($this->originalMessageId, 'Original-Message-ID');
        }
        foreach ([
            'Failure' => $this->failures,
            'Error' => $this->errors,
            'Warning' => $this->warnings,
        ] as $field => $values) {
            foreach ($values as $value) {
                $validator->value($value, $field);
            }
        }
        foreach ($this->extensions as $name => $values) {
            $validator->type($name, 'Extension field');
            foreach ($values as $value) {
                $validator->value($value, $name);
            }
        }
    }

    public function toString(string $eol = "\r\n"): string
    {
        $fields = [
            ['Reporting-UA', $this->reportingUa],
        ];
        if ($this->originalRecipient !== null) {
            $fields[] = ['Original-Recipient', $this->originalRecipient->toString()];
        }
        if ($this->finalRecipient !== null) {
            $fields[] = ['Final-Recipient', $this->finalRecipient->toString()];
        }
        if ($this->originalMessageId !== null) {
            $fields[] = ['Original-Message-ID', $this->originalMessageId];
        }
        $fields[] = ['Disposition', $this->disposition];
        foreach ($this->failures as $value) {
            $fields[] = ['Failure', $value];
        }
        foreach ($this->errors as $value) {
            $fields[] = ['Error', $value];
        }
        foreach ($this->warnings as $value) {
            $fields[] = ['Warning', $value];
        }
        foreach ($this->extensions as $name => $values) {
            foreach ($values as $value) {
                $fields[] = [$name, $value];
            }
        }

        $lines = array_map(
            static fn(array $field): string => $field[0] . ': ' . $field[1],
            $fields,
        );

        return implode($eol, $lines) . $eol;
    }
}
