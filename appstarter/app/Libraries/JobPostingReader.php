<?php

namespace App\Libraries;

use DOMDocument;
use DOMXPath;

/** Downloads a job posting and returns its text. */
class JobPostingReader
{
    private const MAX_BYTES = 3_000_000;
    private const MAX_REDIRECTS = 5;
    private const PASTE = 'Paste the description from the posting below.';

    public function read(string $url): string
    {
        $text = $this->extract($this->download($url));
        if (mb_strlen($text) < 300) {
            throw new TailorException('The page has no readable job description, which is common on sites that need a login. ' . self::PASTE);
        }

        return mb_substr($text, 0, 60000);
    }

    /** Prefers the structured JobPosting data most job sites embed, then the page's visible text. */
    public function extract(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }
        $doc = new DOMDocument();
        @$doc->loadHTML('<?xml encoding="UTF-8">' . mb_scrub($html), LIBXML_NONET);
        $xpath = new DOMXPath($doc);

        foreach ($xpath->query('//script[@type="application/ld+json"]') as $node) {
            $posting = $this->findPosting(json_decode($node->textContent, true));
            if ($posting) {
                $inner = new DOMDocument();
                // Some sites escape the HTML inside the JSON a second time.
                $body = (string) $posting['description'];
                $body = str_contains($body, '<') ? $body : html_entity_decode($body);
                @$inner->loadHTML('<?xml encoding="UTF-8"><div>' . $body . '</div>', LIBXML_NONET);

                return $this->text($inner);
            }
        }
        foreach (iterator_to_array($xpath->query('//script|//style|//noscript|//template|//svg|//nav|//header|//footer|//form|//iframe|//head')) as $node) {
            $node->parentNode?->removeChild($node);
        }

        return $this->text($doc);
    }

    /** True for addresses on the public internet, so a link can never reach this machine or its network. */
    public static function isPublicIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE) !== false;
    }

    private function findPosting(mixed $data): ?array
    {
        if (! is_array($data)) {
            return null;
        }
        if (in_array('JobPosting', (array) ($data['@type'] ?? []), true) && is_string($data['description'] ?? null)) {
            return $data;
        }
        foreach ($data as $child) {
            if ($found = $this->findPosting($child)) {
                return $found;
            }
        }

        return null;
    }

    private function text(DOMDocument $doc): string
    {
        $xpath = new DOMXPath($doc);
        foreach (iterator_to_array($xpath->query('//li')) as $li) {
            $li->insertBefore($doc->createTextNode("\n- "), $li->firstChild);
        }
        foreach (iterator_to_array($xpath->query('//p|//div|//section|//article|//h1|//h2|//h3|//h4|//h5|//h6|//ul|//ol|//tr|//br')) as $block) {
            $block->parentNode?->insertBefore($doc->createTextNode("\n"), $block->nextSibling);
        }
        $lines = array_map(static fn ($l) => trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $l)), explode("\n", $doc->textContent));

        return trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines)));
    }

    private function download(string $url): string
    {
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $parts = parse_url($url);
            $scheme = strtolower($parts['scheme'] ?? '');
            $host = $parts['host'] ?? '';
            if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
                throw new TailorException('The link is not a web address. ' . self::PASTE);
            }
            $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
            $ips = gethostbynamel($host) ?: [];
            if ($ips === []) {
                throw new TailorException('The site in the link could not be found. ' . self::PASTE);
            }
            foreach ($ips as $ip) {
                if (! self::isPublicIp($ip)) {
                    throw new TailorException('The link points to a private address. ' . self::PASTE);
                }
            }

            $body = '';
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                // Connect to the address that was just checked, not to a second lookup.
                CURLOPT_RESOLVE        => ["{$host}:{$port}:{$ips[0]}"],
                CURLOPT_PROTOCOLS_STR  => 'http,https',
                CURLOPT_PROXY          => '',
                CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT        => 20,
                CURLOPT_ENCODING       => '',
                CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; ResumeTailor/1.0)',
                CURLOPT_HTTPHEADER     => ['Accept: text/html,application/xhtml+xml', 'Accept-Language: en'],
                CURLOPT_WRITEFUNCTION  => static function ($ch, string $chunk) use (&$body): int {
                    $body .= $chunk;

                    return strlen($body) > self::MAX_BYTES ? 0 : strlen($chunk);
                },
            ]);
            $ok = curl_exec($ch);
            $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $next = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
            if ($status >= 300 && $status < 400 && $next) {
                $url = $next;

                continue;
            }
            if (! $ok || $status !== 200) {
                throw new TailorException(($status >= 400 ? "The site refused to show the posting (error {$status}). " : 'The posting could not be downloaded. ') . self::PASTE);
            }

            return $body;
        }

        throw new TailorException('The link redirects too many times. ' . self::PASTE);
    }
}
