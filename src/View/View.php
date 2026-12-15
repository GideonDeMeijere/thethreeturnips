<?php
declare(strict_types=1);

namespace Kennel\View;

use RuntimeException;

final class View
{
    public function __construct(private string $dir)
    {
    }

    public function render(string $template, array $vars = [], ?string $layout = null): string
    {
        $content = $this->renderFile($template, $vars);
        if ($layout === null) {
            return $content;
        }
        return $this->renderFile($layout, $vars + ['content' => $content]);
    }

    private function renderFile(string $template, array $vars): string
    {
        if (!preg_match('#^[a-z0-9/_-]+$#', $template)) {
            throw new RuntimeException('Ongeldige template');
        }
        $file = $this->dir . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Template ontbreekt: $template");
        }
        $view = $this;
        extract($vars, EXTR_SKIP);
        ob_start();
        try {
            include $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }

    /** Render a partial from inside a template. */
    public function partial(string $template, array $vars = []): string
    {
        return $this->renderFile($template, $vars);
    }
}
