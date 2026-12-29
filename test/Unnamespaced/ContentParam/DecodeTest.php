<?php

/**
 * Copyright 2010-2026 The Horde Project (https://www.horde.org/)
 *
 * @author    Ralf Lang <ralf.lang@horde.org>
 * @category   Horde
 * @copyright  2010-2026 The Horde Project
 * @license    https://www.horde.org/licenses/lgpl21 LGPL 2.1
 * @package    Mime
 * @subpackage UnitTests
 */

namespace Horde\Mime\Test\Unnamespaced\ContentParam;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Horde_Mime_ContentParam_Decode;

/**
 * Tests for the Horde_Mime_ContentParam_Decode class.
 *
 * @author     Michael Slusarz <slusarz@horde.org>
 * @category   Horde
 * @copyright  2010-2026 The Horde Project
 * @internal
 * @license    https://www.horde.org/licenses/lgpl21 LGPL 2.1
 * @package    Mime
 * @subpackage UnitTests
 * @coversNothing
 */
class DecodeTest extends TestCase
{
    /**
     * @dataProvider decodeProvider
     */
    #[DataProvider('decodeProvider')]
    public function testDecode($string, $expected)
    {
        $decode = new Horde_Mime_ContentParam_Decode();
        $res = $decode->decode($string);

        ksort($res);

        $this->assertEquals(
            $expected,
            $res
        );
    }

    public static function decodeProvider()
    {
        return [
            [
                'foo=bar',
                [
                    'foo' => 'bar',
                ],
            ],
            [
                'foofoo=b',
                [
                    'foofoo' => 'b',
                ],
            ],
            [
                'f=barbar',
                [
                    'f' => 'barbar',
                ],
            ],
            [
                'foo=bar; a=b',
                [
                    'a' => 'b',
                    'foo' => 'bar',
                ],
            ],
            [
                '  foo =    bar    ; a     =b ;c   =   d   ',
                [
                    'a' => 'b',
                    'c' => 'd',
                    'foo' => 'bar',
                ],
            ],
        ];
    }

}
