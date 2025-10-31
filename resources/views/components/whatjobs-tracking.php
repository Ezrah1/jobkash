<!-- WhatJobs Tracking Script -->
<script>
// WhatJobs Click Tracking Function
function pnpClick(element, jobId, publisherId) {
    // Track the click for WhatJobs
    if (typeof gtag !== 'undefined') {
        gtag('event', 'click', {
            'event_category': 'WhatJobs',
            'event_label': 'Job Click',
            'value': jobId
        });
    }
    
    // Send tracking data to our backend
    fetch('/api/track/whatjobs-click', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            job_id: jobId,
            publisher_id: publisherId,
            url: element.href,
            timestamp: new Date().toISOString()
        })
    }).catch(error => {
        console.log('WhatJobs tracking error:', error);
    });
    
    // Open the job URL
    window.open(element.href, '_blank');
}

// Enhanced job link wrapper for WhatJobs jobs
function wrapWhatJobsLink(url, jobId, publisherId, text) {
    return `<a href="${url}" 
                onmousedown="pnpClick(this, '${jobId}', '${publisherId}')" 
                class="text-blue-600 hover:text-blue-800 underline"
                target="_blank"
                rel="noopener noreferrer">
                ${text}
            </a>`;
}

// Auto-wrap WhatJobs links in search results
document.addEventListener('DOMContentLoaded', function() {
    // Find all WhatJobs job links and wrap them
    const whatJobsLinks = document.querySelectorAll('[data-source="whatjobs"]');
    whatJobsLinks.forEach(link => {
        const jobId = link.getAttribute('data-job-id');
        const publisherId = link.getAttribute('data-publisher-id');
        const originalHref = link.href;
        const originalText = link.textContent;
        
        if (jobId && publisherId) {
            link.setAttribute('onmousedown', `pnpClick(this, '${jobId}', '${publisherId}')`);
            link.setAttribute('target', '_blank');
            link.setAttribute('rel', 'noopener noreferrer');
        }
    });
});

// WhatJobs API Status Check
function checkWhatJobsStatus() {
    fetch('/api/whatjobs/status')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'error') {
                console.warn('WhatJobs API Status:', data.message);
            }
        })
        .catch(error => {
            console.log('WhatJobs status check failed:', error);
        });
}

// Check WhatJobs status on page load
checkWhatJobsStatus();
</script>
