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
use Blc\Component\Blc\Administrator\Helper\BlcHelper;
use Blc\Component\Blc\Administrator\Interface\BlcCheckerInterface as HTTPCODES; //using constants but not implementing
use Blc\Component\Blc\Administrator\Table\LinkTable;
use Composer\CaBundle\CaBundle;
use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Filter\OutputFilter;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\Language\Text;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;
use Joomla\Filesystem\Path;
use Joomla\Registry\Registry;

class BlcCheckerHttpBase extends BlcModule
{
    protected $userAgent              = "";
    protected $headers                = [];
    protected $cookies                = [];
    protected $timeOut                = 10;
    protected $referer                = '';
    protected $maxRedirs              = 5;
    protected $validSsl               = 2;
    protected $useRange               = true;
    protected $logResponse            = HTTPCODES::CHECKER_LOG_RESPONSE_AUTO;
    protected $useFollowRedirects     = true;
    protected $useHead                = true;
    protected bool $cookieJar         = false;
    protected $HSTSJar                = '';
    protected $cacheDir               = '';
    protected $acceptLanguage         = 'en-US,en;q=0.5';
    protected $hostChecked            = '{HOST}';
    /**
     * @var string|int
     */
    protected string|int $sslVersion             = 'CURL_SSLVERSION_DEFAULT';
    protected $token                             = '';
    protected $isCli                             = false;
    protected $caFile                            = false;
    protected $verboseLog                        = false;
    protected $dynamicSecFetch                   = true;
    protected $checkerName                       = 'Main Checker';

    /**
     * IP ranges a link check must never be allowed to reach.
     *
     *
     * @var string[]
     */
    const BLOCKED_IP_RANGES = array(
        // IPv4.
        '0.0.0.0/8',        // "This network".
        '10.0.0.0/8',       // Private.
        '100.64.0.0/10',    // Carrier-grade NAT.
        '127.0.0.0/8',      // Loopback.
        '169.254.0.0/16',   // Link-local, includes the cloud metadata endpoints.
        '172.16.0.0/12',    // Private.
        '192.0.0.0/24',     // IETF protocol assignments.
        '192.0.2.0/24',     // TEST-NET-1.
        '192.88.99.0/24',   // 6to4 relay anycast.
        '192.168.0.0/16',   // Private.
        '198.18.0.0/15',    // Benchmarking.
        '198.51.100.0/24',  // TEST-NET-2.
        '203.0.113.0/24',   // TEST-NET-3.
        '224.0.0.0/4',      // Multicast.
        '240.0.0.0/4',      // Reserved, includes the 255.255.255.255 broadcast address.

        // IPv6.
        '::/128',           // Unspecified.
        '::1/128',          // Loopback.
        '::ffff:0:0/96',    // IPv4-mapped.
        '64:ff9b::/96',     // IPv4/IPv6 translation.
        '100::/64',         // Discard-only.
        '2001:db8::/32',    // Documentation.
        'fc00::/7',         // Unique local.
        'fe80::/10',        // Link-local.
        'ff00::/8',         // Multicast.
    );



    protected function init(): void
    {
        parent::init();
        $app        = Factory::getApplication();
        $admin_info = ApplicationHelper::getClientInfo('administrator', true);
        //the cache dir might be cleaned too often
        $this->cacheDir =  Path::clean($admin_info->path)  . '/logs/com_blc';
        if (!is_dir($this->cacheDir)) {
            Folder::create($this->cacheDir);
        }
        $this->referer = BlcHelper::root(); #uri:root is buggy on CLI
        $this->__set('token', $this->referer);
        $this->isCli   = $app->isClient('cli');
        $this->HSTSJar = $this->cacheDir . '/' . $this->token . '.hsts';
    }

    public function setConfig(?Registry $config = null): static
    {

        parent::setConfig($config);

        $this->__set('cookies', $this->componentConfig->get('cookies', 1));

        $this->__set(
            'timeout',
            $this->componentConfig->get($this->isCli ? 'timeout_cli' : 'timeout_http', $this->timeOut)
        );


        $this->acceptLanguage = $this->componentConfig->get('accept-language', $this->acceptLanguage);


        $signature = $this->setSignature($this->componentConfig->get('signature', 'firefox'));
        if (!isset($signature['Accept-Language'])) {
            $this->setLanguage(
                $this->componentConfig->get('language', 0),
                $this->componentConfig->get('accept-language', $this->acceptLanguage)
            );
        }

        $this->__set('addheaders', $this->componentConfig->get('headers', []));

        $this->validSsl = $this->componentConfig->get('valid_ssl', $this->validSsl);


        $this->useFollowRedirects = (bool)$this->componentConfig->get('follow', $this->useFollowRedirects);
        $this->maxRedirs          = (int)$this->componentConfig->get('maxredirs', $this->maxRedirs);


        $this->dynamicSecFetch = (bool)$this->componentConfig->get('dynamicSecFetch', $this->dynamicSecFetch);

        $this->__set('sslversion', $this->componentConfig->get('sslversion', $this->sslVersion));

        $this->__set('name', $this->componentConfig->get('name', $this->checkerName));
        $this->__set('verboseLog', $this->componentConfig->get('verbose', $this->verboseLog));
        $this->__set('head', $this->componentConfig->get('head', $this->useHead));
        $this->__set('range', $this->componentConfig->get('range', $this->useRange));
        //log_repsonse sets head and range so after those
        $this->__set('log_response', $this->componentConfig->get('log_response', $this->logResponse));

        $this->setcaFile(
            $this->componentConfig->get('cafilesource', ''),
            $this->componentConfig->get('cafile', '')
        );

        return $this;
    }

    protected function setcaFile($ca, $caFile)
    {
        $this->caFile = false;
        if ($ca === '') {
            return;
        }

        switch ($ca) {
            case 'Bundled':
                $this->caFile = CaBundle::getBundledCaBundlePath(); //trusted
                break;
            case 'System':
                $this->caFile = CaBundle::getSystemCaRootBundlePath(); //trusted
                break;
            case 'Custom':
                $this->__set('cafile', $caFile); // not trusted
                break;
        }
    }

    private static function validateCaFile($certFile)
    {

        if (!$certFile) {
            return false;
        }
        $certFile = Path::clean($certFile);

        if (!is_file($certFile)) {
            $certFile = Path::clean(JPATH_ROOT . '/' . $certFile);

            if (!is_file($certFile)) {
                return false;
            }
        }
        if (
            is_readable($certFile)
            && CaBundle::validateCaFile($certFile)
        ) {
            return $certFile;
        }
        return false;
    }

    protected function setLanguage($language, $languageString)
    {


        if ($language == 0) {
            $languages      = LanguageHelper::getLanguages();
            $languageAccept = [];
            foreach ($languages as $lang) {
                $langCode                  = $lang->lang_code;
                $short                     = explode('-', (string) $langCode);
                $languageAccept[$short[0]] = $short[0];
                $languageAccept[$langCode] = $langCode;
            }

            $q = 1.0;
            array_walk(
                $languageAccept,
                function (&$item) use (&$q): void {
                    if ($q < 1) {
                        $item .= ";q=$q";
                    }

                    $q = max(0.3, $q - 0.1);
                }
            );
            $languageAccept['en-US'] ??= "en-US;q=0.2";
            $languageAccept['en']    ??= "en;q=0.1";
            $languageAcceptString = implode(',', $languageAccept);
        } else {
            $languageAcceptString = $languageString;
        }
        $this->acceptLanguage = trim((string) $languageAcceptString, ' -');;
    }

    protected function getSignature(): array
    {
        return
            [

                "userAgent"       => $this->userAgent,
                "Accept-Language" => $this->acceptLanguage,
                "headers"         => $this->__get('headers'),
            ];
    }

    protected function setSignature(array|object|string $signature): array
    {

        if (\is_string($signature)) {
            $signature = $this->loadSignature($signature);
        } elseif (\is_object($signature)) {
            $signature = (array) $signature;
        }
        if (isset($signature['Accept-Language'])) {
            $this->acceptLanguage = $signature['Accept-Language'];
        }
        $this->userAgent = $signature['userAgent'] ?? 'Joomla fetcher';

        $this->__set('headers', $signature['headers'] ?? []); //takes care of spliting
        return $signature;
    }

    public function loadSignature($browser): array
    {
        $admin_info = ApplicationHelper::getClientInfo('administrator', true);
        $file       = Path::clean($admin_info->path  . "/components/com_blc/forms/signatures/{$browser}.json");
        $signature  = [];
        if (is_file($file)) {
            $signature = json_decode(file_get_contents($file), true);
        }
        if (!$signature) {
            $signature = $this->loadSignature('firefox');
        }

        return $signature;
    }


    protected function dynamicSecFetch(LinkTable &$linkItem)
    {
        if (!$this->dynamicSecFetch) {
            return;
        }
        $isInteral    = $linkItem->isInternal();
        $secFetchSite = $isInteral ? 'same-site' : 'cross-site';
        $this->replaceHeader("Sec-Fetch-Site", $secFetchSite);
    }

    /**
     * add and remove header to send with the http request.
     * headers might have the save 'key' multiple times.
     * However that is not the case in this application
     *
     */
    protected function removeHeader(string $header)
    {
        // works for both 'key: value' as naked 'key'
        $key           = strtolower(strtok($header, ':'));
        unset($this->headers[$key]);
    }

    protected function replaceHeader(string $header, ?string $value = null)
    {
        $this->removeHeader($header);
        $this->addHeader($header, $value);
    }

    protected function addHeaders(string|object|array $headers, $replace = true)
    {

        switch (true) {
            case \is_array($headers):
                break;
            case \is_object($headers):
                $headers = (array)$headers;
                break;
            case \is_string($headers):
                $headers = explode("\n", $headers); //can't use splitoption trait as header might contain some of the characters.
                break;
        }

        if ($headers) {
            if ($replace) {
                $this->headers = [];
            }

            foreach ($headers as $header) {
                $this->addHeader($header);
            }
        }
    }

    protected function addHeader(string $header, ?string $value = null)
    {
        // works for both 'key: value' as naked 'key'
        $key           = strtolower(strtok($header, ':'));
        if ($value) {
            //create the header if a value is given
            $header = "$key: $value";
        }

        $this->headers[$key] = $header;
    }

    public function clearHeaders()
    {

        $this->headers = [];
    }
    public function getHeaders()
    {
        return array_filter(array_values($this->headers));
    }

    public function addCookie(array|object|string $cookie)
    {
        $newCookies = [];
        switch (true) {
            case \is_array($cookie):
                $newCookies = $cookie;
                break;
            case \is_object($cookie):
                $newCookies = (array)$cookie;
                break;
            case \is_string($cookie):
                $newCookies = explode("\n", $cookie); // can't use the splitOption trait as cookies might contain ;
                break;
            case (bool)$cookie:  //value is an integer from the configuration
                $this->cookieJar = true;
                $this->clearCookies();
                break;
        }
        $newCookies    = array_map($this->buildCookie(...), $newCookies);
        $this->cookies = array_filter(array_unique(array_merge($this->cookies, $newCookies)));
        if (!empty($this->cookies)) {
            $this->cookieJar = true;
        }
    }
    public function clearCookies()
    {
        $this->cookies = [];
    }
    /**
     * delete the cookiejar for the given url/host
     * mostly for testing
     * @since 25.44.8021
     */

    public function clearCookieJar(): void
    {
        $this->clearCookies();
        $path  = $this->getCookieJarPath();

        if ($path == false) {
            return;
        }

        if (file_exists($path)) {
            File::delete($path);
        }
    }

    protected function getCookieJarPath(): string|bool
    {

        if ($this->cookieJar) {
            return $this->cacheDir . '/' . $this->token . '.cookies';
        }
        return false;
    }

    public function __get($name)
    {

        $name = match (strtolower((string) $name)) {
            'language'     => 'acceptLanguage',
            'range'        => 'useRange',
            'follow'       => 'useFollowRedirects',
            'head'         => 'useHead',
            'verboselog'   => 'verboseLog',
            'cafile'       => 'caFile',
            'sslversion'   => 'sslVersion',
            'timeout'      => 'timeOut',
            'validssl'     => 'validSsl',
            'maxredirs'    => 'maxRedirs',
            'useragent'    => 'userAgent',
            'name'         => 'checkerName',
            'log_response' => 'logResponse',
            'cookies'      => 'cookies',
            default        => $name
        };
        if ($name == 'cookieJar') {

            @trigger_error(
                "Using 'cookieJarPath' is deprecated since BLC __DELOY_VERSION__ and will be removed. Use 'cookieJarPath' instead.",
                E_USER_DEPRECATED
            );
            return $this->getCookieJarPath();
        }
        if ($name == 'cookieJarPath') {
            return $this->getCookieJarPath();
        }

        if ($name == 'signature') {
            return $this->getSignature();
        }


        if (property_exists($this, $name)) {
            return $this->$name;
        }
        return null;
    }
    /**
     *
     * @since 25.44.8021
     *
     *
     */

    protected function setSSLVersion(int|string $value): void
    {

        $this->sslVersion = $value;
    }

    public function __set($name, $value)
    {
        $name = strtolower((string) $name);

        switch ($name) {
            case 'token':
                $this->token   = md5(Factory::getApplication()->get('secret') . $value) . '-' . OutputFilter::stringURLSafe($value ?? '');
                break;
            case 'acceptlanguage':
            case 'language':
                if (\is_string($value)) {
                    $this->acceptLanguage = $value;
                }

                break;
            case 'referer':
                if (\is_string($value)) {
                    $this->referer = $value;
                }
                break;
            case 'cookies':
                if (\is_int($value) || $value === '1' || $value === '0' || \is_bool($value)) {
                    $this->cookieJar = (bool)$value;
                    $this->clearCookies();
                    break;
                }

                $this->addCookie($value);

                break;
            /**
             * this is a bit of a legacy mess
             * headers is used to replace all headers
             * addheaders is used to add one or more headers
             */
            case 'headers':
                $this->addHeaders($value, true);
                break;

            case 'addheaders':
                $this->addHeaders($value, false);

                break;
            case 'userange':
            case 'range':
                $this->useRange = (bool)$value;
                break;
            case 'usefollowredirects':
            case 'follow':
                $this->useFollowRedirects = (bool)$value;
                break;
            case 'usehead':
            case 'head':
                $this->useHead = (bool)$value;
                break;
            case 'verboselog':
                $this->verboseLog = (bool)$value;
                break;
            case 'cafile':
                $this->caFile = false;

                if ($value = $this->validateCaFile($value)) {
                    $this->caFile = $value;
                }
                break;

            case 'sslversion':
                $this->setSSLVersion($value);
                //these constants should be defined in supported php and curl
                break;

            case 'timeout':
                //restrict to acceptable range

                $this->timeOut = max(1, min(60, $value));
                break;

            case 'validssl':
                $this->validSsl = (int)$value;
                break;

            case 'maxredirs':
                $this->maxRedirs = (int)$value;
                break;
            case 'signature':
                if (\is_string($value)) {
                    $this->setSignature($value);
                }
                if (\is_array($value)) {
                    $this->setSignature($value);
                }
                break;

            case 'useragent':
                if (\is_string($value)) {
                    $this->userAgent = $value;
                }
                break;
            case 'checkername':
            case 'name':
                if (\is_string($value)) {
                    $this->checkerName = $value;
                }
                break;


            case 'response': //depricated
            case 'log_response':
                if (
                    \in_array($value, [
                        HTTPCODES::CHECKER_LOG_RESPONSE_ALWAYS,
                        HTTPCODES::CHECKER_LOG_RESPONSE_AUTO,
                        HTTPCODES::CHECKER_LOG_RESPONSE_NEVER,
                        HTTPCODES::CHECKER_LOG_RESPONSE_TEXT,
                    ])
                ) {
                    $this->logResponse = $value;
                }


                if (
                    $this->logResponse === HTTPCODES::CHECKER_LOG_RESPONSE_ALWAYS
                    || $this->logResponse === HTTPCODES::CHECKER_LOG_RESPONSE_TEXT
                ) {
                    $this->__set('range', false);
                    $this->__set('head', false);
                }

                break;
            default:
        }
    }

    /**
     * @param int $http_code
     */

    //used elswhere todo make static
    public function isErrorCode(int $http_code)
    {
        if ($http_code == HTTPCODES::BLC_TIMEOUT_HTTP_CODE) {
            return HTTPCODES::BLC_BROKEN_TIMEOUT;
        }
        /*"Good" response codes are anything in the 2XX range (e.g "200 OK") and redirects  - the 3XX range.
        and some custom codes         */
        $good_code = (($http_code >= 200) && ($http_code < 400)) || \in_array($http_code, HTTPCODES::GOODHTTPCODES);
        return $good_code ? HTTPCODES::BLC_BROKEN_FALSE : HTTPCODES::BLC_BROKEN_TRUE;
    }

    /**
     * @since 26.54.8538
     * Determine whether an IP address falls inside a CIDR range.
     *
     * Compares the packed representations so that both address families are
     * handled without the caller having to know which one it is looking at.
     *
     * @param string $ip   IP address in presentation format.
     * @param string $cidr Range in CIDR notation.
     * @return bool
     */
    protected function ip_in_cidr($ip, $cidr)
    {
        if (false === strpos($cidr, '/')) {
            return false;
        }

        list($subnet, $prefix) = explode('/', $cidr, 2);

        $packed_ip     = @inet_pton($ip);
        $packed_subnet = @inet_pton($subnet);

        // Differing lengths mean the two belong to different address families.
        if (false === $packed_ip || false === $packed_subnet || strlen($packed_ip) !== strlen($packed_subnet)) {
            return false;
        }

        $prefix = (int) $prefix;
        if ($prefix < 0 || $prefix > strlen($packed_ip) * 8) {
            return false;
        }

        $whole_bytes    = intdiv($prefix, 8);
        $remaining_bits = $prefix % 8;

        if ($whole_bytes > 0 && 0 !== strncmp($packed_ip, $packed_subnet, $whole_bytes)) {
            return false;
        }

        if (0 === $remaining_bits) {
            return true;
        }

        $mask = chr((0xFF << (8 - $remaining_bits)) & 0xFF);

        return ($packed_ip[$whole_bytes] & $mask) === ($packed_subnet[$whole_bytes] & $mask);
    }

    /**
     * @since 26.54.8538
     * Determine whether an IP address is one the plugin must not connect to.
     *
     * @param string $ip IP address in presentation format.
     * @return bool
     */
    protected function is_blocked_ip($ip)
    {
        // Anything that will not parse as an address is not something we can vouch for.
        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            return true;
        }

        foreach (self::BLOCKED_IP_RANGES as $range) {
            if ($this->ip_in_cidr($ip, $range)) {
                return true;
            }
        }

        return false;
    }

    /**
     *
     * @since 24.44.6964
     *
     * @param LinkTable $linkItem if something odd is detected the http_code is set accordingly
     *
     * @return bool whether or not it is a valid http(s) link and continue checking
     */
    protected function validateUrl(LinkTable &$linkItem): bool
    {
        $url = $linkItem->toCheck;

        $scheme = parse_url((string) $linkItem->toCheck, PHP_URL_SCHEME);
        //for internal URL the scheme might be empty (for example when called from BlcParseController)
        //same for the host. Can't check here.

        if (!\in_array($scheme, ['http', 'https'])) {
            return false; // let other checkers take care
        }


        if ($scheme == '') {
            return true;
        }

        //parse_url does not throw exceptions
        $host              = parse_url((string) $url, PHP_URL_HOST);

        //this should never happen. Better save then sorry
        if (! $host) {
            if ($host === false) {
                //invalid url/host.
                $linkItem->http_code = HTTPCODES::BLC_INVALID_URL_HTTP_CODE;
                $linkItem->broken    = HTTPCODES::BLC_BROKEN_TRUE;
                $linkItem->log[]     = Text::sprintf('COM_BLC_MESSAGE_LINK_STATUS_BLC_DNS_HTTP_CODE', $host);
            }

            return false;
        }

        $this->hostChecked = $host;
        $this->__set('token', $host);
        /* if the host is a ip number we don't need to check the dns. The http request will fail if the ip is not reachable. */
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return true;
        }

        $ipRecords = $this->resolveHost($host);
        if ($ipRecords && \count($ipRecords)) {
            if ($linkItem->isInternal()) {
                return true;
            }

            foreach ($ipRecords as $ip) {
                if ($this->is_blocked_ip($ip)) {
                    $linkItem->http_code = HTTPCODES::BLC_BLOCKED_IP_CODE;
                    $linkItem->broken    = HTTPCODES::BLC_BROKEN_TRUE;
                    $linkItem->log[]     = Text::sprintf('COM_BLC_MESSAGE_LINK_STATUS_BLC_BLOCKED_IP_CODE', $host);
                    return false;
                }
            }

            return true;
        }


        $linkItem->http_code = HTTPCODES::BLC_DNS_HTTP_CODE;
        $linkItem->broken    = HTTPCODES::BLC_BROKEN_TRUE;
        $linkItem->log[]     = Text::sprintf('COM_BLC_MESSAGE_LINK_STATUS_BLC_DNS_HTTP_CODE', $host);
        return false;
    }

    /**
     * Resolve a host name to every address it currently answers with.
     *
     * Both address families are looked up. wp_http_validate_url() consults only
     * gethostbyname(), which is IPv4-only, so a host answering with an innocuous
     * A record and a loopback AAAA record would otherwise pass validation and
     * then be reached over IPv6.
     *
     * @param string $host Host name, or an IP address literal.
     * @return string[] Addresses in presentation format, empty when the host does not resolve.
     */
    protected function resolveHost($host)
    {

        //php dns_get_record will resolve a non-existing host as a subdomain of the servers domainname
        //with an ip pointing to the localhost
        //therefor the .
        $host .= '.';
        $addresses = array();

        $records = dns_get_record($host, DNS_A | DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                if (! empty($record['ip'])) {
                    $addresses[] = $record['ip'];
                } elseif (! empty($record['ipv6'])) {
                    $addresses[] = $record['ipv6'];
                }
            }
        }

        // dns_get_record() is neither available nor useful on every host, so fall
        // back to the same lookup core performs.
        if (empty($addresses)) {
            $resolved = gethostbyname($host);
            if (! empty($resolved) && $resolved !== $host) {
                $addresses[] = $resolved;
            }
        }

        return $addresses;
    }


    public function canCheckLink(LinkTable $linkItem): int
    {
        //do not check checked links
        if ($linkItem->http_code !== HTTPCODES::BLC_CHECK_UNSET) {
            return  HTTPCODES::BLC_CHECK_FALSE;
        }

        $scheme = parse_url((string) $linkItem->toCheck, PHP_URL_SCHEME);
        //for internal URL the scheme might be empty (for example when called from BlcParseController)
        //same for the host. Can't check here.
        return \in_array($scheme, ['', 'http', 'https']) ? HTTPCODES::BLC_CHECK_TRUE : HTTPCODES::BLC_CHECK_FALSE;
    }
    /**
     * @param LinkTable $linkItem
     * @since 24.44.6964
     *
     * basicly a dummy, usefull for testing
     */
    public function checkLink(LinkTable &$linkItem): void
    {
    
        $linkItem->http_code = HTTPCODES::BLC_WRONG_CLASS_HTTP_CODE;
        $linkItem->broken    = HTTPCODES::BLC_BROKEN_FALSE;
        $linkItem->log[]     = Text::sprintf('COM_BLC_MESSAGE_LINK_STATUS_BLC_WRONG_CLASS_HTTP_CODE');
    }
    /**
     * @param string $url
     * @return bool
     */
    protected function isSSL($url)
    {
        return 'https' === strtolower(parse_url((string) $url, PHP_URL_SCHEME) ?? '');
    }


    /**
     *
     * Slit header of the type 'key: value' into an array.
     * Ignoring  duplicats
     * currenlty used to get the 'server' header to find cloudflare servers.
     *
     * @param array<string> $respHeaders
     * @return array<string>
     *
     * @since 24.44.6717
     *
     */

    protected function splitHeaders(array $respHeaders): array
    {
        $headers = [];
        foreach ($respHeaders as $header) {
            $s = explode(':', $header, 2);
            //the http_code has no ':' seperator
            //skip it here. we log it later.
            if (\count($s) == 2) {
                $headers[strtolower(trim($s[0]))] = trim($s[1]);
            } else {
                $headers[] = trim($s[0]);
            }
        }
        return $headers;
    }

    /**
     * this prepares the cookies in the correct format for CURLOPT_COOKIELIST
     * @since 25.44.8021
     *
     */

    protected function buildCookie($cookie_line): string
    {

        if (str_contains((string) $cookie_line, "\t")) {   //tabs already in netsape cookie format
            return trim((string) $cookie_line);
        }
        if (str_starts_with((string) $cookie_line, "Set-Cookie")) {   //already in cookie format
            return trim((string) $cookie_line);
        }
        $parts = explode('=', (string) $cookie_line);

        switch (\count($parts)) {
            case 1:
                $name  = $parts[0];
                $value = uniqid();
                break;
            case 2:
                [$name, $value] = $parts;
                break;
            default:
                return trim((string) $cookie_line);
        }
        /**
         * if executed via checklink the host is set.
         */
        $cookie = [
            'domain'     => $this->hostChecked, //here the hostChecked might be unset this allows to change the cookie per link
            'flag'       => 'FALSE', ///F value indicating if all machines within a given domain can access the variable. This value is set automatically by the browser, depending on the value you set for domain.
            'path'       => '/', // The path within the domain that the variable is valid for.
            'secure'     => 'FALSE', //- A TRUE/FALSE value indicating if a secure connection with the domain is needed to access the variable.
            'expiration' => time() + 3600, // The UNIX time that the variable will expire on.
            'name'       => trim($name), //- The name of the variable.
            'value'      => trim($value), // - The value of the variable.
        ];
        return join("\t", array_values($cookie));
    }
}
