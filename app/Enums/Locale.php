<?php

namespace App\Enums;

use Illuminate\Http\Request;

enum Locale: string
{
    case En = 'en';
    case Id = 'id';

    public function label(): string
    {
        return match ($this) {
            self::En => 'English',
            self::Id => 'Indonesia',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::En => 'EN',
            self::Id => 'ID',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $locale): string => $locale->value,
            self::cases(),
        );
    }

    public static function default(): self
    {
        return self::En;
    }

    /**
     * Resolve the requested locale from the query string or Accept-Language header.
     */
    public static function fromRequest(Request $request): self
    {
        $queryLocale = $request->query('locale');

        if (is_string($queryLocale)) {
            $resolved = self::tryFrom(strtolower(trim($queryLocale)));

            if ($resolved !== null) {
                return $resolved;
            }
        }

        $preferred = $request->getPreferredLanguage(self::values());

        if (is_string($preferred)) {
            $resolved = self::tryFrom(strtolower($preferred));

            if ($resolved !== null) {
                return $resolved;
            }
        }

        return self::default();
    }

    /**
     * @return list<array{code: string, label: string, short_label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $locale): array => [
                'code' => $locale->value,
                'label' => $locale->label(),
                'short_label' => $locale->shortLabel(),
            ],
            self::cases(),
        );
    }
}
