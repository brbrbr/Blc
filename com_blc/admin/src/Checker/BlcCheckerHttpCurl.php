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
use Blc\Component\Blc\Administrator\Interface\BlcCheckerInterface;
use Blc\Component\Blc\Administrator\Table\LinkTable;
use Joomla\Filesystem\Path;
use Joomla\Registry\Registry;

//final for now, consider the private variables when extening
final class BlcCheckerHttpCurl extends BlcCheckerHttpBase implements BlcCheckerInterface
{
    /**
     * Property instance.
     *
     * @var   ?\Blc\Component\Blc\Administrator\Blc\BlcModule;
     *
     */
    protected static ?\Blc\Component\Blc\Administrator\Blc\BlcModule $instance = null;

    private ?\CurlHandle  $ch;
    private int $redirectCount;
    private $requestLog        = [];

    private $responseHeaders       = [];

    private $verboseWrapper;

    private $verboseOptions = [];

    private function curl_setopt(int $option, mixed $value): bool
    {

        $this->verboseOptions[$option] = $value;
        return \curl_setopt($this->ch, $option, $value);
    }
    public function getCurlOpts($raw = false): array
    {
        if ($raw) {
            return $this->verboseOptions;
        }
        $constants = get_defined_constants(true);

        $curlOpts = $constants['curl'] ?? [];


        $curlOpts = array_filter($curlOpts, fn($x) => str_starts_with($x, 'CURLINFO_') || str_starts_with($x, 'CURLOPT_'), ARRAY_FILTER_USE_KEY);


        //this might lose some string, those are aliases
        $curlOpts = array_flip($curlOpts);
        $ret = [];
        foreach ($this->verboseOptions as $option => $value) {
            $ret[$curlOpts[$option] ?? $option] = $value;
        }
        return $ret;
    }



    private function initCurl(LinkTable &$linkItem)
    {
        $this->responseHeaders = [];
        $this->requestLog      = [];
        $this->verboseOptions = [];
        $this->ch              = curl_init();

        // reset these values as they are per request.
        $this->redirectCount = 0;

        $this->curl_setopt(CURLOPT_USERAGENT, $this->userAgent);
        $this->curl_setopt(CURLOPT_RETURNTRANSFER, true); //always otherwise curl prints the results

        //Close the connection after the request (disables keep-alive). The plugin rate-limits requests,
        //so it's likely we'd overrun the keep-alive timeout anyway.
        $this->curl_setopt(CURLOPT_FORBID_REUSE, false);

        $this->curl_setopt(CURLOPT_REFERER, $this->referer);


        if ($this->verboseLog) {
            //this limit for in-memory for //temp is 2MB, that will hardly be reached.
            //thus no need to do a lot of checks. If the fopen fails it fails
            $this->verboseWrapper = fopen('php://temp', 'r+');
            if ($this->verboseWrapper) {
                $this->curl_setopt(CURLOPT_VERBOSE, true);
                $this->curl_setopt(CURLOPT_STDERR, $this->verboseWrapper);
            } else {
                $this->verboseLog = false; //this disabled the wrap up in checkLink
            }
        }

        if ($this->verboseLog == false) {
            //CURLINFO_HEADER_OUT conflicts with VERBOSE
            $this->curl_setopt(CURLINFO_HEADER_OUT, true);
        }


        //we handle redirects manually, so we have more control and this is needed for open_basedir and safe_mode
        $this->curl_setopt(CURLOPT_FOLLOWLOCATION, false);


        $this->curl_setopt(CURLOPT_TIMEOUT, $this->timeOut);
        $this->curl_setopt(CURLOPT_CONNECTTIMEOUT, $this->timeOut);

        if ($this->HSTSJar && \defined('CURLOPT_HSTS')) {
            $this->curl_setopt(CURLOPT_HSTS, $this->HSTSJar);
            $this->curl_setopt(CURLOPT_HSTS_CTRL, CURLHSTS_ENABLE);
        }
        $cookieJarPath = $this->getCookieJarPath();
        if ($cookieJarPath) {
            //does skip cookies added with CURLOPT_COOKIELIST
            $this->curl_setopt(CURLOPT_COOKIEFILE, $cookieJarPath);

            //save automatically
            $this->curl_setopt(CURLOPT_COOKIEJAR, $cookieJarPath);
            $this->requestLog[] = ">Using cookie jar: " . Path::removeRoot($cookieJarPath);
        }

        if ($this->cookies) {
            foreach ($this->cookies as $cookie_line) {
                //  $cookie_line = str_replace('{HOST}', $this->hostChecked, $cookie_line);
                $this->curl_setopt(CURLOPT_COOKIELIST, $cookie_line);
            }

            $this->curl_setopt(CURLOPT_COOKIELIST, 'FLUSH');
        }
        // $this->curl_setopt( CURLOPT_VERBOSE, true);
        // $streamVerboseHandle = fopen('/tmp/curl.log', 'w+');
        // $this->curl_setopt( CURLOPT_STDERR, $streamVerboseHandle);

        //Make CURL return a valid result even if it gets a 404 or other error.
        $this->curl_setopt(CURLOPT_FAILONERROR, false);

        //add the header to the response.
        //so we can use CURLOPT_VERBOSE ( can't use VERBOSE with HEADERFUNCTION)
        $this->curl_setopt(CURLOPT_HEADER, true);
        //signatures should contain Accept-encoding
        $this->curl_setopt(CURLOPT_ENCODING, "");
        if ($this->caFile !== false) {
            $this->curl_setopt(CURLOPT_CAINFO, $this->caFile);
            //if you use  a system file outside of Joomla it's not me to blame
            $linkItem->log['CAINFO'] =   Path::removeRoot($this->caFile);
            if ($caPath = curl_getinfo($this->ch, CURLOPT_CAPATH)) {
                $linkItem->log['CAPATH'] =   Path::removeRoot($caPath);
            }
        }
        $this->addHeader('Connection: close');
        if ($this->acceptLanguage) {
            $this->addHeader('Accept-Language: ' . $this->acceptLanguage);
        }
        // Override the Expect header to prevent cURL from confusing itself in its own stupidity.
        // Link: http://the-stickman.com/web-development/php-and-curl-disabling-100-continue-header/
        $this->addHeader('Expect:');
    }
/**
 * @param string $url
 */
    private function setSSL($url)
    {
        if ($this->isSSL($url)) {
            $this->curl_setopt(CURLOPT_SSL_VERIFYPEER, (bool)($this->validSsl == 2));
            $this->curl_setopt(CURLOPT_SSL_VERIFYHOST, $this->validSsl);


            $this->curl_setopt(CURLOPT_SSLVERSION, $this->sslVersion);
        }
    }

    /**
     *
     * @since 25.44.7989
     *
     *
     */

    protected function setSSLVersion(int|string $value): void
    {
        if (!is_numeric($value)) {
            if (\defined($value)) {
                $value = \constant($value);
            } else {
                //MAX DEFAULT not defined in older curl versions
                if (\defined('CURL_SSLVERSION_MAX_DEFAULT')) {
                    $value =  \constant('CURL_SSLVERSION_MAX_DEFAULT');
                } else {
                    $value = \constant('CURL_SSLVERSION_DEFAULT');
                }
            }
        } else {
            $value =  (int)$value;
        }
        $this->sslVersion = (int)$value;
    }




    public function checkLink(LinkTable &$linkItem, ?Registry $config = null): void
    {
        $linkItem->log[] = self::class;

        if (! $this->validateUrl($linkItem)) {
            return;
        }


        //reset to global configuration if nothing set.
        $this->setConfig($config);

        $this->dynamicSecFetch($linkItem);
        $this->initCurl($linkItem);

        $this->requestLog[]       = ">Start: {$linkItem->toCheck}";
        $this->executeCurl($linkItem);



        $linkItem->log['Request Log']  = $this->requestLog;
        if ($this->verboseLog) {
            rewind($this->verboseWrapper);
            $linkItem->log['Verbose Log'] = stream_get_contents($this->verboseWrapper);

            fclose($this->verboseWrapper);
        }
        //this will close the curl handle and write the cookies
        $this->ch = null;
    }

    private function executeCurl(LinkTable &$linkItem)
    {

        $linkItem->final_url = '';
        //Might change after redirect
        $this->setSSL($linkItem->toCheck);

        $this->curl_setopt(CURLOPT_URL, $linkItem->toCheck);
        //$this->curl_setopt( CURLOPT_CERTINFO, true);

        //reset range 
        $this->curl_setopt(CURLOPT_RANGE, null);

        if ($this->useHead) {
            $this->curl_setopt(CURLOPT_NOBODY, 1); //turn on head
        } else {
            $this->curl_setopt(CURLOPT_CUSTOMREQUEST, 'GET');
            $this->curl_setopt(CURLOPT_NOBODY, 0);

            if ($this->useRange) {
                //If we must use GET at least limit the amount of downloaded data.
                $this->curl_setopt(CURLOPT_RANGE, "0,2048");
            }
        }
        //Set request headers.
        if (!empty($this->headers)) {
            $this->curl_setopt(CURLOPT_HTTPHEADER, $this->getHeaders());
        }
        $this->responseHeaders = [];
        //Execute the request
        $start_time                 = hrtime(true);
        $response                   = curl_exec($this->ch);

        //CURL doesn't return a request duration when a timeout happens, so we measure it ourselves.
        //It is useful to see how long the plugin waited for the server to respond before assuming it timed out.
        $measured_request_duration  = (hrtime(true) - $start_time) / 1e+9; //nanoseconds to seconds



        //manualy extract the header and body. Can't use HEADERFUNCTION as this conflicts with VERBOSE (if enable)
        //when VERBOSE is disabled we could use HEADERFUNCTION this works fine in both situation
        //The information is needed for the server header ( cloudflare) and the location header when  safe_mode or open_basedir is enabled

        if ($response !== false) {
            $headerSize = curl_getinfo($this->ch, CURLINFO_HEADER_SIZE);
            $this->logHeaders(substr($response, 0, $headerSize));
            $content = substr($response, $headerSize);
        } else {
            $content = '';
        }

        $info                      = curl_getinfo($this->ch);

        //Store the results
        $http_code                  = \intval($info['http_code']);
        $linkItem->request_duration = $info['total_time'] ?? $measured_request_duration;


        $this->requestLog[] = "Signature";
        $this->requestLog[] = $this->getSignature();
        if (isset($info['request_header'])) {
            $this->requestLog[] = "Final Request headers";
            $this->requestLog[] = array_filter(explode("\r\n", $info['request_header']));
        }


        //Determine if the link counts as "broken"
        if (0 === $http_code) {
            $error_code                       = curl_errno($this->ch);
            $linkItem->log['Curl Error Code'] = \sprintf("%s [Error #%d]\n", curl_error($this->ch), $error_code);

            //We only handle a couple of CURL error codes; most are highly esoteric.
            //libcurl "CURLE_" constants can't be used here because some of them have
            //different names or values in PHP.
            switch ($error_code) {
                case 6: //CURLE_COULDNT_RESOLVE_HOST
                    $http_code = self::BLC_DNS_HTTP_CODE;
                    break;
                case 28: //CURLE_OPERATION_TIMEDOUT
                    $http_code = self::BLC_TIMEOUT_HTTP_CODE;
                    break;
                case 7: //CURLE_COULDNT_CONNECT
                    //More often than not, this error code indicates that the connection attempt
                    //timed out. This heuristic tries to distinguish between connections that fail
                    //due to timeouts and those that fail due to other causes.
                    if ($linkItem->request_duration >= 0.9 * $this->timeOut) {
                        $http_code = self::BLC_TIMEOUT_HTTP_CODE;
                    } else {
                        $http_code = self::BLC_DNS_WAF_CODE;
                    }
                    break;
                case 35:
                    if ($this->sslVersion) {
                        $this->sslVersion   = 0;
                        $this->requestLog[] = ">Redo without SSL Version Contrain: {$linkItem->toCheck}";
                        return $this->executeCurl($linkItem);
                    }
                    $http_code = self::BLC_FAILED_SSL_VERSION_CODE;
                    break;

                case 58:
                case 59:
                case 60:   // CURLE_PEER_FAILED_VERIFICATION SSL Errors
                    $http_code = self::BLC_FAILED_SSL_CODE;
                    break;
                default:
                    $http_code = self::BLC_UNKNOWN_ERROR_HTTP_CODE;
            }
        }

        if ($http_code) {
            $linkItem->log['HTTP code'] = \sprintf('HTTP code : %d', $http_code);
        } else {
            $linkItem->log['HTTP code'] = '(No response)';
        }
        if ($this->verboseLog == false) {
            //no need to log this when there is a verbose log. There is already all the information
            $this->requestLog[] =  $linkItem->log['HTTP code'];
            $this->requestLog[] = "Response headers";
            $this->requestLog[] = $this->responseHeaders;
        }


        $broken = $this->isErrorCode($http_code);
        //retry some
        if (
            $broken

            || $http_code == self::BLC_TIMEOUT_HTTP_CODE
        ) {
            if ($this->useHead) {
                //The site in question might be expecting GET instead of HEAD, so lets retry the request
                $this->useHead      = false;
                $this->requestLog[] = ">Redo with GET: {$linkItem->toCheck}";
                $this->executeCurl($linkItem);
                return;
            } elseif ($this->useRange) {
                //do not use range with HEAD
                //The site in question might have problems with the range
                $this->useRange     = false;
                $this->requestLog[] = ">Redo with full Response: {$linkItem->toCheck}";
                $this->executeCurl($linkItem);
                return;
            }
        }

        $currentHeaders                = $this->splitHeaders($this->responseHeaders);
        $linkItem->log['Last Headers'] = $currentHeaders;

        //the caller ( fe checklink) wmust check the final_url to see if it is different from the original url. If so, the link was redirected.
        $linkItem->final_url  =  $info['url'];

        //Make a HSTS Redirect a real one.
        if (
            !$this->isSSL($linkItem->toCheck)
            && $this->isSSL($info['url'])
        ) {
            $this->requestLog[] = ">SSL / HSTS Redirect Detected";
            $http_code = self::BLC_HSTS_HTTP_CODE;
            $info['redirect_url'] = $info['url'];
        }

        if ($this->redirectCount >= $this->maxRedirs) {
            $broken    = self::BLC_BROKEN_TRUE;
            $http_code = self::BLC_FAILED_TOO_MANY_REDIRECTS;
        } else {


            //handle redirects manually, so we can log them and have more control over them. This is needed for open_basedir and safe_mode
            if (\in_array($http_code, [301, 302, 303, 307])) {
               
                $next = $info['redirect_url'] ?? $currentHeaders['location'] ?? $info['url'] ?? '';
              
                if ($next) {
                    $host = parse_url($next, PHP_URL_HOST);
                    //if there is no host something bad happend.
                    //let the user figure this out
                    if ($host) {
                        $this->redirectCount += 1;
                        if ($this->useFollowRedirects === true) {
                            if ($next != $linkItem->toCheck) { //avoid infinite loop if the redirect is to the same url. This can happen with some misconfigured servers.
                                $linkItem->toCheck  = $next;
                                $this->requestLog[] = ">Follow Redirect: {$next}";
                                $this->executeCurl($linkItem);
                                return;
                            }
                        } else {
                            //pretend to follow
                            $linkItem->final_url = $next;
                        }
                    }
                }
            }
        }

        $contentType               = curl_getinfo($this->ch, CURLINFO_CONTENT_TYPE);

        $linkItem->log['Response'] = '';
        if ($contentType) {
            $e                             = explode(';', $contentType);
            $linkItem->mime                = trim($e[0]);
            $linkItem->log['Content Type'] = $contentType;

            if ($content && $this->logResponse !== self::CHECKER_LOG_RESPONSE_NEVER) {
                if (str_contains($contentType, 'text')) {
                    $this->isValidText($content);
                    $linkItem->log['Response'] =  $content;
                } elseif (str_contains($contentType, 'json')) {
                    $body                      = json_decode($content) ?? ['failed'];
                    $linkItem->log['Response'] = json_encode(
                        $body,
                        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                    );
                } elseif ($this->logResponse === self::CHECKER_LOG_RESPONSE_ALWAYS) {
                    $this->isValidText($content);

                    $linkItem->log['Response'] =  $content;
                }
            }
        } else {
            $linkItem->mime  = 'unknown';
        }

        $linkItem->log['CookieList'] = curl_getinfo($this->ch, CURLINFO_COOKIELIST);




        $linkItem->broken          =   $broken;
        $linkItem->http_code       = $http_code;
        $linkItem->redirect_count  = $this->redirectCount;
        return;
    }
/**
 * @param string $content
 */
    private function isValidText(&$content)
    {
        if (!mb_detect_encoding((string) $content, strict: true)) {
            $content = 'Invalid MultiByte Encoding';
        }
    }

    /**
     *
     * This function add the response headers to the Log of the link
     * both as an array of the last headers as a full text log.
     *
     * replaces HEADERFUNCTION
     *
     * @param string $respHeaders
     *
     * @since 24.44.6426
     *
     */

    private function logHeaders(string $respHeaders): void
    {
        $headerText = trim($respHeaders, "\r\n");
        foreach (explode("\r\n", $headerText) as $header) {
            $this->responseHeaders[] = trim($header);
        }
    }
    /**
     * 
     * 
     */

    /**
     * Allow cloning of singleton instances.
     *
     * @throws \Error
     */
    public function __clone(): void {}
}
