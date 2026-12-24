<?php

declare(strict_types=1);

$header            = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
$languageRange     = '(?:\*|[A-Za-z]{1,8}(?:-[A-Za-z0-9]{1,8})*)';
$quality           = '(?:0(?:\.[0-9]{0,3})?|1(?:\.0{0,3})?)';
$headerIsValid     = \is_string($header) && $header !== '';
$preferredLanguage = null;
$highestQuality    = 0.0;

if ($headerIsValid) {
    foreach (explode(',', $header) as $item) {
        if (!preg_match(
            '/\A[ \t]*(' . $languageRange . ')[ \t]*(?:;[ \t]*q[ \t]*=[ \t]*(' . $quality . '))?[ \t]*\z/i',
            $item,
            $matches
        )) {
            $headerIsValid     = false;
            $preferredLanguage = null;
            break;
        }

        $itemQuality = isset($matches[2]) ? (float) $matches[2] : 1.0;
        if ($itemQuality > $highestQuality) {
            $highestQuality    = $itemQuality;
            $preferredLanguage = $matches[1];
        }
    }
}

$queryLanguage        = $_GET['lang'] ?? null;
$matchesQueryLanguage = $headerIsValid
    && \is_string($queryLanguage)
    && $preferredLanguage !== null
    && strcasecmp($preferredLanguage, $queryLanguage) === 0;

http_response_code($headerIsValid && $matchesQueryLanguage ? 200 : 400);
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'header_valid'       => $headerIsValid,
    'preferred_language' => $preferredLanguage,
    'matches_get_lang'   => $matchesQueryLanguage,
], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
