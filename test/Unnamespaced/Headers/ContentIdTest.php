<?php

/**
 * Copyright 2015-2026 The Horde Project (https://www.horde.org/)
 *
 * @author    Ralf Lang <ralf.lang@horde.org>
 * @category   Horde
 * @copyright  2015-2026 The Horde Project
 * @license    https://www.horde.org/licenses/lgpl21 LGPL 2.1
 * @package    Mime
 * @subpackage UnitTests
 */

namespace Horde\Mime\Test\Unnamespaced\Headers;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Horde_Mime_Headers_ContentId;

/**
 * Tests for the Horde_Mime_Headers_ContentId class.
 *
 * @author     Michael Slusarz <slusarz@horde.org>
 * @category   Horde
 * @copyright  2015-2026 The Horde Project
 * @internal
 * @license    https://www.horde.org/licenses/lgpl21 LGPL 2.1
 * @package    Mime
 * @subpackage UnitTests
 * @coversNothing
 */
class ContentIdTest extends TestCase
{
    /**
     * @dataProvider valueProvider
     */
    #[DataProvider('valueProvider')]
    public function testValue($input, $expected_val)
    {
        $ob = new Horde_Mime_Headers_ContentId(null, $input);

        $this->assertEquals(
            $expected_val,
            $ob->value
        );

        $this->assertFalse($ob->isDefault());
    }

    public static function valueProvider()
    {
        return [
            [
                'foo',
                '<foo>',
            ],
            [
                '<foo>',
                '<foo>',
            ],
            [
                '<<foo',
                '<foo>',
            ],
        ];
    }

    public function testClone()
    {
        $ob = new Horde_Mime_Headers_ContentId(null, 'foo');

        $ob2 = clone $ob;

        $ob->setValue('bar');

        $this->assertEquals(
            '<foo>',
            $ob2->value
        );
    }

    public function testSerialize()
    {
        $ob = new Horde_Mime_Headers_ContentId(null, 'foo');

        $ob2 = unserialize(serialize($ob));

        $this->assertEquals(
            '<foo>',
            $ob2->value
        );
    }

    public function testStaticCreateMethod()
    {
        $ob = Horde_Mime_Headers_ContentId::create();

        $this->assertStringMatchesFormat(
            '<%s@%a>',
            $ob->value
        );
    }

}
