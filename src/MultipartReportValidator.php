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

final class MultipartReportValidator
{
    public function validate(Part $part): void
    {
        if ($part->fullType() !== 'multipart/report') {
            throw new MimeException('Part is not multipart/report.');
        }

        if ($part->childCount() < 2 || $part->childCount() > 3) {
            throw new MimeException('multipart/report must contain two or three parts.');
        }

        $reportType = strtolower((string) $part->contentType()->param('report-type'));
        if ($reportType === '') {
            throw new MimeException('multipart/report is missing report-type.');
        }

        $secondType = $part->children[1]->fullType();
        $allowedSecond = match ($reportType) {
            'delivery-status' => [
                'message/delivery-status',
                'message/global-delivery-status',
            ],
            'disposition-notification' => [
                'message/disposition-notification',
                'message/global-disposition-notification',
            ],
            default => [],
        };
        if (!in_array($secondType, $allowedSecond, true)) {
            throw new MimeException('Invalid multipart/report status part.');
        }

        if ($part->childCount() === 3) {
            $thirdType = $part->children[2]->fullType();
            if (!in_array($thirdType, [
                'message/rfc822',
                'message/global',
                'text/rfc822-headers',
                'message/global-headers',
            ], true)) {
                throw new MimeException('Invalid multipart/report returned-content part.');
            }
            if ($thirdType === 'message/global-headers'
                && $part->children[2]->contentType()->charset() !== null) {
                throw new MimeException('message/global-headers must not have a charset parameter.');
            }
        }
    }

    public function validatePart(Part $part): void
    {
        if ($part->fullType() === 'message/global-headers'
            && $part->contentType()->charset() !== null) {
            throw new MimeException('message/global-headers must not have a charset parameter.');
        }
    }
}
