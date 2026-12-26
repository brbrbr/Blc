<?php

declare(strict_types=1);

/**
 * @package     BLC
 * @subpackage  blc.checker
 * @version 26.54.8781
 * @copyright 2026 - 2026 Bram Brambring (https://brambring.nl)
 * @license   GNU General Public License version 3 or later;
 */

namespace Blc\Plugin\Blc\Safe\Extension;

use Blc\Component\Blc\Administrator\Interface\BlcCheckerInterface;
use Blc\Component\Blc\Administrator\Table\LinkTable;
use Blc\Component\Blc\Administrator\Traits\BlcExtractTrait;
use Blc\Component\Blc\Administrator\Traits\BlcHelpTrait;
use Blc\Component\Blc\Administrator\Traits\BlcSplitOptionTrait;
use Blc\Component\Blc\Administrator\Traits\GetCheckerTrait;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;


final class BlcPluginActor extends CMSPlugin implements SubscriberInterface, DatabaseAwareInterface, BlcCheckerInterface
{
    use BlcHelpTrait;

    use GetCheckerTrait;
    use DatabaseAwareTrait;
    use BlcExtractTrait;
    use BlcSplitOptionTrait;

    protected $autoloadLanguage = true;


    private const string HELPLINK          = 'https://brokenlinkchecker.dev/extensions/plg-blc-checker';
    protected $allowLegacyListeners        = false;


    /**
     *  @since 26.54.8781
     */
    public function __construct(array $config = [])
    {

        parent::__construct($config);
    }
    /**
     *  @since 26.54.8781
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onBlcCheckerRequest' => 'onBlcCheckerRequest',
        ];
    }
    /**
     * @param \Blc\Component\Blc\Administrator\Event\BlcCheckerRequestEvent $event
     */
    public function onBlcCheckerRequest($event): void
    {
        $lang = Factory::getApplication()->getLanguage();

        $extension = 'com_blc';
        $lang->load($extension, 'Administrator');

        $checker       = $event->getItem();
        //run after the url checker
        $checker->registerChecker($this, 55, true);
    }
    /**
     *  @since 26.54.8781
     */
    public function canCheckLink(LinkTable $linkItem): int
    {
        if ($linkItem->isInternal()) {
            return self::BLC_CHECK_FALSE;
        };

        //do not check broken links
        if ($linkItem->broken !== self::BLC_BROKEN_FALSE) {
            return self::BLC_CHECK_FALSE;
        }
        $scheme = parse_url((string) $linkItem->toCheck, PHP_URL_SCHEME);
        //for internal URL the scheme might be empty (for example when called from BlcParseController)
        //same for the host. Can't check here.
        return \in_array($scheme, ['', 'http', 'https']) ? self::BLC_CHECK_TRUE : self::BLC_CHECK_FALSE;
    }
    /**
     *  @since 26.54.8781
     */
    public function checkLink(LinkTable &$linkItem, ?Registry $config = null): void
    {

        $body = $this->checkSafeBrowsing($linkItem->toCheck);

        $linkItem->log[self::class] = $body;

        if ($body['safe'] === false) {
            $linkItem->http_code = self::BLC_SAFE_BROWSE_THREAT_CODE;
            $linkItem->broken    =  self::BLC_BROKEN_TRUE;
        }
    }




    /**
     * Get or create link table entry
     */
    private function getLink(string $url): LinkTable
    {
        $pk       = ['url' => $url];
        $linkItem = new LinkTable($this->getDatabase());
        $linkItem->load($pk);
        $linkItem->bind($pk);
        $linkItem->loadStorage();
        return $linkItem;
    }

    /**
     *  @since 26.54.8781
     */
    private function checkSafeBrowsing(string $url): array
    {
        $apiKey = $this->params->get('google_api_key', '');
        if ($apiKey === '') {
            return ['safe' => null, 'error' => 'Set GOOGLE_SAFE_BROWSING_API_KEY.'];
        }
        if (!filter_var($url, FILTER_VALIDATE_URL) || !\in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)) {
            return ['safe' => null, 'error' => 'Provide a valid HTTP or HTTPS URL.'];
        }



        $payload = [
            'client'     => ['clientId' => 'Broken Link Checker', 'clientVersion' => '26.54.8781'],
            'threatInfo' => [
                'threatTypes'      => ['MALWARE', 'SOCIAL_ENGINEERING', 'UNWANTED_SOFTWARE', 'POTENTIALLY_HARMFUL_APPLICATION'],
                'platformTypes'    => ['ANY_PLATFORM'],
                'threatEntryTypes' => ['URL'],
                'threatEntries'    => [['url' => $url]],
            ],
        ];
        $body = json_encode($payload);
        if ($body === false) {
            return ['safe' => null, 'error' => 'Could not encode the request.'];
        }
        $endPoint = 'https://safebrowsing.googleapis.com/v4/threatMatches:find?key=' . urlencode($apiKey);

        $dummyLink = $endPoint . '&url=' . urlencode($url);
        //dit is een dummy linkitem voor het api verzoek
        $linkItem      = $this->getLink($dummyLink);

        $lastCheck                  = strtotime((string) $linkItem->last_check);
        $now                        = strtotime(Factory::getDate("now")->toSql());
        $linkItem->log[self::class] = $body;
        if ($lastCheck !== false && $lastCheck > $now) {
            $linkItem->loadStorage();
            if (!empty($linkItem->log['Response'])) {
                $response          = $linkItem->log['Response'];
                $response['cache'] = 1;
                return $response;
            };
        }

        $curl = curl_init($endPoint);
        if ($curl === false) {
            return ['safe' => null, 'error' => 'Could not initialize cURL.'];
        }
        curl_setopt_array($curl, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 10,
        ]);
        $response = curl_exec($curl);
        $status   = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error    = curl_error($curl);


        if ($response === false) {
            return ['safe' => null, 'error' => 'Request failed: ' . $error];
        }
        $result = json_decode($response, true);
        if ($status !== 200 || !\is_array($result)) {
            return ['safe' => null, 'error' => 'Safe Browsing returned HTTP ' . $status . '.'];
        }

        $matches = $result['matches'] ?? [];

        $match = $matches[0] ?? [];

        if (!empty($match['cacheDuration'])) {
            if (str_ends_with($match['cacheDuration'], 's')) {
                $seconds = \intval($match['cacheDuration']);
            } else {
                $seconds = 999;
            }
            $linkItem->last_check =  Factory::getDate("now +$seconds SECONDS ")->toSql();
        }
        $response                  = ['safe' => \count($matches) === 0, 'matches' => $matches];
        $linkItem->log['Response'] = $response;
        $linkItem->save();
        $linkItem->saveStorage();
        return $response;
    }
}
