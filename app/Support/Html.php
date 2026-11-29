<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Mews\Purifier\Facades\Purifier;

class Html
{
    /** Usernames: letters, digits, dot and underscore, 3–30 chars. */
    public const USERNAME_PATTERN = '[A-Za-z0-9_.]{3,30}';

    /**
     * Sanitise member-submitted text. Plain text keeps its line breaks;
     * a small set of formatting tags is allowed, everything else is removed.
     */
    public static function clean(?string $html, string $profile = 'user'): string
    {
        return trim((string) Purifier::clean((string) $html, $profile));
    }

    /**
     * Usernames mentioned as @username in a piece of text (lower-cased, unique).
     *
     * @return Collection<int, string>
     */
    public static function mentions(?string $text): Collection
    {
        preg_match_all('/(?<![\w@\/])@('.self::USERNAME_PATTERN.')/u', strip_tags((string) $text), $matches);

        return collect($matches[1])
            ->map(fn (string $name) => strtolower(rtrim($name, '.')))
            ->unique()
            ->values();
    }

    /**
     * Turn @username in already-sanitised HTML into links to existing members.
     * Only text outside tags is touched.
     */
    public static function linkMentions(string $html): string
    {
        $names = self::mentions($html);

        if ($names->isEmpty()) {
            return $html;
        }

        $users = User::query()->whereIn('username', $names)->pluck('username')->map(fn ($u) => strtolower($u))->flip();

        return preg_replace_callback(
            '/(?<![\w@\/])@('.self::USERNAME_PATTERN.')(?![^<]*>)/u',
            function (array $m) use ($users) {
                $name = strtolower(rtrim($m[1], '.'));
                $trail = substr($m[1], strlen(rtrim($m[1], '.')));

                if (! $users->has($name)) {
                    return $m[0];
                }

                return '<a class="mention" href="'.e(route('members.show', $name)).'">@'.e($name).'</a>'.$trail;
            },
            $html
        ) ?? $html;
    }
}
