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

final class GlobalDeliveryStatusBuilder
{
    public function __construct(
        private readonly string $reportingMta,
        private readonly string $reportingMtaType = 'dns',
    ) {}

    /**
     * @param list<SmtpRecipientResult> $results
     */
    public function fromSmtpResults(
        array $results,
        ?string $originalEnvelopeId = null,
    ): GlobalDeliveryStatus {
        $recipients = [];
        foreach ($results as $result) {
            $recipients[] = new DsnPerRecipientFields(
                finalRecipient: $result->recipient,
                action: $result->action(),
                status: $result->enhancedStatus,
                diagnostic: new DsnDiagnostic('smtp', $result->diagnostic),
            );
        }

        return new GlobalDeliveryStatus(
            perMessage: new DsnPerMessageFields(
                reportingMtaType: $this->reportingMtaType,
                reportingMta: $this->reportingMta,
                originalEnvelopeId: $originalEnvelopeId,
            ),
            recipients: $recipients,
        );
    }
}
