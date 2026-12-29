<?php

/**
 * Copyright 2026 The Horde Project (https://www.horde.org/)
 *
 * @author     Torben Dannhauer <torben@dannhauer.de>
 * @category   Horde
 * @copyright  2026 The Horde Project
 * @license    https://www.horde.org/licenses/lgpl21 LGPL 2.1
 * @package    Mime
 * @subpackage UnitTests
 */

namespace Horde\Mime\Test\Unnamespaced\Headers;

use PHPUnit\Framework\TestCase;
use Horde_Mime_Headers;
use Horde_Mime_Headers_Element_Multiple;
use Horde_Mime_Headers_IdentificationMulti;
use Horde_Mime_Headers_MessageId;

/**
 * Tests for the Horde_Mime_Headers_IdentificationMulti class.
 *
 * @author     Torben Dannhauer <torben@dannhauer.de>
 * @category   Horde
 * @copyright  2026 The Horde Project
 * @internal
 * @license    https://www.horde.org/licenses/lgpl21 LGPL 2.1
 * @package    Mime
 * @subpackage UnitTests
 * @coversNothing
 */
class IdentificationMultiTest extends TestCase
{
    public function testResentMessageIdIsAnIdentificationHeader(): void
    {
        $hdrs = new Horde_Mime_Headers();
        $hdrs->addHeader('Resent-Message-ID', '<resent1@example.com>');

        $ob = $hdrs['Resent-Message-ID'];

        $this->assertInstanceOf(Horde_Mime_Headers_IdentificationMulti::class, $ob);
        $this->assertInstanceOf(Horde_Mime_Headers_Element_Multiple::class, $ob);
        $this->assertSame('Resent-Message-ID', $ob->name);
        $this->assertSame(
            ['<resent1@example.com>'],
            $ob->getIdentificationOb()->ids
        );
    }

    public function testAcceptsMessageIdObject(): void
    {
        $msg_id = Horde_Mime_Headers_MessageId::create();

        $hdrs = new Horde_Mime_Headers();
        $hdrs->addHeader('Resent-Message-ID', $msg_id);

        $this->assertSame(
            [$msg_id->value],
            $hdrs['Resent-Message-ID']->value
        );
        $this->assertSame(
            [$msg_id->value],
            $hdrs['Resent-Message-ID']->getIdentificationOb()->ids
        );
    }

    public function testEachResentBlockAddsAValue(): void
    {
        $hdrs = new Horde_Mime_Headers();
        $hdrs->addHeader('Resent-Message-ID', '<resent2@example.com>');
        $hdrs->addHeader('Resent-Message-ID', '<resent1@example.com>');

        $this->assertSame(
            ['<resent2@example.com>', '<resent1@example.com>'],
            $hdrs['Resent-Message-ID']->value
        );
        $this->assertSame(
            ['<resent2@example.com>', '<resent1@example.com>'],
            $hdrs['Resent-Message-ID']->getIdentificationOb()->ids
        );
    }

    public function testMessageIdIsLeftAlone(): void
    {
        $hdrs = new Horde_Mime_Headers();
        $hdrs->addHeader('Message-ID', '<original@example.com>');
        $hdrs->addHeader('Resent-Message-ID', '<resent1@example.com>');

        $this->assertInstanceOf(
            Horde_Mime_Headers_MessageId::class,
            $hdrs['Message-ID']
        );
        $this->assertSame('<original@example.com>', $hdrs['Message-ID']->value);
        $this->assertSame(
            ['<original@example.com>'],
            $hdrs['Message-ID']->getIdentificationOb()->ids
        );
    }

    public function testParseHeaders(): void
    {
        $hdrs = Horde_Mime_Headers::parseHeaders(
            "Resent-Message-ID: <resent2@example.com>\n"
            . "Resent-Date: Sun, 06 Dec 2026 10:00:00 +0000\n"
            . "Resent-Message-ID: <resent1@example.com>\n"
            . "Message-ID: <original@example.com>\n"
            . "Subject: Test\n\n"
        );

        $this->assertInstanceOf(
            Horde_Mime_Headers_IdentificationMulti::class,
            $hdrs['Resent-Message-ID']
        );
        $this->assertSame(
            ['<resent2@example.com>', '<resent1@example.com>'],
            $hdrs['Resent-Message-ID']->getIdentificationOb()->ids
        );
        $this->assertSame(
            ['<original@example.com>'],
            $hdrs['Message-ID']->getIdentificationOb()->ids
        );
    }

    public function testToStringWritesOneLinePerValue(): void
    {
        $hdrs = new Horde_Mime_Headers();
        $hdrs->addHeader('Resent-Message-ID', '<resent2@example.com>');
        $hdrs->addHeader('Resent-Message-ID', '<resent1@example.com>');

        $this->assertSame(
            "Resent-Message-ID: <resent2@example.com>\n"
            . "Resent-Message-ID: <resent1@example.com>\n\n",
            $hdrs->toString()
        );
    }

    public function testSerialize(): void
    {
        $hdrs = new Horde_Mime_Headers();
        $hdrs->addHeader('Resent-Message-ID', '<resent2@example.com>');
        $hdrs->addHeader('Resent-Message-ID', '<resent1@example.com>');

        $hdrs2 = unserialize(serialize($hdrs));

        $this->assertInstanceOf(
            Horde_Mime_Headers_IdentificationMulti::class,
            $hdrs2['Resent-Message-ID']
        );
        $this->assertSame(
            ['<resent2@example.com>', '<resent1@example.com>'],
            $hdrs2['Resent-Message-ID']->getIdentificationOb()->ids
        );
    }
}
