<?php

declare(strict_types=1);

/**
 * @version   24.44.6882
 * @package    Tests
 * @author     Bram <bram@brokenlinkchecker.dev>
 * @copyright 2023 - 2024 Bram Brambring (https://brambring.nl)
 * @license   GNU General Public License version 3 or later;
 */

namespace Blc\Tests\Plugins;

use Blc\Plugin\Blc\Weblinks\Extension\BlcPluginActor;
use Blc\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes;

/**
 * Test class for SiteStatus plugin
 *
 * @package     Joomla.UnitTest
 * @subpackage  SiteStatus

 *
 * @since       4.2.0
 */

#[Attributes\CoversClass(BlcPluginActor::class)]
class PlgBlcWeblinksTest extends UnitTestCase
{
    use \Blc\Tests\BlcExtractTraitTestsTrait;

    protected string $folder  = 'blc';
    protected string $element = 'weblinks';
    protected string $class   = BlcPluginActor::class;


    protected string $context      = 'com_weblinks.weblink';

    public function setUp(): void
    {
        parent::setUp();
        $this->checkPluginEnabled();
    }
    /**
     * somehow this fucks up the loaded plugings registration as listener.
     */
    #[Attributes\RunInSeparateProcess]
    public function testBootPluginService()
    {
        parent::testBootPluginService();
    }
    public static function fieldProvider()
    {
        return [
            ['url', 'links'],
            ['image_first', 'links'],
            ['image_second', 'links'],



        ];
    }
}
