<?php

declare(strict_types=1);

namespace App\Shared\Http;

use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Config\AppConfig;
use App\Shared\Security\CsrfTokenManager;
use RuntimeException;

final readonly class TemplateRenderer
{
    public function __construct(
        private AppConfig $config,
        private UrlGenerator $url,
        private CsrfTokenManager $csrf,
    ) {
    }

    public function render(
        string $template,
        array $data = [],
        ?AuthenticatedUser $currentUser = null,
        ?string $flashSuccess = null,
        ?string $flashError = null,
        ?string $pageTitle = null,
    ): string {
        $content = $this->renderPartial($template, $data);

        return $this->renderPartial('layout', [
            'appName' => $this->config->appName,
            'pageTitle' => $pageTitle ?? $this->config->appName,
            'currentUser' => $currentUser,
            'flashSuccess' => $flashSuccess,
            'flashError' => $flashError,
            'content' => $content,
        ]);
    }

    public function renderPartial(string $template, array $data = []): string
    {
        $fullPath = $this->config->templatesPath . '/' . ltrim($template, '/') . '.php';
        $realBase = realpath($this->config->templatesPath);
        $realTarget = realpath($fullPath);

        if ($realBase === false || $realTarget === false || !str_starts_with($realTarget, $realBase . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException(sprintf('Template not found: %s', $template));
        }

        $e = static fn (string|int|float|null $val): string => HtmlEscaper::escape($val);
        $url = fn (string $path): string => $this->url->to($path);
        $csrfField = fn (): string => '<input type="hidden" name="_csrf" value="' . HtmlEscaper::escape($this->csrf->token()) . '">';

        extract($data, EXTR_SKIP);

        ob_start();
        require $realTarget;
        $output = ob_get_clean();

        return is_string($output) ? $output : '';
    }
}