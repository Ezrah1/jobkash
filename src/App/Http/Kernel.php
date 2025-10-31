<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Http\Middleware\CorsMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Http\Middleware\RateLimitMiddleware;
use App\Http\Middleware\SessionMiddleware;
use App\Http\Middleware\CsrfMiddleware;
use App\Http\Middleware\AuthMiddleware;
use App\Exceptions\HttpException;

/**
 * HTTP Kernel
 * 
 * Handles HTTP requests and responses, applies middleware,
 * and routes requests to appropriate controllers.
 */
class Kernel
{
    private array $middleware = [
        CorsMiddleware::class,
        SecurityHeadersMiddleware::class,
        RateLimitMiddleware::class,
        SessionMiddleware::class,
        CsrfMiddleware::class,
    ];

    private array $routeMiddleware = [
        'auth' => AuthMiddleware::class,
    ];

    private Router $router;
    private Request $request;

    public function __construct()
    {
        $this->router = new Router();
        $this->request = Request::createFromGlobals();
        $this->registerRoutes();
    }

    /**
     * Handle the incoming request
     */
    public function handle(): Response
    {
        try {
            // Apply global middleware
            $response = $this->applyMiddleware($this->request);

            // If middleware returned a response, return it
            if ($response instanceof Response) {
                return $response;
            }

            // Route the request
            $response = $this->router->dispatch($this->request);

            return $response;
        } catch (HttpException $e) {
            return $this->handleHttpException($e);
        } catch (\Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Apply middleware to the request
     */
    private function applyMiddleware(Request $request): ?Response
    {
        $middleware = $this->middleware;
        $index = 0;

        $next = function (Request $request) use (&$middleware, &$index, &$next): Response {
            if ($index >= count($middleware)) {
                // No more middleware, continue to routing
                throw new \Exception('Continue to routing');
            }

            $middlewareClass = $middleware[$index++];
            $middlewareInstance = new $middlewareClass();

            return $middlewareInstance->handle($request, $next);
        };

        try {
            return $next($request);
        } catch (\Exception $e) {
            if ($e->getMessage() === 'Continue to routing') {
                return null;
            }
            throw $e;
        }
    }

    /**
     * Register application routes
     */
    private function registerRoutes(): void
    {
        // Web routes
        $this->router->group(['middleware' => ['web']], function (Router $router) {
            // Home routes
            $router->get('/', 'HomeController@index');
            $router->get('/about', 'HomeController@about');
            $router->get('/contact', 'HomeController@contact');
            $router->post('/contact', 'HomeController@contactSubmit');

            // Authentication routes
            $router->group(['prefix' => 'auth', 'middleware' => ['guest']], function (Router $router) {
                $router->get('/login', 'AuthController@showLogin');
                $router->post('/login', 'AuthController@login');
                $router->get('/register', 'AuthController@showRegister');
                $router->post('/register', 'AuthController@register');
                $router->get('/forgot-password', 'AuthController@showForgotPassword');
                $router->post('/forgot-password', 'AuthController@forgotPassword');
                $router->get('/reset-password/{token}', 'AuthController@showResetPassword');
                $router->post('/reset-password', 'AuthController@resetPassword');
            });

            $router->post('/logout', 'AuthController@logout')->middleware('auth');

            // Job routes
            $router->get('/jobs', 'JobController@index');
            $router->get('/jobs/search', 'JobController@search');
            $router->get('/jobs/{id}', 'JobController@show');
            $router->get('/jobs/category/{slug}', 'JobController@category');
            $router->get('/jobs/company/{slug}', 'JobController@company');

            // Company routes
            $router->get('/companies', 'CompanyController@index');
            $router->get('/companies/{slug}', 'CompanyController@show');

            // User dashboard routes
            $router->group(['prefix' => 'dashboard', 'middleware' => ['auth']], function (Router $router) {
                $router->get('/', 'DashboardController@index');
                $router->get('/profile', 'ProfileController@show');
                $router->put('/profile', 'ProfileController@update');
                $router->get('/applications', 'ApplicationController@index');
                $router->get('/saved-jobs', 'SavedJobController@index');
                $router->post('/saved-jobs/{jobId}', 'SavedJobController@store');
                $router->delete('/saved-jobs/{jobId}', 'SavedJobController@destroy');
            });

            // Job Seeker routes
            $router->group(['prefix' => 'jobseeker', 'middleware' => ['auth', 'jobseeker']], function (Router $router) {
                $router->get('/dashboard', 'JobSeekerController@dashboard');
                $router->post('/jobs/{jobId}/apply', 'ApplicationController@store');
                $router->get('/applications/{id}', 'ApplicationController@show');
                $router->put('/applications/{id}', 'ApplicationController@update');
                $router->delete('/applications/{id}', 'ApplicationController@destroy');
                $router->get('/job-alerts', 'JobAlertController@index');
                $router->post('/job-alerts', 'JobAlertController@store');
                $router->put('/job-alerts/{id}', 'JobAlertController@update');
                $router->delete('/job-alerts/{id}', 'JobAlertController@destroy');
            });

            // Employer routes
            $router->group(['prefix' => 'employer', 'middleware' => ['auth', 'employer']], function (Router $router) {
                $router->get('/dashboard', 'EmployerController@dashboard');
                $router->get('/jobs', 'EmployerController@jobs');
                $router->get('/jobs/create', 'EmployerController@createJob');
                $router->post('/jobs', 'EmployerController@storeJob');
                $router->get('/jobs/{id}/edit', 'EmployerController@editJob');
                $router->put('/jobs/{id}', 'EmployerController@updateJob');
                $router->delete('/jobs/{id}', 'EmployerController@destroyJob');
                $router->get('/applications', 'EmployerController@applications');
                $router->get('/applications/{id}', 'EmployerController@showApplication');
                $router->put('/applications/{id}/status', 'EmployerController@updateApplicationStatus');
                $router->get('/company/profile', 'EmployerController@companyProfile');
                $router->put('/company/profile', 'EmployerController@updateCompanyProfile');
            });

            // Admin routes
            $router->group(['prefix' => 'admin', 'middleware' => ['auth', 'admin']], function (Router $router) {
                $router->get('/dashboard', 'AdminController@dashboard');
                $router->get('/users', 'AdminController@users');
                $router->get('/companies', 'AdminController@companies');
                $router->get('/jobs', 'AdminController@jobs');
                $router->get('/applications', 'AdminController@applications');
                $router->get('/analytics', 'AdminController@analytics');
                $router->get('/settings', 'AdminController@settings');
                $router->put('/settings', 'AdminController@updateSettings');
            });
        });

        // API routes
        $this->router->group(['prefix' => 'api/v1', 'middleware' => ['api']], function (Router $router) {
            $router->get('/jobs', 'Api\JobController@index');
            $router->get('/jobs/{id}', 'Api\JobController@show');
            $router->get('/companies', 'Api\CompanyController@index');
            $router->get('/companies/{id}', 'Api\CompanyController@show');
            $router->get('/categories', 'Api\CategoryController@index');
        });
    }

    /**
     * Handle HTTP exceptions
     */
    private function handleHttpException(HttpException $e): Response
    {
        $statusCode = $e->getStatusCode();
        $message = $e->getMessage();

        if ($this->request->expectsJson()) {
            return new Response([
                'error' => $message,
                'status' => $statusCode
            ], $statusCode, ['Content-Type' => 'application/json']);
        }

        // Return appropriate error page
        $view = $this->getErrorView($statusCode);
        return new Response($view, $statusCode);
    }

    /**
     * Handle general exceptions
     */
    private function handleException(\Exception $e): Response
    {
        $statusCode = 500;
        $message = 'Internal Server Error';

        if (app()->isDebug()) {
            $message = $e->getMessage();
        }

        if ($this->request->expectsJson()) {
            return new Response([
                'error' => $message,
                'status' => $statusCode
            ], $statusCode, ['Content-Type' => 'application/json']);
        }

        $view = $this->getErrorView($statusCode);
        return new Response($view, $statusCode);
    }

    /**
     * Get error view for status code
     */
    private function getErrorView(int $statusCode): string
    {
        $errorViews = [
            404 => 'errors.404',
            403 => 'errors.403',
            500 => 'errors.500',
        ];

        $view = $errorViews[$statusCode] ?? 'errors.500';
        
        // For now, return a simple HTML error page
        return "<!DOCTYPE html>
        <html>
        <head>
            <title>Error {$statusCode}</title>
            <style>
                body { font-family: Arial, sans-serif; text-align: center; padding: 50px; }
                h1 { color: #e74c3c; }
            </style>
        </head>
        <body>
            <h1>Error {$statusCode}</h1>
            <p>Something went wrong. Please try again later.</p>
        </body>
        </html>";
    }
}
