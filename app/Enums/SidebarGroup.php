<?php

namespace App\Enums;

enum SidebarGroup: string
{
    case Overview = 'overview';
    case Portfolio = 'portfolio';
    case Communication = 'communication';
    case Settings = 'settings';

    public function label(): string
    {
        return match ($this) {
            self::Overview => 'Overview',
            self::Portfolio => 'Portfolio',
            self::Communication => 'Communication',
            self::Settings => 'Settings',
        };
    }

    /**
     * @return list<SidebarItem>
     */
    public function items(): array
    {
        return array_values(
            array_filter(
                SidebarItem::cases(),
                fn (SidebarItem $item): bool => $item->group() === $this,
            ),
        );
    }

    /**
     * @return list<array{
     *     id: string,
     *     label: string,
     *     items: list<array{
     *         id: string,
     *         label: string,
     *         href: string,
     *         icon: string,
     *         exact: bool,
     *         badge: ?string,
     *         disabled: bool,
     *     }>,
     * }>
     */
    public static function navigation(): array
    {
        $groups = [];

        foreach (self::cases() as $group) {
            $items = $group->items();

            if ($items === []) {
                continue;
            }

            $groups[] = [
                'id' => $group->value,
                'label' => $group->label(),
                'items' => array_map(
                    fn (SidebarItem $item): array => $item->toArray(),
                    $items,
                ),
            ];
        }

        return $groups;
    }
}
