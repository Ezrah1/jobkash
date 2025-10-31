<?php 
// Set current page for header highlighting
$currentPage = 'about';
include __DIR__ . '/components/standard-header.php'; 
?>
    
    <!-- Main Content -->
    <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="text-center mb-12">
            <h1 class="text-4xl font-bold text-gray-900 mb-4">About Jobkash</h1>
            <p class="text-xl text-gray-600">Connecting talent with opportunity</p>
        </div>
        
        <div class="prose prose-lg max-w-none">
            <p class="text-gray-700 mb-6">
                Jobkash is a modern job board platform designed to connect job seekers with employers in an efficient and user-friendly way. Our mission is to simplify the job search process and help companies find the right talent.
            </p>
            
            <h2 class="text-2xl font-bold text-gray-900 mb-4">Our Mission</h2>
            <p class="text-gray-700 mb-6">
                We believe that finding the right job or the right candidate should be straightforward and accessible to everyone. Jobkash provides the tools and platform to make this happen.
            </p>
            
            <h2 class="text-2xl font-bold text-gray-900 mb-4">Features</h2>
            <ul class="list-disc list-inside text-gray-700 mb-6">
                <li>Advanced job search and filtering</li>
                <li>Company profiles and reviews</li>
                <li>Job alerts and notifications</li>
                <li>Application tracking</li>
                <li>Resume builder and management</li>
            </ul>
        </div>
    </main>

<?php include __DIR__ . '/components/footer.php'; ?>
