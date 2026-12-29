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

namespace Horde\Mime\Test;

use Horde\Mime\Dsn\DsnAddress;
use Horde\Mime\Dsn\DsnNotifyOption;
use Horde\Mime\Dsn\DsnOptions;
use Horde\Mime\Dsn\DsnReturnMode;
use Horde\Mime\MimeException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DsnOptions::class)]
#[CoversClass(DsnNotifyOption::class)]
#[CoversClass(DsnReturnMode::class)]
class DsnOptionsTest extends TestCase
{
    public function testRendersOptionsInStableOrder(): void
    {
        $options = new DsnOptions(
            ret: DsnReturnMode::Headers,
            envid: 'batch+1',
            notify: [DsnNotifyOption::Failure, DsnNotifyOption::Delay],
            orcpt: DsnAddress::fromMailbox('δοκιμή@example.ελ'),
        );

        $this->assertSame(
            'RET=HDRS ENVID=batch+2B1 NOTIFY=failure,delay ORCPT=utf-8;δοκιμή@example.ελ',
            $options->toString(new TestCapabilities(smtpUtf8: true)),
        );
    }

    public function testNeverCannotBeCombined(): void
    {
        $this->expectException(MimeException::class);

        new DsnOptions(notify: [
            DsnNotifyOption::Never,
            DsnNotifyOption::Failure,
        ]);
    }

    public function testAsciiFallbackUsesXtextOrcpt(): void
    {
        $options = new DsnOptions(
            orcpt: DsnAddress::fromMailbox('δοκιμή@example.ελ'),
        );

        $this->assertStringContainsString(
            'ORCPT=utf-8;\\x{3B4}\\x{3BF}\\x{3BA}\\x{3B9}\\x{3BC}\\x{3AE}@example.\\x{3B5}\\x{3BB}',
            $options->toString(new TestCapabilities(smtpUtf8: false)),
        );
    }
}
