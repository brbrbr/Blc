<?php

declare(strict_types=1);

/**
 * @package     Blc.Plugin
 * @version 26.54.8781
 * @copyright 2026 - 2026 Bram Brambring (https://brambring.nl)
 * @copyright 2023 - 2024 Bram Brambring (https://brambring.nl)
 * @license   GNU General Public License version 3 or later;
 */


\defined('_JEXEC') or die;


use Blc\Plugin\Blc\Safe\Extension\BlcPluginActor;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    /**
     * Registers the service provider with a DI container.
     *
     * @param   Container  $container  The DI container.
     *
     * @return  void
     *
     *  @since 26.54.8781
     */
    public function register(Container $container): void
    {

        $container->set(
            PluginInterface::class,
            function (Container $container) {

                $plugin     = new BlcPluginActor(
                    (array) PluginHelper::getPlugin('blc', 'safe')
                );
                $plugin->setApplication(Factory::getApplication());
                $plugin->setDatabase($container->get(DatabaseInterface::class));
                return $plugin;
            }
        );
    }
};
