<?php

declare(strict_types=1);

namespace Modules\Core\Support;

/**
 * Renders a stub template from modules/Core/stubs by replacing
 * {{ token }} placeholders. Used by every module:make-* command.
 */
final class Stub
{
    public static function path(string $name): string
    {
        return base_path("modules/Core/stubs/{$name}");
    }

    /**
     * @param  array<string, string>  $replacements  token => value, without the surrounding {{ }}
     */
    public static function render(string $name, array $replacements): string
    {
        $contents = file_get_contents(self::path($name));

        if ($contents === false) {
            throw new \RuntimeException("Stub [{$name}] not found.");
        }

        foreach ($replacements as $token => $value) {
            $contents = str_replace('{{ '.$token.' }}', $value, $contents);
        }

        return $contents;
    }
}
