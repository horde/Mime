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

final readonly class DsnPerMessageFields
{
    /**
     * @param array<string, list<string>> $extensions
     */
    public function __construct(
        public string $reportingMtaType,
        public string $reportingMta,
        public ?string $originalEnvelopeId = null,
        public ?string $dsnGatewayType = null,
        public ?string $dsnGateway = null,
        public ?string $receivedFromMtaType = null,
        public ?string $receivedFromMta = null,
        public ?string $arrivalDate = null,
        public array $extensions = [],
    ) {
        $validator = new DsnFieldValidator();
        $validator->type($this->reportingMtaType, 'Reporting-MTA');
        $validator->value($this->reportingMta, 'Reporting-MTA');
        foreach ([
            'Original-Envelope-Id' => $this->originalEnvelopeId,
            'Arrival-Date' => $this->arrivalDate,
        ] as $field => $value) {
            if ($value !== null) {
                $validator->value($value, $field);
            }
        }
        self::validatePair($this->dsnGatewayType, $this->dsnGateway, 'DSN-Gateway');
        self::validatePair($this->receivedFromMtaType, $this->receivedFromMta, 'Received-From-MTA');
        foreach ($this->extensions as $name => $values) {
            $validator->type($name, 'Extension field');
            foreach ($values as $value) {
                $validator->value($value, $name);
            }
        }
    }

    /**
     * @return list<array{string, string}>
     */
    public function fields(): array
    {
        $fields = [];
        if ($this->originalEnvelopeId !== null) {
            $fields[] = ['Original-Envelope-Id', $this->originalEnvelopeId];
        }
        $fields[] = [
            'Reporting-MTA',
            $this->reportingMtaType . ';' . $this->reportingMta,
        ];
        if ($this->dsnGatewayType !== null) {
            $fields[] = ['DSN-Gateway', $this->dsnGatewayType . ';' . $this->dsnGateway];
        }
        if ($this->receivedFromMtaType !== null) {
            $fields[] = [
                'Received-From-MTA',
                $this->receivedFromMtaType . ';' . $this->receivedFromMta,
            ];
        }
        if ($this->arrivalDate !== null) {
            $fields[] = ['Arrival-Date', $this->arrivalDate];
        }
        foreach ($this->extensions as $name => $values) {
            foreach ($values as $value) {
                $fields[] = [$name, $value];
            }
        }

        return $fields;
    }

    private static function validatePair(?string $type, ?string $value, string $field): void
    {
        if (($type === null) !== ($value === null)) {
            throw new MimeException($field . ' type and value must occur together.');
        }
        if ($type !== null) {
            $validator = new DsnFieldValidator();
            $validator->type($type, $field);
            $validator->value($value, $field);
        }
    }
}
