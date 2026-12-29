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

final class GlobalDeliveryStatusParser
{
    public function parse(
        string $body,
        ?DsnReportConfig $config = null,
    ): GlobalDeliveryStatus {
        $config ??= new DsnReportConfig();
        $body = $this->normalizeBody($body);
        $blocks = preg_split('/\r\n\r\n/', trim($body));
        if ($blocks === false || count($blocks) < 2) {
            throw new MimeException('A global delivery status requires per-message and recipient fields.');
        }

        $perMessage = $this->parsePerMessage(
            $this->parseFields($blocks[0], $config),
            $config,
        );
        $recipients = [];
        foreach (array_slice($blocks, 1) as $block) {
            if (count($recipients) >= $config->maxRecipientBlocks) {
                throw new MimeException('DSN recipient-block limit exceeded.');
            }
            $recipients[] = $this->parseRecipient(
                $this->parseFields($block, $config),
                $config,
            );
        }

        return new GlobalDeliveryStatus($perMessage, $recipients);
    }

    /**
     * @return list<array{name: string, value: string}>
     */
    private function parseFields(string $block, DsnReportConfig $config): array
    {
        $lines = explode("\r\n", $block);
        $fields = [];
        $currentName = null;
        $currentValue = '';

        foreach ($lines as $line) {
            if ($line === '') {
                throw new MimeException('Unexpected blank line in DSN field block.');
            }
            if ($line[0] === ' ' || $line[0] === "\t") {
                if ($currentName === null) {
                    throw new MimeException('Orphaned DSN field continuation.');
                }
                $currentValue .= ' ' . ltrim($line);
                continue;
            }
            if ($currentName !== null) {
                $fields[] = ['name' => $currentName, 'value' => $currentValue];
            }
            $colon = strpos($line, ':');
            if ($colon === false || $colon === 0) {
                throw new MimeException('Malformed DSN field.');
            }
            $currentName = substr($line, 0, $colon);
            $currentValue = ltrim(substr($line, $colon + 1));
            if (preg_match('/^[\x21-\x39\x3B-\x7E]+$/D', $currentName) !== 1) {
                throw new MimeException('DSN field names must be ASCII.');
            }
        }
        if ($currentName !== null) {
            $fields[] = ['name' => $currentName, 'value' => $currentValue];
        }

        $validator = new DsnFieldValidator();
        foreach ($fields as $field) {
            if (strlen($field['value']) > $config->maxFieldLength) {
                throw new MimeException('DSN field length limit exceeded.');
            }
            $validator->value($field['value'], $field['name']);
        }

        return $fields;
    }

    /**
     * @param list<array{name: string, value: string}> $fields
     */
    private function parsePerMessage(array $fields, DsnReportConfig $config): DsnPerMessageFields
    {
        $values = $this->fieldMap($fields);
        $this->rejectDuplicateKnownFields($values, [
            'original-envelope-id',
            'reporting-mta',
            'dsn-gateway',
            'received-from-mta',
            'arrival-date',
        ]);
        $reporting = $this->typed($this->required($values, 'Reporting-MTA'), 'Reporting-MTA');
        $gateway = $this->optionalTyped($values, 'DSN-Gateway');
        $received = $this->optionalTyped($values, 'Received-From-MTA');
        $this->checkOrder(
            $fields,
            ['Original-Envelope-Id', 'Reporting-MTA', 'DSN-Gateway', 'Received-From-MTA', 'Arrival-Date'],
            $config,
        );

        return new DsnPerMessageFields(
            reportingMtaType: $reporting[0],
            reportingMta: $reporting[1],
            originalEnvelopeId: $values['original-envelope-id'][0] ?? null,
            dsnGatewayType: $gateway[0] ?? null,
            dsnGateway: $gateway[1] ?? null,
            receivedFromMtaType: $received[0] ?? null,
            receivedFromMta: $received[1] ?? null,
            arrivalDate: $values['arrival-date'][0] ?? null,
            extensions: $this->extensions($fields, [
                'original-envelope-id',
                'reporting-mta',
                'dsn-gateway',
                'received-from-mta',
                'arrival-date',
            ]),
        );
    }

    /**
     * @param list<array{name: string, value: string}> $fields
     */
    private function parseRecipient(array $fields, DsnReportConfig $config): DsnPerRecipientFields
    {
        $values = $this->fieldMap($fields);
        $this->rejectDuplicateKnownFields($values, [
            'original-recipient',
            'final-recipient',
            'action',
            'status',
            'remote-mta',
            'diagnostic-code',
            'last-attempt-date',
            'final-log-id',
            'will-retry-until',
        ]);
        $final = DsnAddress::parse(
            $this->required($values, 'Final-Recipient'),
            $config->validation,
        );
        $original = isset($values['original-recipient'][0])
            ? DsnAddress::parse($values['original-recipient'][0], $config->validation)
            : null;
        $diagnostic = isset($values['diagnostic-code'][0])
            ? $this->diagnostic($values['diagnostic-code'][0])
            : null;
        $localized = [];
        foreach ($values['localized-diagnostic'] ?? [] as $value) {
            $parts = $this->splitTyped($value, 'Localized-Diagnostic');
            $localized[] = new DsnLocalizedDiagnostic($parts[0], $parts[1]);
        }
        $remote = $this->optionalTyped($values, 'Remote-MTA');
        $this->checkOrder(
            $fields,
            [
                'Original-Recipient',
                'Final-Recipient',
                'Action',
                'Status',
                'Remote-MTA',
                'Diagnostic-Code',
                'Localized-Diagnostic',
                'Last-Attempt-Date',
                'Final-Log-ID',
                'Will-Retry-Until',
            ],
            $config,
        );

        return new DsnPerRecipientFields(
            finalRecipient: $final,
            action: $this->required($values, 'Action'),
            status: $this->required($values, 'Status'),
            originalRecipient: $original,
            remoteMtaType: $remote[0] ?? null,
            remoteMta: $remote[1] ?? null,
            diagnostic: $diagnostic,
            localizedDiagnostics: $localized,
            lastAttemptDate: $values['last-attempt-date'][0] ?? null,
            finalLogId: $values['final-log-id'][0] ?? null,
            willRetryUntil: $values['will-retry-until'][0] ?? null,
            extensions: $this->extensions($fields, [
                'original-recipient',
                'final-recipient',
                'action',
                'status',
                'remote-mta',
                'diagnostic-code',
                'localized-diagnostic',
                'last-attempt-date',
                'final-log-id',
                'will-retry-until',
            ]),
        );
    }

    /**
     * @param list<array{name: string, value: string}> $fields
     * @return array<string, list<string>>
     */
    private function fieldMap(array $fields): array
    {
        $map = [];
        foreach ($fields as $field) {
            $key = strtolower($field['name']);
            $map[$key][] = $field['value'];
        }

        return $map;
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

    /**
     * @param array<string, list<string>> $values
     * @return array{string, string}|null
     */
    private function optionalTyped(array $values, string $field): ?array
    {
        $key = strtolower($field);
        if (!isset($values[$key])) {
            return null;
        }
        if (count($values[$key]) !== 1) {
            throw new MimeException($field . ' may occur only once.');
        }

        return $this->typed($values[$key][0], $field);
    }

    /**
     * @return array{string, string}
     */
    private function typed(string $value, string $field): array
    {
        return $this->splitTyped($value, $field);
    }

    /**
     * @return array{string, string}
     */
    private function splitTyped(string $value, string $field): array
    {
        $separator = strpos($value, ';');
        if ($separator === false) {
            throw new MimeException($field . ' must contain a type and value.');
        }
        $type = trim(substr($value, 0, $separator));
        $content = ltrim(substr($value, $separator + 1));
        $validator = new DsnFieldValidator();
        $validator->type($type, $field);

        return [$type, $content];
    }

    private function diagnostic(string $value): DsnDiagnostic
    {
        $parts = $this->splitTyped($value, 'Diagnostic-Code');

        return new DsnDiagnostic($parts[0], $parts[1]);
    }

    /**
     * @param array<string, list<string>> $values
     * @param list<string> $known
     */
    private function rejectDuplicateKnownFields(array $values, array $known): void
    {
        foreach ($known as $field) {
            if (isset($values[$field]) && count($values[$field]) > 1) {
                throw new MimeException('Duplicate DSN field: ' . $field);
            }
        }
    }

    /**
     * @param list<array{name: string, value: string}> $fields
     * @param list<string> $known
     */
    private function checkOrder(array $fields, array $known, DsnReportConfig $config): void
    {
        if ($config->validation === DsnAddressValidationMode::Lax) {
            return;
        }
        $last = -1;
        foreach ($fields as $field) {
            $index = array_search(strtolower($field['name']), array_map('strtolower', $known), true);
            if ($index === false) {
                continue;
            }
            if ($index < $last) {
                throw new MimeException('DSN fields are out of order.');
            }
            $last = $index;
        }
    }

    /**
     * @param list<array{name: string, value: string}> $fields
     * @param list<string> $known
     * @return array<string, list<string>>
     */
    private function extensions(array $fields, array $known): array
    {
        $extensions = [];
        foreach ($fields as $field) {
            if (in_array(strtolower($field['name']), array_map('strtolower', $known), true)) {
                continue;
            }
            $extensions[$field['name']][] = $field['value'];
        }

        return $extensions;
    }

    private function normalizeBody(string $body): string
    {
        if (str_contains($body, "\r") && preg_match("/\r(?!\n)/", $body) === 1) {
            throw new MimeException('DSN body contains a bare carriage return.');
        }

        return str_replace("\n", "\r\n", str_replace("\r\n", "\n", $body));
    }
}
