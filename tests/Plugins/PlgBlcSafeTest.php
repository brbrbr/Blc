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


use Blc\Component\Blc\Administrator\Interface\BlcCheckerInterface as HTTP_CODES;
use Blc\Plugin\Blc\Safe\Extension\BlcPluginActor;
use Blc\Tests\UnitTestCase;
use Joomla\CMS\Component\ComponentHelper;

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
class PlgBlcSafeTest extends UnitTestCase
{
    protected string $folder  = 'blc';
    protected string $element = 'safe';
    protected string $class   = BlcPluginActor::class;
    protected string $context = 'safe';


    /**
     *  @since 26.54.8781 
     */

    public function setUp(): void
    {
        parent::setUp();
        $this->checkPluginEnabled();
    }

    /**
     *  @since 26.54.8781 
     */
    public function testBootPluginService()
    {
        parent::testBootPluginService();
    }
    /**
     *  @since 26.54.8781 
     */
    public function testCanBoot()
    {
        $this->bootPlugin(assert: true);
    }

    /**
     *  @since 26.54.8781 
     */
    public function testcanNotCheckLink()
    {
        $url      = 'index.php';
        $linkItem = $this->loadLinkItem($url);

        $checker  = $this->bootPlugin();
        $canCheck =  $checker->canCheckLink($linkItem);
        $this->assertSame($canCheck, HTTP_CODES::BLC_CHECK_FALSE);

        $url      = 'mailto:test@example.com';
        $linkItem = $this->loadLinkItem($url);
        $canCheck =  $checker->canCheckLink($linkItem);
        $this->assertSame($canCheck, HTTP_CODES::BLC_CHECK_FALSE);

        $url      = 'https://example.com';
        $linkItem = $this->loadLinkItem($url);
        $linkItem->broken = HTTP_CODES::BLC_BROKEN_TRUE;
        $canCheck =  $checker->canCheckLink($linkItem);

        $this->assertSame($canCheck, HTTP_CODES::BLC_CHECK_FALSE);
    }
    /**
     *  @since 26.54.8781 
     */
    public function testcanCheckLink()
    {
        $url      = 'https://example.com';
        $linkItem = $this->loadLinkItem($url);
        $checker  = $this->bootPlugin();
        $canCheck =  $checker->canCheckLink($linkItem);

        $this->assertSame($canCheck, HTTP_CODES::BLC_CHECK_TRUE);
    }
    /**
     *  @since 26.54.8781 
     */
    public function testCheckLink()
    {
        $url      = 'https://example.com';
        $linkItem = $this->loadLinkItem($url);
        $checker  = $this->bootPlugin();
        $checker->checkLink($linkItem);
        $this->assertArrayHasKey(BlcPluginActor::class, $linkItem->log);
        $logEntry = $linkItem->log[BlcPluginActor::class];
        $this->assertNotNull($logEntry['safe'], $logEntry['error'] ?? 'no error string');
        $this->assertTrue($logEntry['safe']);
    }
    /**
     *  @since 26.54.8781 
     */
    public function testThreadLink()
    {
        $checker  = $this->bootPlugin();
        $url      = 'https://testsafebrowsing.appspot.com/s/malware.html?c=' . time();
        //   $url ='https://malware.testing.google.test';
        $this->deleteLink($url);
        $linkItem = $this->loadLinkItem($url);

        $checker->checkLink($linkItem);
        $this->assertArrayHasKey(BlcPluginActor::class, $linkItem->log);
        $logEntry = $linkItem->log[BlcPluginActor::class];
        $this->assertArrayNotHasKey('cache', $logEntry, json_encode($linkItem->log));
        $this->assertNotNull($logEntry['safe'], $logEntry['error'] ?? 'no error string');
        $this->assertFalse($logEntry['safe'], json_encode($linkItem->log));
        $this->assertEquals($linkItem->broken, HTTP_CODES::BLC_BROKEN_TRUE);
        $this->assertEquals($linkItem->http_code, HTTP_CODES::BLC_SAFE_BROWSE_THREAT_CODE);
        $linkItem->save();
        $linkItem->saveStorage();


        return $url;
    }
    /**
     *  @since 26.54.8781 
     */
    #[Attributes\Depends('testThreadLink')]
    public function testThreadLinkCache(string $url)
    {
        $checker  = $this->bootPlugin();
        $linkItem = $this->loadLinkItem($url);
        $linkItem->loadStorage();

        $checker->checkLink($linkItem);
        $this->assertArrayHasKey(BlcPluginActor::class, $linkItem->log);
        $this->assertArrayHasKey('cache', $linkItem->log[BlcPluginActor::class]);
    }
}
