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
use Horde\Mime\Dsn\DsnReportConfig;

final class MdnReportParser
{
    public function parse(
        string $body,
        ?DsnReportConfig $config = null,
    ): MdnReport {
        $config ??= new DsnReportConfig();
        if (str_contains($body, "\r") && preg_match("/\r(?!\n)/", $body) === 1) {
            throw new MimeException('MDN body contains a bare carriage return.');
        }
        $body = str_replace("\n", "\r\n", str_replace("\r\n", "\n", trim($body)));
        $fields = $this->parseFields($body, $config);
        $values = [];
        foreach ($fields as $field) {
            $values[strtolower($field['name'])][] = $field['value'];
        }

        $this->checkSingletons($values, [
            'reporting-ua',
            'original-recipient',
            'final-recipient',
            'original-message-id',
            'disposition',
        ]);
        $reportingUa = $this->required($values, 'Reporting-UA');
        $disposition = $this->required($values, 'Disposition');
        $original = $this->address($values['original-recipient'][0] ?? null, $config);
        $final = $this->address($values['final-recipient'][0] ?? null, $config);

        return new MdnReport(
            reportingUa: $reportingUa,
            disposition: $disposition,
            originalRecipient: $original,
            finalRecipient: $final,
            originalMessageId: $values['original-message-id'][0] ?? null,
            failures: $values['failure'] ?? [],
            errors: $values['error'] ?? [],
            warnings: $values['warning'] ?? [],
            extensions: $this->extensions($fields),
        );
    }

    /**
     * @return list<array{name: string, value: string}>
     */
    private function parseFields(string $body, DsnReportConfig $config): array
    {
        $fields = [];
        $currentName = null;
        $currentValue = '';
        foreach (explode("\r\n", $body) as $line) {
            if ($line === '') {
                continue;
            }
            if ($line[0] === ' ' || $line[0] === "\t") {
                if ($currentName === null) {
                    throw new MimeException('Orphaned MDN field continuation.');
                }
                $currentValue .= ' ' . ltrim($line);
                continue;
            }
            if ($currentName !== null) {
                $fields[] = ['name' => $currentName, 'value' => $currentValue];
            }
            $colon = strpos($line, ':');
            if ($colon === false || $colon === 0) {
                throw new MimeException('Malformed MDN field.');
            }
            $currentName = substr($line, 0, $colon);
            $currentValue = ltrim(substr($line, $colon + 1));
            if (preg_match('/^[\x21-\x39\x3B-\x7E]+$/D', $currentName) !== 1) {
                throw new MimeException('MDN field names must be ASCII.');
            }
        }
        if ($currentName !== null) {
            $fields[] = ['name' => $currentName, 'value' => $currentValue];
        }

        $validator = new DsnFieldValidator();
        foreach ($fields as $field) {
            if (strlen($field['value']) > $config->maxFieldLength) {
                throw new MimeException('MDN field length limit exceeded.');
            }
            $validator->value($field['value'], $field['name']);
        }

        return $fields;
    }

    /**
     * @param array<string, list<string>> $values
     * @param list<string> $fields
     */
    private function checkSingletons(array $values, array $fields): void
    {
        foreach ($fields as $field) {
            $key = strtolower($field);
            if (isset($values[$key]) && count($values[$key]) > 1) {
                throw new MimeException('Duplicate MDN field: ' . $field);
            }
        }
    }

    /**
     * @param array<string, list<string>> $values
     */
    private function required(array $values, string $field): string
    {
        $key = strtolower($field);
        if (!isset($values[$key]) || count($values[$key]) !== 1) {
            throw new MimeException($field . ' is required exactly once.');
        }

        return $values[$key][0];
    }

    private function address(?string $value, DsnReportConfig $config): ?DsnAddress
    {
        return $value === null ? null : DsnAddress::parse($value, $config->validation);
    }

    /**
     * @param list<array{name: string, value: string}> $fields
     * @return array<string, list<string>>
     */
    private function extensions(array $fields): array
    {
        $known = [
            'reporting-ua',
            'original-recipient',
            'final-recipient',
            'original-message-id',
            'disposition',
            'failure',
            'error',
            'warning',
        ];
        $extensions = [];
        foreach ($fields as $field) {
            if (in_array(strtolower($field['name']), $known, true)) {
                continue;
            }
            $extensions[$field['name']][] = $field['value'];
        }

        return $extensions;
    }
}
