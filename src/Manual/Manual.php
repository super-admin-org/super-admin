<?php

namespace SuperAdmin\Admin\Manual;

/**
 * The user manual of one admin page: what the page is for, the pages to set up
 * first, and numbered steps. Each text is written in English and, optionally,
 * in Bangla; a missing Bangla text shows the English one.
 *
 *   Manual::make('Posts')
 *       ->intro('Write the posts of the website.', 'ওয়েবসাইটের পোস্ট লিখুন।')
 *       ->needs('categories', 'A post belongs to a category.', 'প্রতিটি পোস্ট একটি ক্যাটাগরির অংশ।')
 *       ->step('.grid-create-btn', 'Press New to write a post.', 'নতুন পোস্ট লিখতে New চাপুন।')
 *       ->docs('https://example.com/manual/posts');
 *
 * A step's target is a CSS selector of the part of the page it talks about,
 * such as `#title` or `[data-manual="save"]`. A step whose target is not on
 * the page is left out; a step with an empty target is always shown.
 */
class Manual
{
    protected string $title;

    /**
     * @var array{en: string, bn: string}
     */
    protected array $intro = ['en' => '', 'bn' => ''];

    /**
     * @var array<int, array{target: string, en: string, bn: string}>
     */
    protected array $steps = [];

    /**
     * @var array<int, array{page: string, en: string, bn: string}>
     */
    protected array $needs = [];

    protected string $docs = '';

    public function __construct(string $title = '')
    {
        $this->title = $title;
    }

    public static function make(string $title = ''): static
    {
        return new static($title);
    }

    /**
     * The name of the page, shown with the links to it.
     */
    public function title(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    /**
     * What the page is for, in a sentence or two.
     */
    public function intro(string $english, ?string $bangla = null): static
    {
        $this->intro = ['en' => $english, 'bn' => (string) $bangla];

        return $this;
    }

    /**
     * A numbered step. The target is a CSS selector of the part of the page it
     * talks about, or an empty string for a step without one.
     */
    public function step(string $target, string $english, ?string $bangla = null): static
    {
        $this->steps[] = ['target' => $target, 'en' => $english, 'bn' => (string) $bangla];

        return $this;
    }

    /**
     * A page to set up before this one, such as the roles before the users.
     * The page is a path of the panel without its prefix, such as `auth/roles`.
     */
    public function needs(string $page, string $english, ?string $bangla = null): static
    {
        $this->needs[] = ['page' => trim($page, '/'), 'en' => $english, 'bn' => (string) $bangla];

        return $this;
    }

    /**
     * The full manual: a page name of the Super Admin manual on super-admin.org,
     * such as `users`, or a full URL of your own.
     */
    public function docs(string $docs): static
    {
        $this->docs = $docs;

        return $this;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * @return array{en: string, bn: string}
     */
    public function getIntro(): array
    {
        return $this->intro;
    }

    /**
     * @return array<int, array{target: string, en: string, bn: string}>
     */
    public function getSteps(): array
    {
        return $this->steps;
    }

    /**
     * @return array<int, array{page: string, en: string, bn: string}>
     */
    public function getNeeds(): array
    {
        return $this->needs;
    }

    public function getDocs(): string
    {
        return $this->docs;
    }
}
