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

use Horde\Mime\Headers\HeaderCollection;
use Horde\Mime\Headers\HeaderRegistry;
use Horde\Mime\Headers\IdentificationMulti;
use Horde\Mime\Headers\MessageId;
use PHPUnit\Framework\TestCase;

/**
 * @coversNothing
 */
class IdentificationMultiTest extends TestCase
{
    public function testIds(): void
    {
        $h = new IdentificationMulti(
            'Resent-Message-ID',
            ['<resent2@example.com>', '<resent1@example.com>'],
        );

        $this->assertSame('Resent-Message-ID', $h->name());
        $this->assertCount(2, $h->values());
        $this->assertSame(
            ['resent2@example.com', 'resent1@example.com'],
            $h->ids(),
        );
    }

    public function testWithValue(): void
    {
        $h = new IdentificationMulti('Resent-Message-ID', ['<resent2@example.com>']);
        $h2 = $h->withValue('<resent1@example.com>');

        $this->assertCount(1, $h->values());
        $this->assertCount(2, $h2->values());
        $this->assertSame(
            ['resent2@example.com', 'resent1@example.com'],
            $h2->ids(),
        );
    }

    public function testSendEncode(): void
    {
        $h = new IdentificationMulti(
            'Resent-Message-ID',
            ['<resent2@example.com>', '<resent1@example.com>'],
        );

        $this->assertSame(
            [
                'Resent-Message-ID: <resent2@example.com>',
                'Resent-Message-ID: <resent1@example.com>',
            ],
            $h->sendEncode(),
        );
    }

    public function testHandles(): void
    {
        $this->assertSame(['resent-message-id'], IdentificationMulti::handles());
    }

    public function testRegistryResolves(): void
    {
        $registry = new HeaderRegistry();

        $this->assertSame(
            IdentificationMulti::class,
            $registry->resolve('Resent-Message-ID'),
        );
        $this->assertSame(MessageId::class, $registry->resolve('Message-ID'));
    }

    public function testParseKeepsEveryResentMessageId(): void
    {
        $raw = "Resent-Message-ID: <resent2@example.com>\r\n"
            . "Resent-Date: Sun, 06 Dec 2026 10:00:00 +0000\r\n"
            . "Resent-Message-ID: <resent1@example.com>\r\n"
            . "Message-ID: <original@example.com>\r\n\r\n";
        $c = HeaderCollection::parse($raw);

        $resent = $c->get('Resent-Message-ID');
        $this->assertInstanceOf(IdentificationMulti::class, $resent);
        $this->assertSame(
            ['resent2@example.com', 'resent1@example.com'],
            $resent->ids(),
        );

        $this->assertInstanceOf(MessageId::class, $c->messageId());
        $this->assertSame(['original@example.com'], $c->messageId()->ids());
    }

    public function testWithRaw(): void
    {
        $c = (new HeaderCollection())
            ->withRaw('Resent-Message-ID', '<resent1@example.com>');

        $resent = $c->get('Resent-Message-ID');
        $this->assertInstanceOf(IdentificationMulti::class, $resent);
        $this->assertSame(['resent1@example.com'], $resent->ids());
    }

    public function testToArray(): void
    {
        $c = (new HeaderCollection())->with(new IdentificationMulti(
            'Resent-Message-ID',
            ['<resent2@example.com>', '<resent1@example.com>'],
        ));

        $this->assertSame(
            ['<resent2@example.com>', '<resent1@example.com>'],
            $c->toArray()['Resent-Message-ID'],
        );
    }
}
