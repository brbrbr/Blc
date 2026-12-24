<?php

declare(strict_types=1);

/**
 * @version   24.44
 * @package    Com_Blc
 * @author     Bram <bram@brokenlinkchecker.dev>
 * @copyright 2023 - 2024 Bram Brambring (https://brambring.nl)
 * @license   GNU General Public License version 3 or later;
 *

 *
 */

namespace Blc\Component\Blc\Administrator\Parser;

\defined('_JEXEC') or die;


use Blc\Component\Blc\Administrator\Interface\BlcParserInterface;

class ImgParser extends BlcTagParser implements BlcParserInterface
{
    /**
     * Property instance.
     *
     * @var  Blc\Component\Blc\Administrator\Blc\BlcModule
     *
     */

    protected string $parserName = 'img';
    protected string $attribute  = 'src';
    protected string $element    = 'img';
    protected bool $canSetAlt    = true;

    protected function getAnchor(array $result): string
    {
        return ($result['attributes']['alt'] ?? self::BLC_EMPTY_ALT) ?: self::BLC_EMPTY_ALT;
    }
}
