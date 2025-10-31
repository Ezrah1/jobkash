<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Http\Response;
use App\Exceptions\HttpException;
use App\Exceptions\ValidationException;

/**
 * Exception Handler
 * 
 * Handles application exceptions and converts them to appropriate responses.
 */
class Handler
{
    private bool $debug;

    public function __construct()
    {
        $this->debug = (bool) ($_ENV['APP_DEBUG'] ?? false);
    }

    /**
     * Handle an exception
     */
    public function handle(Throwable $e): void
    {
        if ($e instanceof HttpException) {
            $this->handleHttpException($e);
        } elseif ($e instanceof ValidationException) {
            $this->handleValidationException($e);
        } else {
            $this->handleGenericException($e);
        }
    }

    /**
     * Handle HTTP exceptions
     */
    private function handleHttpException(HttpException $e): void
    {
        $statusCode = $e->getStatusCode();
        $message = $e->getMessage();

        if ($this->isJsonRequest()) {
            $response = new Response([
                'error' => $message,
                'status' => $statusCode
            ], $statusCode, ['Content-Type' => 'application/json']);
        } else {
            $content = $this->getErrorPage($statusCode, $message);
            $response = new Response($content, $statusCode);
        }

        $response->send();
    }

    /**
     * Handle validation exceptions
     */
    private function handleValidationException(ValidationException $e): void
    {
        $errors = $e->getErrors();

        if ($this->isJsonRequest()) {
            $response = new Response([
                'error' => 'Validation failed',
                'errors' => $errors,
                'status' => 422
            ], 422, ['Content-Type' => 'application/json']);
        } else {
            // For web requests, redirect back with errors
            $this->redirectBackWithErrors($errors);
        }

        if (isset($response)) {
            $response->send();
        }
    }

    /**
     * Handle generic exceptions
     */
    private function handleGenericException(Throwable $e): void
    {
        // Log the exception
        error_log('Unhandled exception: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

        $statusCode = 500;
        $message = 'Internal Server Error';

        if ($this->debug) {
            $message = $e->getMessage();
        }

        if ($this->isJsonRequest()) {
            $response = new Response([
                'error' => $message,
                'status' => $statusCode
            ], $statusCode, ['Content-Type' => 'application/json']);
        } else {
            $content = $this->getErrorPage($statusCode, $message);
            $response = new Response($content, $statusCode);
        }

        $response->send();
    }

    /**
     * Check if request expects JSON
     */
    private function isJsonRequest(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        return strpos($accept, 'application/json') !== false || 
               ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
    }

    /**
     * Get error page content
     */
    private function getErrorPage(int $statusCode, string $message): string
    {
        $errorPages = [
            404 => 'Page Not Found',
            403 => 'Forbidden',
            500 => 'Internal Server Error',
        ];

        $title = $errorPages[$statusCode] ?? 'Error';
        $description = $this->debug ? $message : 'Something went wrong. Please try again later.';

        return "<!DOCTYPE html>
        <html lang=\"en\">
        <head>
            <meta charset=\"UTF-8\">
            <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">
            <title>{$statusCode} - {$title}</title>
            <style>
                body {
                    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                    margin: 0;
                    padding: 0;
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    min-height: 100vh;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }
                .error-container {
                    text-align: center;
                    background: white;
                    padding: 3rem;
                    border-radius: 10px;
                    box-shadow: 0 20px 40px rgba(0,0,0,0.1);
                    max-width: 500px;
                    width: 90%;
                }
                .error-code {
                    font-size: 6rem;
                    font-weight: bold;
                    color: #667eea;
                    margin: 0;
                    line-height: 1;
                }
                .error-title {
                    font-size: 1.5rem;
                    color: #333;
                    margin: 1rem 0;
                }
                .error-description {
                    color: #666;
                    margin: 1rem 0 2rem;
                    line-height: 1.6;
                }
                .btn {
                    display: inline-block;
                    padding: 12px 24px;
                    background: #667eea;
                    color: white;
                    text-decoration: none;
                    border-radius: 5px;
                    transition: background 0.3s;
                }
                .btn:hover {
                    background: #5a6fd8;
                }
            </style>
        </head>
        <body>
            <div class=\"error-container\">
                <h1 class=\"error-code\">{$statusCode}</h1>
                <h2 class=\"error-title\">{$title}</h2>
                <p class=\"error-description\">{$description}</p>
                <a href=\"/\" class=\"btn\">Go Home</a>
            </div>
        </body>
        </html>";
    }

    /**
     * Redirect back with validation errors
     */
    private function redirectBackWithErrors(array $errors): void
    {
        // Store errors in session
        $_SESSION['validation_errors'] = $errors;
        
        // Redirect back
        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        header("Location: {$referer}");
        exit;
    }
}
