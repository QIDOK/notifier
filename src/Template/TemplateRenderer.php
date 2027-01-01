<?php

declare(strict_types=1);

namespace Notifier\Template;

use InvalidArgumentException;

/**
 * Dead simple {{placeholder}} rendering. No blade, no twig - the
 * templates here are operational messages, not marketing email,
 * and a missing variable rendering empty is worse than an exception.
 */
final class TemplateRenderer
{
    /**
     * @param array<string, string> $variables
     */
    public function render(string $template, array $variables): string
    {
        $missing = [];

        $result = preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/',
            static function (array $matches) use ($variables, &$missing): string {
                $name = $matches[1];

                if (! array_key_exists($name, $variables)) {
                    $missing[] = $name;

                    return $matches[0];
                }

                return $variables[$name];
            },
            $template,
        );

        if ($missing !== []) {
            throw new InvalidArgumentException('Template misses variables: '.implode(', ', array_unique($missing)));
        }

        return (string) $result;
    }
}
