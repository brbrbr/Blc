<?php

declare(strict_types=1);

/**
 * @version   24.44.6882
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

class IframeParser extends BlcTagParser implements BlcParserInterface
{
    protected string $parserName = 'iframe';



    protected string $attribute  = 'src';
    protected string $element    = 'iframe';

    /**
     *
     * @param   array<string>  $result
     *
     * @return  string
     */

    protected function getAnchor(array $result): string
    {
        return 'Iframe tag';
    }
}
