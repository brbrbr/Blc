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

namespace Blc\Component\Blc\Administrator\Interface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Blc\Component\Blc\Administrator\Event\BlcEvent;
use Blc\Component\Blc\Administrator\Event\BlcExtractEvent;
use Blc\Component\Blc\Administrator\Table\LinkTable;

interface BlcExtractInterface
{
    /**
     * @param \stdClass $instance
     */
    public function getTitle($instance): string;
    /**
     * @param \stdClass $instance
     */
    public function getViewLink($instance): string;
    /**
     * @param \stdClass $instance
     */
    public function getEditLink($instance): string;

    public function onBlcExtract(BlcExtractEvent $event): void;
    public function onBlcContainerChanged(BlcEvent $event): void;
    public function onBlcExtensionAfterSave(BlcEvent $event): void;
    /**
     * @param LinkTable $link
     * @param object $instance  - join of instance and synch
     * @param string $newUrl
     *
     */
    public function replaceLink(LinkTable $link, object $instance, string $newUrl): void;
}
