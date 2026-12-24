<?php

declare(strict_types=1);

/**
 * @version   24.44
 * @package    BLC Packge
 * @plugin     BLC - Weblinks
 * @author     Bram <bram@brokenlinkchecker.dev>
 * @copyright 2023 - 2024 Bram Brambring (https://brambring.nl)
 * @license   GNU General Public License version 3 or later;
 */


\defined('_JEXEC') or die;


use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;


return new class() implements
    ServiceProviderInterface {

    public function register(Container $container)
    {
        $container->set(
            InstallerScriptInterface::class,

            new class() implements
                InstallerScriptInterface {

                private readonly CMSApplicationInterface $app;
                private readonly DatabaseInterface $db;
                           /**
                 * Minimum  Joomla version to check
                 *
                 * @var    string
                 * @since  26.54.8799
                 */
                private string $minimumJoomlaVersion = '6.2';
                /**
                 * Minimum  PHP version to check
                 *
                 * @var    string
                 * @since  26.54.8799
                 */
                private $minimumPHPVersion = '8.4';

                /**
                 * Minimum BLC Version to check.
                 *
                 * @var    string
                 * @since  26.54.8799
                 */
                private $minimumBlcVersion = '26.62.8797';

                public function __construct()
                {
                    $this->app = Factory::getApplication();
                    $this->db  = Factory::getContainer()->get(DatabaseInterface::class);
                }

                public function install(InstallerAdapter $adapter): bool
                {
                    $query = $this->db->getquery(true);
                    $query->update($this->db->quoteName('#__extensions'))
                        ->set($this->db->quoteName('enabled') . ' = 1')
                        ->where($this->db->quoteName('type') . ' = ' . $this->db->quote('plugin'))
                        ->where($this->db->quoteName('folder') . ' = ' . $this->db->quote($adapter->group))
                        ->where($this->db->quoteName('element') . ' = ' . $this->db->quote($adapter->element));
                    $this->db->setQuery($query)->execute();
                    return true;
                }

                public function update(InstallerAdapter $adapter): bool
                {
                    return true;
                }

                public function uninstall(InstallerAdapter $adapter): bool
                {
                    try {
                        $mvcFactory = $this->app->bootComponent('com_blc')->getMVCFactory();
                        $model      = $mvcFactory->createModel('Link', 'Administrator');
                        $model->trashit('delete', 'synch', $adapter->element);
                    } catch (\Error) {
                    }
                    return true;
                }
                public function preflight(string $type, InstallerAdapter $adapter): bool
                {
                    if ($type == 'uninstall') {
                        return true;
                    }
                    $this->loadLanguage($adapter);
                    $driver = $this->db->getServerType();
                    if ($driver !== 'mysql') {
                        $this->app->enqueueMessage(
                            Text::sprintf('JLIB_HTML_ERROR_NOTSUPPORTED', 'Database', $driver),
                            'error'
                        );
                        return false;
                    }

                    $published = $this->checkBlc($adapter->name);
                    if (!$published) {
                        return false;
                    }

                    return true;
                }
                public function postflight(string $type, InstallerAdapter $adapter): bool
                {
                    return true;
                }

                /**
                 * return the version if the extension is installed , false otherwise
                 *
                 * @since  24.44.6701
                 */

                private function checkExtension(string $name): bool | string
                {
                    $query = $this->db->getQuery(true);
                    $query->select($this->db->quoteName('manifest_cache'))
                        ->where($this->db->quoteName('element') . ' = :name')
                        ->bind(':name', $name)
                        ->from($this->db->quoteName('#__extensions'));
                    $this->db->setQuery($query);
                    $item     = $this->db->loadResult();
                    $manifest = json_decode($item ?? '{}');
                    return  $manifest->version ?? false;
                }
                /**
                 * @param   string    $name  The (untranslated) name of the current extension
                 * check BLC is installed and the correct version
                 * @since   24.44.6625
                 * @return bool wether or not to install
                 */

                private function checkBlc(string $name): bool
                {

                    $version  = $this->checkExtension('pkg_weblinks');
                    if ($version === false) {
                        $this->app->enqueueMessage(
                            Text::_('PLG_BLC_PLUGIN_INSTALL_WEBLINKS_FIRST'),
                            'error'
                        );
                        return false;
                    }

                    $version  = $this->checkExtension('pkg_blc');
                    if ($version === false) {
                        $this->app->enqueueMessage(
                            Text::_('PLG_BLC_PLUGIN_INSTALL_FIRST'),
                            'error'
                        );
                        return false;
                    }
                    if (version_compare($version, $this->minimumBlcVersion, '<')) {
                        $this->app->enqueueMessage(
                            Text::sprintf('PLG_BLC_PLUGIN_INSTALL_NEWER', TEXT::_($name), $this->minimumBlcVersion),
                            'error'
                        );
                        return false;
                    }
                    return true;
                }

                /**
                 * Reloads the language from the installation package
                 *
                 * @since  24.44.6701
                 */
                private function loadLanguage(InstallerAdapter $adapter): void
                {

                    //There is a $adapter->loadLanguage();
                    //but why is that the sys file. That one is loaded always and everytime.

                    $folder    = $adapter->group;
                    $name      = $adapter->element;
                    $extension = strtolower('plg_' . $folder . '_' . $name);


                    $source    = $adapter->parent->getPath('source');
                    $lang      = $this->app->getLanguage();
                    $lang->load($extension, $source, reload: true) ||
                        $lang->load($extension, JPATH_ADMINISTRATOR, reload: true) ||
                        $lang->load($extension, JPATH_PLUGINS . '/' . $folder . '/' . $name, reload: true);
                }
            }
        );
    }
};
