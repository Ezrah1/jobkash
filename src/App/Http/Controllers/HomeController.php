<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Request;
use App\Services\JobService;
use App\Services\CompanyService;
use App\Services\CategoryService;

/**
 * Home Controller
 * 
 * Handles the homepage and static pages like about, contact, etc.
 */
class HomeController extends Controller
{
    private JobService $jobService;
    private CompanyService $companyService;
    private CategoryService $categoryService;

    public function __construct()
    {
        parent::__construct();
        $this->jobService = app()->make(JobService::class);
        $this->companyService = app()->make(CompanyService::class);
        $this->categoryService = app()->make(CategoryService::class);
    }

    /**
     * Show homepage
     */
    public function index(): Response
    {
        try {
            // Get featured jobs
            $featuredJobs = $this->jobService->getFeatured(6);
            
            // Get job categories
            $categories = $this->categoryService->getActive();
            
            // Get recent jobs
            $recentJobs = $this->jobService->getRecent(8);
            
            // Get top companies
            $topCompanies = $this->companyService->getTopCompanies(6);

            $data = [
                'featuredJobs' => $featuredJobs,
                'categories' => $categories,
                'recentJobs' => $recentJobs,
                'topCompanies' => $topCompanies,
                'pageTitle' => 'Find Your Dream Job - Jobkash',
                'pageDescription' => 'Discover thousands of job opportunities from top companies. Post jobs, find candidates, and grow your career with Jobkash.',
                'pageKeywords' => 'jobs, careers, employment, job search, job board, hiring, recruitment',
            ];

            return $this->view('home.index', $data);
        } catch (\Exception $e) {
            // Log error
            error_log('Home page error: ' . $e->getMessage());
            
            // Return error page or fallback
            return $this->view('home.index', [
                'featuredJobs' => [],
                'categories' => [],
                'recentJobs' => [],
                'topCompanies' => [],
                'pageTitle' => 'Find Your Dream Job - Jobkash',
                'pageDescription' => 'Discover thousands of job opportunities from top companies.',
                'pageKeywords' => 'jobs, careers, employment, job search',
            ]);
        }
    }

    /**
     * Show about page
     */
    public function about(): Response
    {
        $data = [
            'pageTitle' => 'About Us - Jobkash',
            'pageDescription' => 'Learn about Jobkash, the leading job board platform connecting job seekers with employers.',
            'pageKeywords' => 'about jobkash, job board, employment platform, company information',
        ];

        return $this->view('home.about', $data);
    }

    /**
     * Show contact page
     */
    public function contact(): Response
    {
        $data = [
            'pageTitle' => 'Contact Us - Jobkash',
            'pageDescription' => 'Get in touch with Jobkash. We\'re here to help with your job search or hiring needs.',
            'pageKeywords' => 'contact jobkash, support, help, customer service',
        ];

        return $this->view('home.contact', $data);
    }

    /**
     * Handle contact form submission
     */
    public function contactSubmit(Request $request): Response
    {
        try {
            // Validate form data
            $rules = [
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255',
                'subject' => 'required|string|max:255',
                'message' => 'required|string|max:1000',
            ];

            $validated = $this->validate($request, $rules);

            // TODO: Send email notification
            // $this->mailService->sendContactForm($validated);

            // Log contact form submission
            error_log('Contact form submitted: ' . json_encode($validated));

            if ($this->expectsJson($request)) {
                return $this->json([
                    'message' => 'Thank you for your message. We will get back to you soon.',
                    'success' => true
                ]);
            }

            $this->flashSuccess('Thank you for your message. We will get back to you soon.');
            return $this->redirect('/contact');

        } catch (\Exception $e) {
            error_log('Contact form error: ' . $e->getMessage());

            if ($this->expectsJson($request)) {
                return $this->json([
                    'error' => 'There was an error sending your message. Please try again.',
                    'success' => false
                ], 500);
            }

            $this->flashError('There was an error sending your message. Please try again.');
            return $this->redirectBack();
        }
    }

    /**
     * Show privacy policy page
     */
    public function privacy(): Response
    {
        $data = [
            'pageTitle' => 'Privacy Policy - Jobkash',
            'pageDescription' => 'Read Jobkash\'s privacy policy to understand how we collect, use, and protect your personal information.',
            'pageKeywords' => 'privacy policy, data protection, personal information, jobkash privacy',
        ];

        return $this->view('home.privacy', $data);
    }

    /**
     * Show terms of service page
     */
    public function terms(): Response
    {
        $data = [
            'pageTitle' => 'Terms of Service - Jobkash',
            'pageDescription' => 'Read Jobkash\'s terms of service to understand the rules and guidelines for using our platform.',
            'pageKeywords' => 'terms of service, user agreement, jobkash terms, legal',
        ];

        return $this->view('home.terms', $data);
    }

    /**
     * Show sitemap
     */
    public function sitemap(): Response
    {
        try {
            // Get all public URLs
            $urls = [
                ['url' => '/', 'priority' => '1.0', 'changefreq' => 'daily'],
                ['url' => '/jobs', 'priority' => '0.9', 'changefreq' => 'daily'],
                ['url' => '/companies', 'priority' => '0.8', 'changefreq' => 'weekly'],
                ['url' => '/about', 'priority' => '0.5', 'changefreq' => 'monthly'],
                ['url' => '/contact', 'priority' => '0.5', 'changefreq' => 'monthly'],
            ];

            // Add job categories
            $categories = $this->categoryService->getActive();
            foreach ($categories as $category) {
                $urls[] = [
                    'url' => "/jobs/category/{$category['slug']}",
                    'priority' => '0.7',
                    'changefreq' => 'weekly'
                ];
            }

            // Add recent jobs
            $recentJobs = $this->jobService->getRecent(100);
            foreach ($recentJobs as $job) {
                $urls[] = [
                    'url' => "/jobs/{$job['id']}",
                    'priority' => '0.6',
                    'changefreq' => 'weekly'
                ];
            }

            $data = [
                'urls' => $urls,
                'lastmod' => date('Y-m-d'),
            ];

            $content = $this->view->render('sitemap.xml', $data);
            return new Response($content, 200, ['Content-Type' => 'application/xml']);

        } catch (\Exception $e) {
            error_log('Sitemap error: ' . $e->getMessage());
            return new Response('Sitemap temporarily unavailable', 500);
        }
    }
}
