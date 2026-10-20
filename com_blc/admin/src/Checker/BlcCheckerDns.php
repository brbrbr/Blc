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

namespace Blc\Component\Blc\Administrator\Checker;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects
use Blc\Component\Blc\Administrator\Blc\BlcModule;
use Blc\Component\Blc\Administrator\Interface\BlcCheckerInterface;
use Blc\Component\Blc\Administrator\Checker\BlcCheckerHttpBase;
use Blc\Component\Blc\Administrator\Table\LinkTable;
use Joomla\CMS\Uri\Uri;

class BlcCheckerDns extends BlcModule implements BlcCheckerInterface
{


    public function canCheckLink(LinkTable $linkItem): int
    {
        //do not check checked links
        trigger_error('BlcCheckerDns::canCheckLink is deprecated,  this is done in  the HTTP checker', E_USER_DEPRECATED);
        return self::BLC_CHECK_FALSE;
    }

    public function checkLink(LinkTable &$linkItem): void
    {
        trigger_error('BlcCheckerDns::checkLink is deprecated, this is done in  the HTTP checker', E_USER_DEPRECATED);
    }
}
