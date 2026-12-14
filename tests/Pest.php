<?php

declare(strict_types=1);

use Filament\Panel;
use Vaslv\FilamentAppVersion\Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

/**
 * The closures the plugin registered on the panel's render hooks, by hook name.
 *
 * The only place in the whole suite that reaches into a protected Filament
 * property. This reflection used to be copied into six files under six
 * different names, and the day Filament renames the property would have cost
 * six different error messages. Pest loads every test file into one global
 * namespace, so six names were also six chances at a fatal redeclaration.
 *
 * Filament 5 has stored the property in two shapes, and the lowest-deps run
 * still gets the first one:
 * - early 5.x: hook name => scope => index => Closure;
 * - later 5.x: hook name => list of ['hook' => Closure, 'scopes' => [...]].
 * A closure registered for several scopes appears once in the later shape and
 * once per scope in the earlier one; the plugin registers every hook without a
 * scope, so both give the same list.
 *
 * @return array<string, array<int, Closure>>
 */
function panelHookClosures(Panel $panel): array
{
    /** @var array<string, array<int|string, mixed>> $hooks */
    $hooks = (new ReflectionProperty($panel, 'renderHooks'))->getValue($panel);

    $closures = [];

    foreach ($hooks as $hook => $entries) {
        $closures[$hook] = [];

        foreach ($entries as $entry) {
            if (is_array($entry) && ($entry['hook'] ?? null) instanceof Closure) {
                $closures[$hook][] = $entry['hook'];

                continue;
            }

            if (! is_array($entry)) {
                throw new UnexpectedValueException("Unknown render hook shape on [{$hook}].");
            }

            foreach ($entry as $closure) {
                if (! $closure instanceof Closure) {
                    throw new UnexpectedValueException("Unknown render hook shape on [{$hook}].");
                }

                $closures[$hook][] = $closure;
            }
        }
    }

    return $closures;
}

/**
 * All the closures, in registration order across hooks.
 *
 * @return array<int, Closure>
 */
function panelHooks(Panel $panel): array
{
    return array_merge(...array_values(panelHookClosures($panel)));
}

/**
 * The chip's own opening tag, without the hidden screen reader label.
 *
 * Assertions about the chip's style have to be anchored to it. The label is a
 * second <span> with an inline style of its own — padding:0, overflow:hidden,
 * a white-space — so a negative assertion run against the whole markup can
 * pass, or fail, on the wrong element entirely.
 */
function chipTag(string $html): string
{
    if (preg_match('/^<span [^>]*>/', trim($html), $tag) !== 1) {
        throw new RuntimeException('No chip tag at the start of: '.$html);
    }

    return $tag[0];
}

/**
 * The same, but keyed by hook name, for when it matters what rendered where.
 *
 * @return array<string, string>
 */
function panelHooksByName(Panel $panel): array
{
    $rendered = [];

    foreach (panelHookClosures($panel) as $hook => $closures) {
        $rendered[$hook] = implode('', array_map(fn (Closure $closure): string => (string) $closure(), $closures));
    }

    return $rendered;
}
