<?php

namespace App\Services;

use App\Services\DatabaseService;

/**
 * Centralized Location Manager
 * Handles all location-related functionality including abbreviations, suggestions, and search patterns
 */
class LocationManager
{
    private $db;
    private $abbreviationMappings;
    private $nearbyLocationMappings;
    
    public function __construct(DatabaseService $db = null)
    {
        $this->db = $db ?? new DatabaseService();
        $this->initializeAbbreviationMappings();
        $this->initializeNearbyLocationMappings();
    }
    
    /**
     * Initialize abbreviation mappings
     */
    private function initializeAbbreviationMappings(): void
    {
        $this->abbreviationMappings = [
            // Major Cities
            'NY' => 'New York',
            'LA' => 'Los Angeles',
            'SF' => 'San Francisco',
            'DC' => 'Washington',
            
            // All US States
            'TX' => 'Texas',
            'CA' => 'California',
            'FL' => 'Florida',
            'IL' => 'Illinois',
            'PA' => 'Pennsylvania',
            'OH' => 'Ohio',
            'GA' => 'Georgia',
            'NC' => 'North Carolina',
            'MI' => 'Michigan',
            'NJ' => 'New Jersey',
            'VA' => 'Virginia',
            'WA' => 'Washington',
            'AZ' => 'Arizona',
            'MA' => 'Massachusetts',
            'TN' => 'Tennessee',
            'IN' => 'Indiana',
            'MO' => 'Missouri',
            'MD' => 'Maryland',
            'WI' => 'Wisconsin',
            'CO' => 'Colorado',
            'MN' => 'Minnesota',
            'SC' => 'South Carolina',
            'AL' => 'Alabama',
            'KY' => 'Kentucky',
            'OR' => 'Oregon',
            'OK' => 'Oklahoma',
            'CT' => 'Connecticut',
            'UT' => 'Utah',
            'IA' => 'Iowa',
            'NV' => 'Nevada',
            'AR' => 'Arkansas',
            'MS' => 'Mississippi',
            'KS' => 'Kansas',
            'NM' => 'New Mexico',
            'NE' => 'Nebraska',
            'WV' => 'West Virginia',
            'ID' => 'Idaho',
            'HI' => 'Hawaii',
            'NH' => 'New Hampshire',
            'ME' => 'Maine',
            'MT' => 'Montana',
            'RI' => 'Rhode Island',
            'DE' => 'Delaware',
            'SD' => 'South Dakota',
            'ND' => 'North Dakota',
            'AK' => 'Alaska',
            'VT' => 'Vermont',
            'WY' => 'Wyoming'
        ];
    }
    
    /**
     * Initialize nearby location mappings
     */
    private function initializeNearbyLocationMappings(): void
    {
        $this->nearbyLocationMappings = [
            'miami' => ['miami beach', 'hialeah', 'fort lauderdale', 'hollywood', 'pembroke pines'],
            'new york' => ['manhattan', 'brooklyn', 'queens', 'bronx', 'staten island', 'nyc'],
            'los angeles' => ['beverly hills', 'santa monica', 'hollywood', 'pasadena', 'burbank'],
            'chicago' => ['evanston', 'oak park', 'cicero', 'berwyn', 'elmhurst'],
            'houston' => ['katy', 'pearland', 'sugar land', 'cypress', 'spring'],
            'phoenix' => ['scottsdale', 'tempe', 'mesa', 'chandler', 'glendale'],
            'philadelphia' => ['camden', 'cherry hill', 'wilmington', 'trenton', 'reading'],
            'san antonio' => ['new braunfels', 'universal city', 'live oak', 'converse', 'windcrest'],
            'san diego' => ['chula vista', 'oceanside', 'escondido', 'carlsbad', 'el cajon'],
            'dallas' => ['fort worth', 'plano', 'garland', 'irving', 'mesquite'],
            'san jose' => ['santa clara', 'sunnyvale', 'mountain view', 'palo alto', 'cupertino'],
            'austin' => ['round rock', 'cedar park', 'pflugerville', 'leander', 'georgetown'],
            'jacksonville' => ['orange park', 'atlantic beach', 'neptune beach', 'ponte vedra beach'],
            'fort worth' => ['arlington', 'euless', 'bedford', 'grapevine', 'keller'],
            'columbus' => ['dublin', 'westerville', 'grove city', 'upper arlington', 'reynoldsburg'],
            'charlotte' => ['concord', 'gastonia', 'huntersville', 'matthews', 'mint hill'],
            'san francisco' => ['oakland', 'berkeley', 'san mateo', 'redwood city', 'pacific'],
            'indianapolis' => ['carmel', 'fishers', 'noblesville', 'greenwood', 'avon'],
            'seattle' => ['bellevue', 'redmond', 'kirkland', 'renton', 'kent'],
            'denver' => ['aurora', 'lakewood', 'thornton', 'westminster', 'arvada'],
            'washington' => ['arlington', 'alexandria', 'bethesda', 'silver spring', 'rockville'],
            'boston' => ['cambridge', 'somerville', 'brookline', 'newton', 'quincy'],
            'el paso' => ['las cruces', 'santa teresa', 'anthony', 'horizon city'],
            'nashville' => ['franklin', 'murfreesboro', 'brentwood', 'hendersonville', 'clarksville'],
            'detroit' => ['warren', 'sterling heights', 'troy', 'farmington hills', 'livonia'],
            'oklahoma city' => ['norman', 'edmond', 'broken arrow', 'tulsa', 'moore'],
            'portland' => ['vancouver', 'gresham', 'hillsboro', 'beaverton', 'tigard'],
            'las vegas' => ['henderson', 'north las vegas', 'boulder city', 'mesquite'],
            'memphis' => ['bartlett', 'collierville', 'germantown', 'cordova', 'olive branch'],
            'louisville' => ['jeffersontown', 'shively', 'st. matthews', 'lyndon', 'anchorage'],
            'baltimore' => ['towson', 'catonsville', 'dundalk', 'essex', 'woodlawn']
        ];
    }
    
    /**
     * Expand location abbreviation to full name
     */
    public function expandLocationAbbreviation(string $location): string
    {
        $locationUpper = strtoupper(trim($location));
        return $this->abbreviationMappings[$locationUpper] ?? $location;
    }
    
    /**
     * Get location suggestions with abbreviation support
     */
    public function getLocationSuggestions(string $query, int $limit = 10): array
    {
        $suggestions = [];
        
        try {
            // Get location-specific suggestions from database
            $locations = $this->db->query("
                SELECT DISTINCT location 
                FROM jobs 
                WHERE status = 'active' AND location LIKE ? 
                ORDER BY location 
                LIMIT ?
            ", ["%{$query}%", $limit]);
            $suggestions = array_column($locations, 'location');
            
            // Add common locations with abbreviation support
            if (count($suggestions) < $limit) {
                $commonLocations = [
                    'New York, NY', 'Los Angeles, CA', 'Chicago, IL', 'Houston, TX', 'Phoenix, AZ',
                    'Philadelphia, PA', 'San Antonio, TX', 'San Diego, CA', 'Dallas, TX', 'San Jose, CA',
                    'Austin, TX', 'Jacksonville, FL', 'Fort Worth, TX', 'Columbus, OH', 'Charlotte, NC',
                    'San Francisco, CA', 'Indianapolis, IN', 'Seattle, WA', 'Denver, CO', 'Washington, DC',
                    'Boston, MA', 'El Paso, TX', 'Nashville, TN', 'Detroit, MI', 'Oklahoma City, OK',
                    'Portland, OR', 'Las Vegas, NV', 'Memphis, TN', 'Louisville, KY', 'Baltimore, MD',
                    'Milwaukee, WI', 'Albuquerque, NM', 'Tucson, AZ', 'Fresno, CA', 'Sacramento, CA',
                    'Remote', 'Work from Home', 'Hybrid', 'On-site'
                ];
                
                // Check for abbreviation matches first
                $queryUpper = strtoupper($query);
                if (isset($this->abbreviationMappings[$queryUpper])) {
                    $suggestions[] = $this->abbreviationMappings[$queryUpper];
                }
                
                // Add other location matches
                foreach ($commonLocations as $location) {
                    if (stripos($location, $query) !== false && !in_array($location, $suggestions)) {
                        $suggestions[] = $location;
                        if (count($suggestions) >= $limit) break;
                    }
                }
            }
            
        } catch (\Exception $e) {
            error_log("Location suggestions error: " . $e->getMessage());
        }
        
        return $suggestions;
    }
    
    /**
     * Get location search patterns for database queries
     */
    public function getLocationSearchPatterns(string $location): array
    {
        $patterns = [];
        
        // Original location patterns
        $patterns[] = $location; // Exact match
        $patterns[] = "%{$location}%"; // Contains
        $patterns[] = "%, {$location}%"; // Comma prefix
        $patterns[] = "%, {$location}"; // Comma suffix
        
        // Expanded location patterns
        $expandedLocation = $this->expandLocationAbbreviation($location);
        if ($expandedLocation !== $location) {
            $patterns[] = "%{$expandedLocation}%"; // Expanded contains
            $patterns[] = "%, {$expandedLocation}%"; // Expanded comma prefix
        }
        
        return array_unique($patterns);
    }
    
    /**
     * Get location variations for WhatJobs API
     */
    public function getLocationVariations(string $location): array
    {
        $variations = [];
        
        // Add original location
        if (!empty($location)) {
            $variations[] = $location;
        }
        
        // Add expanded location
        $expandedLocation = $this->expandLocationAbbreviation($location);
        if ($expandedLocation !== $location && !empty($expandedLocation)) {
            $variations[] = $expandedLocation;
        }
        
        return array_unique($variations);
    }
    
    /**
     * Get nearby locations for fuzzy matching
     */
    public function getNearbyLocations(string $location): array
    {
        $location = strtolower(trim($location));
        return $this->nearbyLocationMappings[$location] ?? [];
    }
    
    /**
     * Validate location format
     */
    public function validateLocation(string $location): bool
    {
        // Basic validation - not empty and reasonable length
        $location = trim($location);
        return !empty($location) && strlen($location) <= 100;
    }
    
    /**
     * Normalize location format
     */
    public function normalizeLocation(string $location): string
    {
        $location = trim($location);
        
        // Convert to title case for consistency
        $location = ucwords(strtolower($location));
        
        // Handle special cases
        $specialCases = [
            'nyc' => 'New York, NY',
            'la' => 'Los Angeles, CA',
            'sf' => 'San Francisco, CA',
            'dc' => 'Washington, DC'
        ];
        
        $locationLower = strtolower($location);
        if (isset($specialCases[$locationLower])) {
            return $specialCases[$locationLower];
        }
        
        return $location;
    }
    
    /**
     * Get all supported abbreviations
     */
    public function getAllAbbreviations(): array
    {
        return $this->abbreviationMappings;
    }
    
    /**
     * Check if a string is a location abbreviation
     */
    public function isAbbreviation(string $location): bool
    {
        $locationUpper = strtoupper(trim($location));
        return isset($this->abbreviationMappings[$locationUpper]);
    }
    
    /**
     * Get location statistics
     */
    public function getLocationStats(): array
    {
        try {
            $stats = $this->db->query("
                SELECT 
                    COUNT(DISTINCT location) as total_locations,
                    COUNT(*) as total_jobs
                FROM jobs 
                WHERE status = 'active' AND location IS NOT NULL AND location != ''
            ");
            
            return $stats[0] ?? ['total_locations' => 0, 'total_jobs' => 0];
            
        } catch (\Exception $e) {
            error_log("Location stats error: " . $e->getMessage());
            return ['total_locations' => 0, 'total_jobs' => 0];
        }
    }
}
