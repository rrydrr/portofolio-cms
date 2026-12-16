<?php

namespace App\Enums;

use Illuminate\Support\Facades\Route;

enum SidebarItem: string
{
    case Dashboard = 'dashboard';
    case Projects = 'projects';
    case Experience = 'experience';
    case Skills = 'skills';
    case Profile = 'profile';
    case Messages = 'messages';
    case SocialLinks = 'social-links';
    case SiteSettings = 'site-settings';

    public function group(): SidebarGroup
    {
        return match ($this) {
            self::Dashboard => SidebarGroup::Overview,
            self::Projects, self::Experience, self::Skills, self::Profile => SidebarGroup::Portfolio,
            self::Messages, self::SocialLinks => SidebarGroup::Communication,
            self::SiteSettings => SidebarGroup::Settings,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Dashboard => 'Dashboard',
            self::Projects => 'Projects',
            self::Experience => 'Experience',
            self::Skills => 'Skills',
            self::Profile => 'Profile',
            self::Messages => 'Messages',
            self::SocialLinks => 'Social Links',
            self::SiteSettings => 'Site Settings',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Dashboard => 'squares-four',
            self::Projects => 'folders',
            self::Experience => 'briefcase',
            self::Skills => 'code',
            self::Profile => 'user-circle',
            self::Messages => 'envelope-simple',
            self::SocialLinks => 'share-network',
            self::SiteSettings => 'gear',
        };
    }

    public function routeName(): string
    {
        return match ($this) {
            self::Dashboard => 'home',
            self::Projects => 'projects.index',
            self::Experience => 'experience.index',
            self::Skills => 'skills.index',
            self::Profile => 'profile.edit',
            self::Messages => 'messages.index',
            self::SocialLinks => 'social-links.index',
            self::SiteSettings => 'settings.site.edit',
        };
    }

    public function isExact(): bool
    {
        return match ($this) {
            self::Dashboard => true,
            default => false,
        };
    }

    public function isDisabled(): bool
    {
        return ! Route::has($this->routeName());
    }

    public function href(): string
    {
        $routeName = $this->routeName();

        if (! Route::has($routeName)) {
            return '#';
        }

        return route($routeName, absolute: false);
    }

    public function badge(): ?string
    {
        return $this->isDisabled() ? 'Soon' : null;
    }

    /**
     * @return array{
     *     id: string,
     *     label: string,
     *     href: string,
     *     icon: string,
     *     exact: bool,
     *     badge: ?string,
     *     disabled: bool,
     * }
     */
    public function toArray(): array
    {
        return [
            'id' => $this->value,
            'label' => $this->label(),
            'href' => $this->href(),
            'icon' => $this->icon(),
            'exact' => $this->isExact(),
            'badge' => $this->badge(),
            'disabled' => $this->isDisabled(),
        ];
    }
}
