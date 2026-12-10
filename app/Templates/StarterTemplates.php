<?php

namespace App\Templates;

use App\Templates\Types\BlogTemplate;
use App\Templates\Types\CorporateTemplate;
use App\Templates\Types\PortfolioTemplate;
use App\Templates\Types\SaasTemplate;
use App\Templates\Types\StarterHomepageTemplate;

/**
 * The starter templates on offer. To add one, write a StarterTemplate
 * subclass and list it here.
 */
final class StarterTemplates
{
    /** @var list<class-string<StarterTemplate>> */
    public const TEMPLATES = [
        CorporateTemplate::class,
        BlogTemplate::class,
        SaasTemplate::class,
        PortfolioTemplate::class,
        StarterHomepageTemplate::class,
    ];

    /**
     * @return array<string, StarterTemplate>
     */
    public function all(): array
    {
        $templates = [];

        foreach (self::TEMPLATES as $class) {
            $template = app($class);
            $templates[$template->key()] = $template;
        }

        return $templates;
    }

    public function get(?string $key): ?StarterTemplate
    {
        return $key === null ? null : ($this->all()[$key] ?? null);
    }

    /**
     * @return array<string, string>
     */
    public function options(): array
    {
        return array_map(fn (StarterTemplate $template) => $template->name(), $this->all());
    }
}
