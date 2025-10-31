<?php

declare(strict_types=1);

namespace App\Services;

/**
 * View Service
 * 
 * Handles view rendering with template engine support.
 * For now, implements a simple PHP-based template system.
 */
class ViewService
{
    private string $viewPath;
    private array $sharedData = [];

    public function __construct()
    {
        $this->viewPath = APP_ROOT . '/resources/views';
    }

    /**
     * Render a view
     */
    public function render(string $view, array $data = []): string
    {
        $viewFile = $this->getViewFile($view);
        
        if (!file_exists($viewFile)) {
            throw new \Exception("View {$view} not found");
        }

        // Merge shared data with view data
        $data = array_merge($this->sharedData, $data);

        // Extract data to variables
        extract($data);

        // Start output buffering
        ob_start();

        // Include the view file
        include $viewFile;

        // Get the content
        $content = ob_get_clean();

        return $content;
    }

    /**
     * Share data with all views
     */
    public function share(string $key, $value): void
    {
        $this->sharedData[$key] = $value;
    }

    /**
     * Share multiple data with all views
     */
    public function shareData(array $data): void
    {
        $this->sharedData = array_merge($this->sharedData, $data);
    }

    /**
     * Get view file path
     */
    private function getViewFile(string $view): string
    {
        $view = str_replace('.', '/', $view);
        return $this->viewPath . '/' . $view . '.php';
    }

    /**
     * Check if view exists
     */
    public function exists(string $view): bool
    {
        $viewFile = $this->getViewFile($view);
        return file_exists($viewFile);
    }

    /**
     * Get shared data
     */
    public function getSharedData(): array
    {
        return $this->sharedData;
    }

    /**
     * Clear shared data
     */
    public function clearSharedData(): void
    {
        $this->sharedData = [];
    }
}
