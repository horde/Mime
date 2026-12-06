<?php

/**
 * Copyright 2026 The Horde Project (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.horde.org/licenses/lgpl21.
 *
 * @author    Torben Dannhauer <torben@dannhauer.de>
 * @category  Horde
 * @copyright 2026 The Horde Project
 * @license   http://www.horde.org/licenses/lgpl21 LGPL 2.1
 * @package   Mime
 */

/**
 * This class represents identification headers that may appear multiple
 * times in a message part, once per resent block (RFC 5322 [3.6.6]).
 *
 * @author    Torben Dannhauer <torben@dannhauer.de>
 * @category  Horde
 * @copyright 2026 The Horde Project
 * @license   http://www.horde.org/licenses/lgpl21 LGPL 2.1
 * @package   Mime
 */
class Horde_Mime_Headers_IdentificationMulti extends Horde_Mime_Headers_Element_Multiple
{
    /**
     * Get the identification object for all header values.
     *
     * @return Horde_Mail_Rfc822_Identification  Identification object. Its
     *                                           ids property lists the IDs
     *                                           of every header value, in
     *                                           header order.
     */
    public function getIdentificationOb()
    {
        return new Horde_Mail_Rfc822_Identification(
            implode(' ', $this->_values)
        );
    }

    /**
     */
    public static function getHandles()
    {
        return [
            // Mail: RFC 5322 (Identification that can appear in multiple
            // resent blocks)
            'resent-message-id',
        ];
    }

}
