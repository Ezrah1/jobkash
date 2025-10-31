<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Services\ViewService;
use App\Services\ValidationService;

/**
 * Base Controller Class
 * 
 * Provides common functionality for all controllers
 * including view rendering, validation, and response helpers.
 */
abstract class Controller
{
    protected ViewService $view;
    protected ValidationService $validator;

    public function __construct()
    {
        $this->view = app()->make(ViewService::class);
        $this->validator = app()->make(ValidationService::class);
    }

    /**
     * Render a view
     */
    protected function view(string $view, array $data = []): Response
    {
        $content = $this->view->render($view, $data);
        return new Response($content);
    }

    /**
     * Return JSON response
     */
    protected function json($data, int $statusCode = 200): Response
    {
        return Response::json($data, $statusCode);
    }

    /**
     * Return redirect response
     */
    protected function redirect(string $url, int $statusCode = 302): Response
    {
        return Response::redirect($url, $statusCode);
    }

    /**
     * Return redirect back
     */
    protected function redirectBack(): Response
    {
        $url = $_SERVER['HTTP_REFERER'] ?? '/';
        return $this->redirect($url);
    }

    /**
     * Validate request data
     */
    protected function validate(Request $request, array $rules): array
    {
        return $this->validator->validate($request->all(), $rules);
    }

    /**
     * Get authenticated user
     */
    protected function user(): ?array
    {
        return session('user');
    }

    /**
     * Check if user is authenticated
     */
    protected function isAuthenticated(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Check if user has specific role
     */
    protected function hasRole(string $role): bool
    {
        $user = $this->user();
        return $user && $user['role'] === $role;
    }

    /**
     * Check if user is admin
     */
    protected function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Check if user is employer
     */
    protected function isEmployer(): bool
    {
        return $this->hasRole('employer');
    }

    /**
     * Check if user is job seeker
     */
    protected function isJobSeeker(): bool
    {
        return $this->hasRole('job_seeker');
    }

    /**
     * Flash message to session
     */
    protected function flash(string $key, $value): void
    {
        session()->flash($key, $value);
    }

    /**
     * Flash success message
     */
    protected function flashSuccess(string $message): void
    {
        $this->flash('success', $message);
    }

    /**
     * Flash error message
     */
    protected function flashError(string $message): void
    {
        $this->flash('error', $message);
    }

    /**
     * Flash warning message
     */
    protected function flashWarning(string $message): void
    {
        $this->flash('warning', $message);
    }

    /**
     * Flash info message
     */
    protected function flashInfo(string $message): void
    {
        $this->flash('info', $message);
    }

    /**
     * Get flash message
     */
    protected function getFlash(string $key, $default = null)
    {
        return session()->getFlash($key, $default);
    }

    /**
     * Check if request is AJAX
     */
    protected function isAjax(Request $request): bool
    {
        return $request->isAjax();
    }

    /**
     * Check if request expects JSON
     */
    protected function expectsJson(Request $request): bool
    {
        return $request->expectsJson();
    }

    /**
     * Return error response
     */
    protected function error(string $message, int $statusCode = 400): Response
    {
        if ($this->expectsJson(request())) {
            return $this->json(['error' => $message], $statusCode);
        }

        $this->flashError($message);
        return $this->redirectBack();
    }

    /**
     * Return success response
     */
    protected function success(string $message, $data = null, int $statusCode = 200): Response
    {
        if ($this->expectsJson(request())) {
            $response = ['message' => $message];
            if ($data !== null) {
                $response['data'] = $data;
            }
            return $this->json($response, $statusCode);
        }

        $this->flashSuccess($message);
        return $this->redirectBack();
    }

    /**
     * Get current request (helper method)
     */
    protected function request(): Request
    {
        return app()->make(Request::class);
    }

    /**
     * Get application instance (helper method)
     */
    protected function app()
    {
        return app();
    }
}
