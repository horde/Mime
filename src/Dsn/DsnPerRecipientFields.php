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

final readonly class DsnPerRecipientFields
{
    /**
     * @param list<DsnLocalizedDiagnostic> $localizedDiagnostics
     * @param array<string, list<string>> $extensions
     */
    public function __construct(
        public DsnAddress $finalRecipient,
        public string $action,
        public string $status,
        public ?DsnAddress $originalRecipient = null,
        public ?string $remoteMtaType = null,
        public ?string $remoteMta = null,
        public ?DsnDiagnostic $diagnostic = null,
        public array $localizedDiagnostics = [],
        public ?string $lastAttemptDate = null,
        public ?string $finalLogId = null,
        public ?string $willRetryUntil = null,
        public array $extensions = [],
    ) {
        $validator = new DsnFieldValidator();
        $validator->value($this->action, 'Action');
        if (!in_array(strtolower($this->action), [
            'failed',
            'delayed',
            'delivered',
            'relayed',
            'expanded',
        ], true)) {
            throw new MimeException('Invalid DSN action value.');
        }
        $validator->status($this->status);

        if (($this->remoteMtaType === null) !== ($this->remoteMta === null)) {
            throw new MimeException('Remote-MTA type and value must occur together.');
        }
        if ($this->remoteMtaType !== null) {
            $validator->type($this->remoteMtaType, 'Remote-MTA');
            $validator->value($this->remoteMta, 'Remote-MTA');
        }
        foreach ([
            'Last-Attempt-Date' => $this->lastAttemptDate,
            'Final-Log-ID' => $this->finalLogId,
            'Will-Retry-Until' => $this->willRetryUntil,
        ] as $field => $value) {
            if ($value !== null) {
                $validator->value($value, $field);
            }
        }
        foreach ($this->extensions as $name => $values) {
            $validator->type($name, 'Extension field');
            foreach ($values as $value) {
                $validator->value($value, $name);
            }
        }

        $languages = [];
        foreach ($this->localizedDiagnostics as $diagnostic) {
            $language = strtolower($diagnostic->language);
            if (isset($languages[$language])) {
                throw new MimeException('Duplicate Localized-Diagnostic language tag.');
            }
            $languages[$language] = true;
        }
    }

    /**
     * @return list<array{string, string}>
     */
    public function fields(): array
    {
        $fields = [];
        if ($this->originalRecipient !== null) {
            $fields[] = ['Original-Recipient', $this->originalRecipient->toString()];
        }
        $fields[] = ['Final-Recipient', $this->finalRecipient->toString()];
        $fields[] = ['Action', $this->action];
        $fields[] = ['Status', $this->status];
        if ($this->remoteMtaType !== null) {
            $fields[] = ['Remote-MTA', $this->remoteMtaType . ';' . $this->remoteMta];
        }
        if ($this->diagnostic !== null) {
            $fields[] = ['Diagnostic-Code', $this->diagnostic->fieldValue()];
        }
        foreach ($this->localizedDiagnostics as $diagnostic) {
            $fields[] = ['Localized-Diagnostic', $diagnostic->fieldValue()];
        }
        if ($this->lastAttemptDate !== null) {
            $fields[] = ['Last-Attempt-Date', $this->lastAttemptDate];
        }
        if ($this->finalLogId !== null) {
            $fields[] = ['Final-Log-ID', $this->finalLogId];
        }
        if ($this->willRetryUntil !== null) {
            $fields[] = ['Will-Retry-Until', $this->willRetryUntil];
        }
        foreach ($this->extensions as $name => $values) {
            foreach ($values as $value) {
                $fields[] = [$name, $value];
            }
        }

        return $fields;
    }
}
