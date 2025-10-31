<?php

namespace App\Http\Controllers;

use App\Services\DatabaseService;
use App\Services\SearchManager;
use App\Services\ConfigurationManager;

class SearchController
{
    private $db;
    private $config;
    private $searchManager;

    public function __construct()
    {
        $this->db = new DatabaseService();
        $this->config = new ConfigurationManager($this->db);
        $this->searchManager = new SearchManager($this->db);
    }

    /**
     * Handle quick search requests
     */
    public function quickSearch()
    {
        $query = $_GET['q'] ?? '';
        $limit = min((int)($_GET['limit'] ?? 10), 50); // Max 50 results

        if (empty(trim($query))) {
            return $this->jsonResponse(['results' => [], 'query' => $query]);
        }

        // Use centralized search manager
        $filters = ['q' => $query];
        $searchResults = $this->searchManager->searchJobs($filters, 1, $limit);
        
        // Format results for quick search display
        $results = [];
        foreach ($searchResults['jobs'] as $job) {
            $results[] = [
                'id' => $job['id'],
                'type' => 'job',
                'title' => $job['title'],
                'description' => $job['company_name'] ?? 'Company not specified',
                'location' => $job['location'],
                'salary' => !empty($job['salary_min']) ? '$' . number_format($job['salary_min']) . '+': null,
                'url' => '/jobs/' . $job['id']
            ];
        }
        
        return $this->jsonResponse([
            'results' => $results,
            'query' => $query,
            'total' => count($results)
        ]);
    }

    /**
     * Handle job search requests
     */
    public function searchJobs()
    {
        $query = $_GET['q'] ?? '';
        $filters = [
            'q' => $query,
            'category' => $_GET['category'] ?? '',
            'location' => $_GET['location'] ?? '',
            'salary_min' => $_GET['salary_min'] ?? '',
            'job_type' => $_GET['job_type'] ?? ''
        ];
        $limit = min((int)($_GET['limit'] ?? 20), 100);
        $page = (int)($_GET['page'] ?? 1);

        $searchResults = $this->searchManager->searchJobs($filters, $page, $limit);
        
        return $this->jsonResponse([
            'jobs' => $searchResults['jobs'],
            'query' => $query,
            'filters' => $filters,
            'total' => $searchResults['total'],
            'page' => $page,
            'total_pages' => $searchResults['total_pages']
        ]);
    }

    /**
     * Handle search suggestions
     */
    public function getSuggestions()
    {
        $query = $_GET['q'] ?? '';
        $type = $_GET['type'] ?? 'keyword'; // 'keyword' or 'location'
        $limit = min((int)($_GET['limit'] ?? 5), 20);

        if (strlen(trim($query)) < 3) {
            return $this->jsonResponse(['suggestions' => []]);
        }

        $suggestions = $this->searchManager->getSearchSuggestions($query, $limit, $type);
        
        return $this->jsonResponse([
            'suggestions' => $suggestions,
            'query' => $query,
            'type' => $type
        ]);
    }

    /**
     * Get search statistics
     */
    public function getStats()
    {
        // Get basic search stats from database
        $totalJobs = $this->db->query("SELECT COUNT(*) as count FROM jobs WHERE status = 'active'")[0]['count'] ?? 0;
        $totalCompanies = $this->db->query("SELECT COUNT(*) as count FROM companies")[0]['count'] ?? 0;
        
        return $this->jsonResponse([
            'stats' => [
                'total_jobs' => $totalJobs,
                'total_companies' => $totalCompanies,
                'last_updated' => date('Y-m-d H:i:s')
            ]
        ]);
    }

    /**
     * Handle advanced search form
     */
    public function advancedSearch()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['error' => 'Method not allowed'], 405);
        }

        $data = json_decode(file_get_contents('php://input'), true);
        
        $query = $data['query'] ?? '';
        $filters = $data['filters'] ?? [];
        $filters['q'] = $query; // Add query to filters
        $limit = min((int)($data['limit'] ?? 20), 100);
        $page = (int)($data['page'] ?? 1);

        $searchResults = $this->searchManager->searchJobs($filters, $page, $limit);
        
        return $this->jsonResponse([
            'jobs' => $searchResults['jobs'],
            'query' => $query,
            'filters' => $filters,
            'total' => $searchResults['total'],
            'page' => $page,
            'total_pages' => $searchResults['total_pages']
        ]);
    }

    /**
     * Send JSON response
     */
    private function jsonResponse($data, $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
