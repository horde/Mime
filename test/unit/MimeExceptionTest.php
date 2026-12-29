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

use Horde\Mime\MimeException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * @coversNothing
 */
class MimeExceptionTest extends TestCase
{
    public function testExtendsRuntimeException(): void
    {
        $e = new MimeException('test');
        $this->assertInstanceOf(RuntimeException::class, $e);
        $this->assertSame('test', $e->getMessage());
    }
}
