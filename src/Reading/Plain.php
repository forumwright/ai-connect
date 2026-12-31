<?php

namespace Forumwright\AiConnect\Reading;

use Forumwright\Support\SiteAddress;

/** Our clean HTML as text an app reads well and that costs few letters: headings, lists, quotes, code and links stay. */
final class Plain
{
    public static function of(?string $html): string
    {
        $html = str_replace(["\x01", "\x02"], '', mb_scrub((string) $html));
        if (trim($html) === '') {
            return '';
        }
        // Code keeps its lines and spaces: it's put aside, and back at the end.
        $code = [];
        $html = (string) preg_replace_callback('~<pre\b[^>]*>(.*?)</pre>~si', function (array $m) use (&$code): string {
            $code[] = "```\n".trim(self::words($m[1]), "\n")."\n```";

            return "\x01".(count($code) - 1)."\x02";
        }, $html);
        $html = (string) preg_replace('/\s+/u', ' ', $html);
        $html = (string) preg_replace_callback('~<img\b([^>]*)>~i', fn (array $m): string => preg_match('~\balt="([^"]+)"~i', $m[1], $a) === 1 ? ' [picture: '.$a[1].'] ' : ' [picture] ', $html);
        $html = (string) preg_replace_callback('~<a\b[^>]*\bhref="([^"]*)"[^>]*>(.*?)</a>~si', function (array $m): string {
            $words = trim(strip_tags($m[2]));
            $to = $m[1];
            $to = str_starts_with($to, '/') && ! str_starts_with($to, '//') ? e(rtrim(SiteAddress::root(), '/')).$to : $to;

            return $words === '' || $words === $to || $words === preg_replace('~^https?://~', '', $to) ? $to : $words.' ('.$to.')';
        }, $html);
        $html = (string) preg_replace([
            '~<h[1-6]\b[^>]*>~i', '~<li\b[^>]*data-checked="true"[^>]*>~i', '~<li\b[^>]*data-checked="false"[^>]*>~i', '~<li\b[^>]*>\s*(?:<p\b[^>]*>|<h[1-6]\b[^>]*>)?~i',
            '~</t[dh]>\s*(?=<t[dh])~i', '~<br\s*/?>|</(?:h[1-6]|li|tr|table|ul|ol|div|aside)>~i', '~</p>~i', '~<code\b[^>]*>|</code>~i', '~<hr\b[^>]*>~i',
        ], ["\n## ", "\n- [x] ", "\n- [ ] ", "\n- ", ' | ', "\n", "\n\n", '`', "\n---\n"], $html);
        $html = self::quoted($html, $code);
        $lines = array_map(trim(...), explode("\n", self::words($html)));
        $text = (string) preg_replace(['/ *(\x01\d+\x02) */', '/ {2,}/', '/\n{3,}/', '/(- (?:\[.\] )?)\n+/', '/^(- .*)\n\n(?=- )/m'], ["\n\n$1\n\n", ' ', "\n\n", '$1', "$1\n"], implode("\n", $lines));

        return trim((string) preg_replace_callback("/\x01(\\d+)\x02/", fn (array $m): string => $code[(int) $m[1]] ?? '', $text));
    }

    /**
     * The part of a text where the words asked for are, cut at spaces.
     *
     * @param  list<string>  $terms
     */
    public static function around(string $text, array $terms, int $most): string
    {
        // In one line, headings and lists are only signs in the way.
        $text = trim((string) preg_replace(['/^(?:##|-(?: \[.\])?|>|```) ?/m', '/\s+/u'], ['', ' '], $text));
        if (mb_strlen($text) <= $most) {
            return $text;
        }
        // The window with the most different words in it. Each word's first few places are enough to find it.
        $places = [];
        foreach ($terms as $term) {
            for ($from = 0, $n = 0; $n < 8 && ($at = mb_stripos($text, $term, $from)) !== false; $n++, $from = $at + 1) {
                $places[$at] = $term;
            }
        }
        ksort($places);
        [$best, $start] = [0, 0];
        foreach (array_keys($places) as $at) {
            $in = count(array_unique(array_filter($places, fn (string $t, int $p): bool => $p >= $at && $p < $at + $most * .8, ARRAY_FILTER_USE_BOTH)));
            if ($in > $best) {
                [$best, $start] = [$in, max(0, $at - (int) ($most * .15))];
            }
        }
        $cut = mb_substr($text, $start, $most);
        $cut = $start > 0 ? '…'.(string) preg_replace('/^\S*\s/u', '', $cut, 1) : $cut;

        return $start + $most < mb_strlen($text) ? preg_replace('/\s\S*$/u', '', $cut, 1).'…' : $cut;
    }

    /**
     * Every line in a quote gets the sign in front, however deep it is: what has none counts as the writer's own words, and
     * that decides what an app may read. Code comes back here, in one line, so that none of its lines can be without: the
     * whole of it stands in the post it's from.
     *
     * @param  list<string>  $code
     */
    private static function quoted(string $html, array $code): string
    {
        $out = '';
        $deep = 0;
        foreach (preg_split('~(</?blockquote\b[^>]*>)~i', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [] as $n => $part) {
            if ($n % 2 === 1) {
                $deep = max(0, $deep + ($part[1] === '/' ? -1 : 1));
                $part = "\n\n"; // without an empty line after it, the next words would count as quoted
            } elseif ($deep > 0) {
                $part = (string) preg_replace_callback('/\x01(\d+)\x02/', fn (array $m): string => "\n`".e(trim((string) preg_replace('/\s+/u', ' ', trim($code[(int) $m[1]], '`'))))."`\n", $part);
                $lines = array_filter(explode("\n", $part), fn (string $l): bool => trim(strip_tags($l)) !== '');
                $part = implode("\n", array_map(fn (string $l): string => str_repeat('> ', min($deep, 3)).trim($l), $lines));
            }
            $out .= $part;
        }

        return $out;
    }

    private static function words(string $html): string
    {
        return html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
