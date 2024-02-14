<?php

declare(strict_types=1);

namespace App\Presentation\Web\Controller;

use App\Application\Auth\SessionAuthService;
use App\Domain\User\User;

/**
 * Base controller for web (HTML) responses.
 * Provides common functionality for rendering views and handling sessions.
 */
abstract class BaseWebController
{
    public function __construct(
        protected readonly SessionAuthService $sessionAuth,
    ) {
    }

    /**
     * Render a PHP view template.
     *
     * @param string $viewName Name of the view file (without .php extension)
     * @param array<string, mixed> $data Data to pass to the view
     */
    protected function render(string $viewName, array $data = []): void
    {
        $viewPath = __DIR__ . '/../Views/' . $viewName . '.php';
        if (!file_exists($viewPath)) {
            throw new \RuntimeException("View not found: {$viewName}");
        }

        // Render view content
        $content = $this->renderView($viewPath, $data);
        
        // Extract data for layout (including $content and $user for navigation)
        extract($data);
        $content = $content; // Make sure $content is available
        $user = $data['user'] ?? null; // Make sure $user is available for navigation
        
        // Include the layout wrapper
        include __DIR__ . '/../Views/layout.php';
    }

    /**
     * Render view content only (without layout).
     */
    protected function renderView(string $viewPath, array $data = []): string
    {
        extract($data);
        ob_start();
        include $viewPath;
        return ob_get_clean();
    }

    /**
     * Get authenticated user or null.
     */
    protected function getCurrentUser(): ?User
    {
        return $this->sessionAuth->getCurrentUser();
    }

    /**
     * Require authentication, redirect if not authenticated.
     */
    protected function requireAuth(): User
    {
        return $this->sessionAuth->requireAuth();
    }

    /**
     * Redirect to a URL.
     */
    protected function redirect(string $url): void
    {
        header("Location: {$url}");
        exit;
    }
}

