<?php

declare(strict_types=1);

namespace Axon\Phonebook\View;

use RuntimeException;

/**
 * Minimal native-PHP template renderer.
 *
 * Templates live under a single root directory and are addressed by name
 * (e.g. "list" -> "list.php"). Variables are extracted into the template
 * scope; the static helper {@see Renderer::e()} is available for HTML escaping.
 */
final class Renderer
{
    public function __construct(private readonly string $templateRoot)
    {
        if (!is_dir($templateRoot)) {
            throw new RuntimeException("Template root not found: {$templateRoot}");
        }
    }

    /**
     * @param array<string,mixed> $data
     */
    public function render(string $template, array $data = []): string
    {
        $path = $this->templateRoot . DIRECTORY_SEPARATOR . $template . '.php';
        if (!is_file($path)) {
            throw new RuntimeException("Template not found: {$template}");
        }

        return (function (string $__path, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();
            try {
                require $__path;
                return (string) ob_get_clean();
            } catch (\Throwable $e) {
                ob_end_clean();
                throw $e;
            }
        })($path, $data);
    }

    /**
     * HTML-escape helper for templates.
     */
    public static function e(string|int|float|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
