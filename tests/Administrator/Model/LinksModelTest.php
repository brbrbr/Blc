<?php

declare(strict_types=1);

/**
 * @version   24.44.6882
 * @package    Tests
 * @author     Bram <bram@brokenlinkchecker.dev>
 * @copyright 2023 - 2024 Bram Brambring (https://brambring.nl)
 * @license   GNU General Public License version 3 or later;
 */

namespace Blc\Tests\Administrator\Model;

use Blc\Component\Blc\Administrator\Event\BlcExtractEvent;
use Blc\Component\Blc\Administrator\Interface\BlcExtractInterface;
use Blc\Component\Blc\Administrator\Model\LinksModel;
use Blc\Tests\UnitTestCase;
use Joomla\CMS\MVC\Model\ModelInterface;
use PHPUnit\Framework\Attributes;

/**
 * Test class for SiteStatus plugin
 *
 * @package     Joomla.UnitTest
 * @subpackage  SiteStatus

 *
 * @since       4.2.0
 */
#[Attributes\CoversClass(LinksModel::class)]
#[Attributes\TestDox('Test of the System - BLC Plugin')]
class LinksModelTest extends UnitTestCase
{
    private LinksModel $model;
    public function setUp(): void
    {
        parent::setUp();
        $this->model = $this->getModel();
    }

    /**
     * Boots the component with the given name.
     *
     * @param   string  $component  The component to boot.
     * @param   string  $model  The model to create.
     * @param   string  $client  The Joomla client site/administrator
     * @param   array $config;
     * @return  ModelInterface
     *
     * @since   4.0.0
     */

    public function getModel(string $component = 'com_blc', string $model = 'links', string $client = 'Administrator', array $config = ['ignore_request' => true]): ModelInterface
    {
        parent::getModel('com_content', 'article', $client, $config);
        return parent::getModel($component, $model, $client, $config);
    }

    #[Attributes\Group('BlcExtractInterface')]
    public function testLinksModel()
    {
        $mock = $this->getMockBuilder(BlcExtractInterface::class)->getMock();
        $mock->expects($this->once())->method('onBlcExtract')->willReturnCallback(
            function ($event) {
                $eventMax = $event->getMax();
                $this->assertEquals(99, $eventMax);
                return $eventMax;
            }
        );

        //just in case the blc plugin are imported.
        $listeners =  $this->getDispatcher()->getListeners('onBlcExtract');
        $this->getDispatcher()->clearListeners('onBlcExtract');

        $this->getDispatcher()->addListener('onBlcExtract', [$mock, 'onBlcExtract']);

        //this will dispatch the event
        $event = $this->model->runBlcExtract(99);
        $this->assertInstanceOf(BlcExtractEvent::class, $event);

        //restore listeners. priority is lost but order should be the same as before.
        foreach ($listeners as $listener) {
            $this->getDispatcher()->addListener('onBlcExtract', $listener);
        }

        $this->getDispatcher()->removeListener('onBlcExtract', [$mock, 'onBlcExtract']);
    }
    /**
     *
     * code execution test
     */
    public function testGetItems()
    {
        $model = $this->getModel();
        $items = $model->getItems();
        $this->assertIsArray($items, 'Items should be an array');
        $this->assertNotEmpty($items, 'Items should not be empty');
    }
}
