<?php

namespace App\Support\Dashboard;

/**
 * The widget shapes the dashboard page knows how to draw. Text is already
 * translated (`__()`), money is whole VND, dates are Y-m-d.
 *
 * $scope says what a figure covers: 'branch' when it follows the branch
 * filter, 'salon' when it is always the whole salon (or the whole platform).
 */
final class Widget
{
    /**
     * A headline number. $delta is how many were added in the period.
     *
     * @return array<string, mixed>
     */
    public static function stat(
        string $key,
        int $order,
        string $label,
        int $value,
        ?string $hint = null,
        ?int $delta = null,
        ?string $href = null,
        string $format = 'number',
        string $scope = 'salon',
    ): array {
        return compact('key', 'order', 'label', 'value', 'hint', 'delta', 'href', 'format', 'scope') + ['type' => 'stat'];
    }

    /**
     * A figure that will exist once a later module does.
     *
     * @return array<string, mixed>
     */
    public static function placeholder(string $key, int $order, string $label, string $description): array
    {
        return compact('key', 'order', 'label', 'description') + ['type' => 'placeholder'];
    }

    /**
     * One count per day of the period.
     *
     * @param  list<array{date: string, value: int}>  $points
     * @return array<string, mixed>
     */
    public static function timeseries(
        string $key,
        int $order,
        string $title,
        string $description,
        array $points,
        ?string $href = null,
        string $scope = 'salon',
    ): array {
        return compact('key', 'order', 'title', 'description', 'points', 'href', 'scope') + ['type' => 'timeseries'];
    }

    /**
     * Parts of a whole, one bar each. Keep $items in the order to draw them:
     * largest first, or the natural order (price bands).
     *
     * @param  list<array{label: string, value: int, hint?: string|null}>  $items
     * @return array<string, mixed>
     */
    public static function breakdown(
        string $key,
        int $order,
        string $title,
        string $description,
        array $items,
        string $empty,
        ?string $href = null,
        string $scope = 'salon',
    ): array {
        return compact('key', 'order', 'title', 'description', 'items', 'empty', 'href', 'scope') + ['type' => 'breakdown'];
    }

    /**
     * One step of setting up a salon. The dashboard groups them in one card.
     *
     * @return array<string, mixed>
     */
    public static function task(string $key, int $order, string $label, bool $done, ?string $href = null): array
    {
        return compact('key', 'order', 'label', 'done', 'href') + ['type' => 'task'];
    }

    /**
     * Something to look at. The dashboard groups them in one card.
     *
     * @return array<string, mixed>
     */
    public static function alert(string $key, int $order, string $label, ?string $href = null): array
    {
        return compact('key', 'order', 'label', 'href') + ['type' => 'alert'];
    }

    /**
     * A short list (newest people, latest changes).
     *
     * @param  list<array{id: int|string, title: string, subtitle?: string|null, badge?: array{label: string, tone: string}|null, at?: string|null}>  $items
     * @return array<string, mixed>
     */
    public static function list(string $key, int $order, string $title, array $items, string $empty, ?string $href = null): array
    {
        return compact('key', 'order', 'title', 'items', 'empty', 'href') + ['type' => 'list'];
    }

    /**
     * A shortcut in the page header. $icon is a lucide name.
     *
     * @return array<string, mixed>
     */
    public static function action(string $key, int $order, string $label, string $href, string $icon): array
    {
        return compact('key', 'order', 'label', 'href', 'icon') + ['type' => 'action'];
    }
}
