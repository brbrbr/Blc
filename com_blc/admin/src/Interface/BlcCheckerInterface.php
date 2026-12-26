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

namespace Blc\Component\Blc\Administrator\Interface;

\defined('_JEXEC') or die;



use Blc\Component\Blc\Administrator\Table\LinkTable;

interface BlcCheckerInterface
{
    public const CHECKER_LOG_RESPONSE_NEVER  = -1; //disables adding the reponse ( text types) to the log
    public const CHECKER_LOG_RESPONSE_AUTO   = 0; //log's the reponse  (text type) if not a head request
    public const CHECKER_LOG_RESPONSE_ALWAYS = 1; //always add response to logs disables head and range
    public const CHECKER_LOG_RESPONSE_TEXT   = 2; //always log (text types) disabled head and range


    /*
        'BLC_CHECK_FALSE' = This checker can not handle the provided URI. proceede to the next checker
        'BLC_CHECK_TRUE' = This checker can  handle the provided URI and therefor be imported
        'BLC_CHECK_IGNORE'= This URI should not be imported. Used when parsing.
    */
    public const BLC_CHECK_FALSE              = 0;
    public const BLC_CHECK_TRUE               = 1;
    public const BLC_CHECK_IGNORE             = -1;


    public const BLC_WORKING_ALL     = -1;
    public const BLC_WORKING_ACTIVE  = 0;
    public const BLC_WORKING_WORKING = 1;
    public const BLC_WORKING_IGNORE  = 2;
    public const BLC_WORKING_HIDDEN  = 3;

    public const BLC_BROKEN_FALSE   = 0;
    public const BLC_BROKEN_TRUE    = 1;
    public const BLC_BROKEN_WARNING = 2;
    public const BLC_BROKEN_TIMEOUT = 3;

    //psuedo http codes
    public const BLC_CHECK_UNSET                               =  0;

    //if the check failed for some weird technical issues like curl_exec returns false
    //thus not that the link is invalid or fetching the link failed
    //the link will be set to self::BLC_CHECK_UNSET and rechecked.
    public const BLC_CHECK_FAILED                              =  1;
    public const BLC_FACEBOOK_PAGE_FOUND_HTTP_CODE             = 250;
    public const BLC_STATIC_FOUND_HTTP_CODE                    = 255;
    public const BLC_VALID_FIELD_HTTP_CODE                     = 256;
    public const BLC_HSTS_HTTP_CODE                            = 301;
    public const BLC_JOOMLA_ITEM_CHANGED                       = 375;
    public const BLC_JOOMLA_ITEM_NOT_FOUND                     = 475;
    public const BLC_INVALID_FIELD_HTTP_CODE                   = 476;
    public const BLC_DNS_WAF_CODE                              = 601;
    public const BLC_DNS_HTTP_CODE                             = 602;
    public const BLC_UNCHECKED_IGNORELINK                      = 603;
    public const BLC_UNCHECKED_PROTOCOL_HTTP_CODE              = 604;
    public const BLC_FAILED_TOO_MANY_REDIRECTS                 = 605;
    public const BLC_FAILED_SSL_CODE                           = 606;
    public const BLC_FAILED_SSL_VERSION_CODE                   = 607;
    public const BLC_IGNORED_REDIRECT_PROTOCOL_HTTP_CODE       = 608;
    public const BLC_UNABLE_TOCHECK_HTTP_CODE                  = 609;
    public const BLC_PROVIDER_NOT_FOUND_HTTP_CODE              = 610;
    public const BLC_UNKNOWN_ERROR_HTTP_CODE                   = 611;
    public const BLC_THROTTLE_HTTP_CODE                        = 612;
    //408 is a valid official http response 613 is when a server does not respond in the local configured time
    public const BLC_TIMEOUT_HTTP_CODE                         = 613;
    public const BLC_LOCK_HTTP_CODE                            = 614;
    public const BLC_FACEBOOK_PAGE_NOT_FOUND_HTTP_CODE         = 615;

    public const BLC_NO_HOST_HTTP_CODE                         = 616;
    public const BLC_WRONG_CLASS_HTTP_CODE                     = 617;
    public const BLC_INVALID_URL_HTTP_CODE                     = 618;
    public const BLC_EXCEPTION_HTTP_CODE                       = 619;
    public const BLC_FACEBOOK_GROUPS_FOUND_HTTP_CODE           = 620; //groups require login and can't be checked

    public const BLC_BLOCKED_IP_CODE                           = 621;
    public const BLC_EXTERNAL_CHECKER_FAILED                   = 650;

    public const BLC_SAFE_BROWSE_THREAT_CODE                   = 660;
    public const BLC_NULL_CODE                                 = 670;

    //this one is not used as http code but as string for the link_text field.



    public const BLC_YOUTUBE_INVALID   = 620;
    public const BLC_YOUTUBE_API_ERROR = 621;
    public const BLC_YOUTUBE_NOT_FOUND = 622;
    public const BLC_YOUTUBE_EMPTY     = 623;
    public const BLC_YOUTUBE_PRIVATE   = 624;

    public const BLC_LINKEDIN_UNAUTHENTICATED  = 624;

    public const BLC_CHECKSTATE_CHECKED  = 0;
    public const BLC_CHECKSTATE_TOCHECK  = 1;
    public const BLC_CHECKSTATE_CHECKING = 2;

    public const BLC_PARKED_UNCHECKED = 0;
    public const BLC_PARKED_PARKED    = 1;
    public const BLC_PARKED_CHECKED   = 2;

    public const DOMAINPARKINGSQL = [
        'sedo.com'        => " `final_url` like '%sedo.com%'",
        'buy-domain'      => "`final_url` like '%buy-domain%'",
        'www<x> parking'  => "`final_url` REGEXP( 'https?://www?[0-9]')",
        'dan.com'         => "`log` like '%.dan.com%'",
        'mooiedomeinnaam' => " `final_url` like '%mooiedomeinnaam.nl%'",
        'hugedomains'     => " `final_url` like '%hugedomains.com%'",

    ];

    public const TEMPHTTPCODES = [

        408, //Request timeout. Probably a plugin bug, but could just be an overloaded client server.
        420, //Custom Twitter code returned when the client gets rate-limited.
        429, //Client has sent too many requests in a given amount of time.
        502, //Bad Gateway. Often a sign of a temporarily overloaded or misconfigured server.
        503, //Service Unavailable.
        504, //Gateway Timeout.
        509, //Bandwidth Limit Exceeded.
        self::BLC_TIMEOUT_HTTP_CODE, //curl timeout
    ];

    public const INTERNALWARNINGHTTPCODES = [
        408,
        self::BLC_DNS_HTTP_CODE,
        self::BLC_TIMEOUT_HTTP_CODE, //curl timeout
    ];

    public const CLOUDFLAREHTTPCODES = [
        self::BLC_DNS_WAF_CODE,
        520, //CloudFlare - web server returns an unknown error
        521, //CloudFlare - web server is down
        522, //CloudFlare - connection timed out
        523, //CloudFlare - origin is unreachable
        524, //cloudflare - a timeout occurred
        525, //CloudFlare - SSL handshake failed
        526, //CloudFlare - invalid SSL certificate
        530, //CloudFlare - other
    ];

    public const UNCHECKEDHTTPCODES = [
        0,
        self::BLC_THROTTLE_HTTP_CODE,
    ];
    public const GOODHTTPCODES = [
        self::BLC_TIMEOUT_HTTP_CODE,
        self::BLC_THROTTLE_HTTP_CODE,
        self::BLC_IGNORED_REDIRECT_PROTOCOL_HTTP_CODE,
        self::BLC_UNCHECKED_PROTOCOL_HTTP_CODE,
        self::BLC_UNCHECKED_IGNORELINK,
        self::BLC_FACEBOOK_GROUPS_FOUND_HTTP_CODE,
    ];

    public function canCheckLink(LinkTable $linkItem): int;


    /**
     * linkItem holds the old values
     *
     * @var LinkTable $linkItem
     * @var array|object $config
     *
     * @return void
     */
    public function checkLink(LinkTable &$linkItem): void;
}
