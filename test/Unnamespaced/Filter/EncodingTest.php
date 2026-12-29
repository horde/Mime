<?php

/**
 * Copyright 2014-2026 The Horde Project (https://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see https://www.horde.org/licenses/lgpl21.
 *
 * @author    Ralf Lang <ralf.lang@horde.org>
 * @category   Horde
 * @copyright  2014-2026 The Horde Project
 * @license    https://www.horde.org/licenses/lgpl21 LGPL 2.1
 * @package    Mime
 * @subpackage UnitTests
 */

namespace Horde\Mime\Test\Unnamespaced\Filter;

use PHPUnit\Framework\Attributes\DataProvider;
use Horde_Test_Case;
use stdClass;

/**
 * Test for the SMTP BODY filter.
 *
 * @author     Michael Slusarz <slusarz@horde.org>
 * @category   Horde
 * @copyright  2014-2026 The Horde Project
 * @ignore
 * @license    https://www.horde.org/licenses/lgpl21 LGPL 2.1
 * @package    Mime
 * @subpackage UnitTests
 * @coversNothing
 */
class EncodingTest extends Horde_Test_Case
{
    /**
     * @dataProvider bodyFilterProvider()
     */
    #[DataProvider('bodyFilterProvider')]
    public function testBodyFilter($data, $result)
    {
        $params = new stdClass();

        $stream = fopen('php://temp', 'r+');
        stream_filter_register('horde_smtp_body', 'Horde_Mime_Filter_Encoding');
        stream_filter_append(
            $stream,
            'horde_smtp_body',
            STREAM_FILTER_WRITE,
            $params
        );

        fwrite($stream, $data);
        fclose($stream);

        $this->assertEquals(
            $result,
            $params->body
        );
    }

    public static function bodyFilterProvider()
    {
        return [
            [
                "This is 7-bit\r\ndata.",
                false,
            ],
            [
                str_repeat('A', 900) . "This is also 7-bit\r\ndata.",
                false,
            ],
            [
                "This is 7-bit\rdata\rwith\rCR\rline-endings.",
                false,
            ],
            [
                "This is 7-bit\ndata\nwith\nLF\nline-endings.",
                false,
            ],
            [
                "This is 7-bit\r\ndata\nwith\rinconsistent\r\nline-endings.",
                false,
            ],
            [
                "This is 8-bit åå\r\ndata.",
                '8bit',
            ],
            [
                str_repeat('A', 900) . "This is also 8-bit åå\r\ndata.",
                '8bit',
            ],
            [
                "This is 8-bit åå\rdata\rwith\rCR\rline-endings.",
                '8bit',
            ],
            [
                "This is 8-bit åå\ndata\nwith\nLF\nline-endings.",
                '8bit',
            ],
            [
                "This is binary \0\r\ndata.",
                'binary',
            ],
            [
                str_repeat('A', 1500) . "This is also binary data.",
                'binary',
            ],
            [
                str_repeat('A', 1500) . "This is also binary åå\r\ndata.",
                'binary',
            ],
        ];
    }

}
