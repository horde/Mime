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

namespace Horde\Mime\Test\Headers;

use Horde\Mime\Headers\Subject;
use Horde\Mime\Rfc6532Mode;
use PHPUnit\Framework\TestCase;

/**
 * @coversNothing
 */
class SubjectTest extends TestCase
{
    public function testBasic(): void
    {
        $s = new Subject('Subject', 'Hello World');
        $this->assertSame('Subject', $s->name());
        $this->assertSame('Hello World', $s->value());
        $this->assertSame('Hello World', (string) $s);
    }

    public function testSendEncodeAscii(): void
    {
        $s = new Subject('Subject', 'Hello');
        $encoded = $s->sendEncode();
        $this->assertCount(1, $encoded);
        $this->assertStringContainsString('Subject: ', $encoded[0]);
    }

    public function testUtf8RenderingIsOptIn(): void
    {
        $subject = new Subject('Subject', 'Café');

        $this->assertStringNotContainsString('Café', $subject->sendEncode()[0]);
        $this->assertSame(
            'Subject: Café',
            $subject->sendEncode(mode: Rfc6532Mode::Enabled)[0],
        );
    }

    public function testHandles(): void
    {
        $this->assertSame(['subject'], Subject::handles());
    }
}
