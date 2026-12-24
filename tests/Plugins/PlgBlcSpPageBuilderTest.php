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

use Blc\Plugin\Blc\SpPageBuilder\Extension\BlcPluginActor;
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

#[Attributes\CoversClass(BlcPluginActor::class)]
class PlgBlcSpPageBuilderTest extends UnitTestCase
{
    use \Blc\Tests\BlcExtractTraitTestsTrait;

    protected string $folder  = 'blc';
    protected string $element = 'sppagebuilder';
    protected string $class   = BlcPluginActor::class;


    protected string $context = 'com_sppagebuilder.editor';

    public function setUp(): void
    {
        parent::setUp();
        $this->checkPluginEnabled();
    }

    protected function assertContentEvents($model = null)
    {
        if (! $model) {
            [$option, $part] = explode('.', (string) $this->context);
            $model           = $this->getModel($option, $part);
        }
        $this->assertOnContentAfterSave($model);
        $this->assertOnContentAfterDelete($model);
        //    $this->assertOnContentChangeState($model); -- not triggered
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

    public function getModel(string $component, string $model, string $client = 'Administrator', array $config = ['ignore_request' => true]): ModelInterface
    {
        if ($component == 'com_sppagebuilder') {
            $client     = 'SppagebuilderModel';
            $model      = 'page';
            $modelFile  = JPATH_ADMINISTRATOR . '/components/com_sppagebuilder/models/page.php';
            $tableFile  = JPATH_ADMINISTRATOR . '/components/com_sppagebuilder/tables/page.php';
            if (!class_exists('SppagebuilderTablePage') && file_exists($tableFile)) {
                require_once  $tableFile;
            }
            if (!class_exists('SppagebuilderModelPage') && file_exists($modelFile)) {
                require_once  $modelFile;
            }
        }
        return parent::getModel($component, $model, $client, $config);
    }
    public static function fieldProvider()
    {
        return [
            ['content', 'href'],
            ['content', 'links'],
            ['content', 'img'],




        ];
    }
}
