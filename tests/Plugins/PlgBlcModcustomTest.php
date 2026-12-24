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

use Blc\Plugin\Blc\ModCustom\Extension\BlcPluginActor;
use Blc\Tests\UnitTestCase;
use Joomla\CMS\MVC\Model\ModelInterface;
use Joomla\CMS\Table\Module as BaseTable;
use Joomla\Database\DatabaseDriver;
use Joomla\Event\DispatcherInterface;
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

class PlgBlcModcustomTest extends UnitTestCase
{
    use \Blc\Tests\BlcExtractTraitTestsTrait;

    protected string $folder  = 'blc';
    protected string $element = 'modcustom';
    protected string $class   = BlcPluginActor::class;
    protected string $context = 'com_modules.module';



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

    public function getModel(string  $component, string $model, string  $client = 'Administrator', array $config = ['ignore_request' => true]): ModelInterface
    {
        return new class ($this->getDatabase(), $this->getDispatcher(), $this) extends BaseTable implements ModelInterface {
            public function getItem(mixed $pks)
            {

                $this->load($pks);
                return (object) get_object_vars($this);
            }

            public function getName()
            {

                return 'dummyModel';
            }


            public function getTable($type = 'Module', $prefix = '\\Joomla\\CMS\\Table\\')
            {
                $tableClass = $prefix  . ucfirst((string) $type);
                return new $tableClass($this->parent->getDatabase(), $this->parent->getDispatcher());
            }

            public function __construct(DatabaseDriver $db, ?DispatcherInterface $dispatcher = null, protected ?UnitTestCase $parent = null)
            {

                parent::__construct($db, $dispatcher);
            }

            public function save($src, $orderingFilter = '', $ignore = '')
            {
                $model = $this->parent->getModel('com_modules', 'Module');
                $res   = $model->save($src);
                if (!$res) {
                    throw new \Exception($model->getError());
                }

                return $res;
            }
        };
    }




    public static function fieldProvider()
    {
        return [

            ['content', 'href'],
            ['backgroundimage', 'links'],


        ];
    }
}
