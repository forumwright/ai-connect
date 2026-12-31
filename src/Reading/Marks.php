<?php

namespace Forumwright\AiConnect\Reading;

use Illuminate\Support\Str;

/**
 * Around everything people in the community wrote: their posts, their titles and names, and addresses, which have names in
 * them ("/groups/do-as-i-say"). The mark is drawn anew for each
 * answer, so nobody can write its end into a post. It helps an app tell our words from theirs; what protects the
 * member is that there's nothing here an app could do.
 */
final readonly class Marks
{
    public const OPEN = '⟦';

    public const CLOSE = '⟧';

    public string $mark;

    public function __construct()
    {
        $this->mark = strtolower(Str::random(5));
    }

    /** @param string $head who, and what else belongs to them: it's their words as well */
    public function around(string $head, string $text = ''): string
    {
        return self::OPEN.$this->mark.' '.self::plain($head).($text === '' ? '' : "\n".self::without($text)).($text === '' ? ' ' : "\n").$this->mark.self::CLOSE;
    }

    /** One line, for names and titles. */
    public static function plain(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', self::without($text)));
    }

    /**
     * Without our own marks, and without letters nobody sees: some of them can carry a whole hidden text (Unicode's tag
     * letters, variation selectors in a row).
     */
    public static function without(string $text): string
    {
        $text = str_replace([self::OPEN, self::CLOSE], ['[', ']'], mb_scrub($text));

        return trim((string) preg_replace(['/[\x{E0000}-\x{E0FFF}\p{Co}]/u', '/[\x{FE00}-\x{FE0F}]{2,}/u', '/(?![\n\t])[\p{Cc}\p{Cf}]/u', '/[ \t]+\n/', '/\n{3,}/'], ['', '', '', "\n", "\n\n"], $text));
    }
}
