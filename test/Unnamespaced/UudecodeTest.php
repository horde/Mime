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

namespace Horde\Mime\Test\Unnamespaced;

use PHPUnit\Framework\TestCase;
use Horde_Mime_Uudecode;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for the Horde_Mime_Uudecode class.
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
class UudecodeTest extends TestCase
{
    /**
     * @dataProvider uudecodeProvider
     */
    #[DataProvider('uudecodeProvider')]
    public function testUudecode($data, $expected)
    {
        $uudecode = new Horde_Mime_Uudecode($data);

        $this->assertEquals(
            count($expected),
            count($uudecode)
        );

        $res = iterator_to_array($uudecode);

        foreach ($expected as $key => $val) {
            foreach (['data', 'name', 'perm'] as $key2 => $val2) {
                $this->assertArrayHasKey($val2, $res[$key]);
                $this->assertEquals(
                    $val[$key2],
                    $res[$key][$val2]
                );
            }
        }
    }

    public static function uudecodeProvider()
    {
        return [
            [
                file_get_contents(__DIR__ . '/fixtures/uudecode.txt'),
                [
                    ['Test string', 'test.txt', 644],
                    ['2nd string', 'test2.txt', 755],
                ],
            ],
        ];
    }

}
