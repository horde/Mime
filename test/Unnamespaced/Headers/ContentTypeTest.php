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
use Horde_Mime_Headers_ContentParam_ContentType;

/**
 * Tests for the Horde_Mime_Headers_ContentParam_ContentType class.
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
class ContentTypeTest extends TestCase
{
    /**
     * @dataProvider parsingOfInputProvider
     */
    #[DataProvider('parsingOfInputProvider')]
    public function testParsingOfInput($input, $expected_val, $expected_params)
    {
        $ob = new Horde_Mime_Headers_ContentParam_ContentType(
            'Content-Type',
            $input
        );

        $this->assertEquals(
            $expected_val,
            $ob->value
        );

        $params = $ob->params;
        ksort($params);

        $this->assertEquals(
            $expected_params,
            $params
        );
    }

    public static function parsingOfInputProvider()
    {
        return [
            [
                'text/plain',
                'text/plain',
                [],
            ],
            [
                '    TEXT/PLAIN',
                'text/plain',
                [],
            ],
            [
                ' modEL/hTmL   ',
                'model/html',
                [],
            ],
            [
                'bogus/foo',
                'x-bogus/foo',
                [],
            ],
            [
                " message/RFC822   ;   Filename=\"foo\";\n BAR=33 ; foo  = 22",
                'message/rfc822',
                [
                    'bar' => '33',
                    'filename' => 'foo',
                    'foo' => '22',
                ],
            ],
            [
                'foo',
                Horde_Mime_Headers_ContentParam_ContentType::DEFAULT_CONTENT_TYPE,
                [],
            ],
        ];
    }

    public function testClone()
    {
        $ob = new Horde_Mime_Headers_ContentParam_ContentType(
            'Content-Type',
            'text/plain; foo=bar;'
        );

        $ob2 = clone $ob;

        $ob->setContentParamValue('image/jpeg');
        $ob['foo'] = 123;

        $this->assertEquals(
            'text/plain',
            $ob2->value
        );
        $this->assertEquals(
            ['foo' => 'bar'],
            $ob2->params
        );
    }

    public function testSerialize()
    {
        $ob = new Horde_Mime_Headers_ContentParam_ContentType(
            'Content-Type',
            'text/plain; foo=bar;'
        );

        $ob2 = unserialize(serialize($ob));

        $this->assertEquals(
            'text/plain',
            $ob2->value
        );
        $this->assertEquals(
            ['foo' => 'bar'],
            $ob2->params
        );
    }

    public function testStaticCreateMethod()
    {
        $ob = Horde_Mime_Headers_ContentParam_ContentType::create();

        $this->assertEquals(
            $ob::DEFAULT_CONTENT_TYPE,
            $ob->value
        );

        $this->assertEmpty($ob->params);
    }

    public function testParamsReturnsACopyOfArray()
    {
        $ob = Horde_Mime_Headers_ContentParam_ContentType::create();
        $ob['foo'] = 'bar';

        $params = $ob->params;

        $params['foo'] = '123';

        $this->assertEquals(
            ['foo' => 'bar'],
            $ob->params
        );
    }

    /**
     * @dataProvider parsingContentTypeValueProvider
     */
    #[DataProvider('parsingContentTypeValueProvider')]
    public function testParsingContentTypeValue($value, $primary, $sub)
    {
        $ob = Horde_Mime_Headers_ContentParam_ContentType::create();
        $ob->setContentParamValue($value);

        $this->assertEquals(
            $primary,
            $ob->ptype
        );
        $this->assertEquals(
            $sub,
            $ob->stype
        );
    }

    public static function parsingContentTypeValueProvider()
    {
        return [
            [
                'text/plain',
                'text',
                'plain',
            ],
            [
                'TEXT/HTML',
                'text',
                'html',
            ],
            [
                'foo/bar',
                'x-foo',
                'bar',
            ],
            [
                'text/plain; charset=utf-8',
                'text',
                'plain',
            ],
        ];
    }

    /**
     * @dataProvider typeCharsetPropertyProvider
     */
    #[DataProvider('typeCharsetPropertyProvider')]
    public function testTypeCharsetProperty($value, $charset, $expected)
    {
        $ob = Horde_Mime_Headers_ContentParam_ContentType::create();
        $ob->setContentParamValue($value);
        $ob['charset'] = $charset;

        $this->assertEquals(
            $expected,
            $ob->type_charset
        );
    }

    public static function typeCharsetPropertyProvider()
    {
        return [
            [
                'text/plain',
                'utf-8',
                'text/plain; charset=utf-8',
            ],
            [
                'text/html',
                'utf-8',
                'text/html; charset=utf-8',
            ],
            [
                'image/jpeg',
                'utf-8',
                'image/jpeg',
            ],
        ];
    }

    /**
     * @dataProvider multipartPartsHaveBoundary
     */
    #[DataProvider('multipartPartsHaveBoundary')]
    public function testMultipartPartsHaveBoundary($value, $has_boundary)
    {
        $ob = Horde_Mime_Headers_ContentParam_ContentType::create();
        $ob->setContentParamValue($value);

        if ($has_boundary) {
            $this->assertArrayHasKey('boundary', $ob->params);
        } else {
            $this->assertArrayNotHasKey('boundary', $ob->params);
        }
    }

    public static function multipartPartsHaveBoundary()
    {
        return [
            [
                'text/plain',
                false,
            ],
            [
                'image/jpeg',
                false,
            ],
            [
                'multipart/mixed',
                true,
            ],
        ];
    }

    /**
     * @dataProvider charsetIsLowercaseProvider
     */
    #[DataProvider('charsetIsLowercaseProvider')]
    public function testCharsetIsLowercase($charset, $expected)
    {
        $ob = Horde_Mime_Headers_ContentParam_ContentType::create();
        $ob->setContentParamValue('text/plain');
        $ob['charset'] = $charset;

        $this->assertEquals(
            $expected,
            $ob['charset']
        );
    }

    public static function charsetIsLowercaseProvider()
    {
        return [
            [
                'utf-8',
                'utf-8',
            ],
            [
                'ISO-8859-1',
                'iso-8859-1',
            ],
            [
                'US-ASCII',
                null,
            ],
        ];
    }

    public function testMultipartCantUnsetBoundary()
    {
        $ob = Horde_Mime_Headers_ContentParam_ContentType::create();
        $ob->setContentParamValue('multipart/mixed');

        $this->assertNotEmpty($ob['boundary']);

        unset($ob['boundary']);

        $this->assertNotEmpty($ob['boundary']);
    }

    /**
     * @dataProvider isDefaultProvider
     */
    #[DataProvider('isDefaultProvider')]
    public function testIsDefault($value, $is_default)
    {
        $ob = new Horde_Mime_Headers_ContentParam_ContentType(
            'Content-Type',
            $value
        );

        if ($is_default) {
            $this->assertTrue($ob->isDefault());
        } else {
            $this->assertFalse($ob->isDefault());
        }
    }

    public static function isDefaultProvider()
    {
        return [
            [
                'text/plain',
                true,
            ],
            [
                'text/plain; charset=us-ascii',
                true,
            ],
            [
                'text/plain; charset=us-ascii; foo=bar',
                false,
            ],
            [
                'text/plain; charset=utf-8',
                false,
            ],
            [
                'text/html',
                false,
            ],
            [
                'text/html; charset=us-ascii',
                false,
            ],
            [
                'image/jpeg',
                false,
            ],
            [
                'image/jpeg; charset=utf-8',
                false,
            ],
        ];
    }

}
