/**
 * JobSaaS Core client side JS helper
 */

document.addEventListener('DOMContentLoaded', () => {
    // Enable Bootstrap Tooltips
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    if (typeof bootstrap !== 'undefined') {
        [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));
    }

    // Auto-fade flash alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(alert => {
        setTimeout(() => {
            if (typeof bootstrap !== 'undefined') {
                const bsAlert = bootstrap.Alert.getInstance(alert);
                if (bsAlert) bsAlert.close();
            }
        }, 5000);
    });
});

/**
 * Universal AJAX client wrapper with auto CSRF token attachment
 */
async function apiRequest(url, method = 'GET', data = null) {
    const headers = {
        'Accept': 'application/json'
    };

    // Attach CSRF token if meta or local form element exists
    const csrfTokenEl = document.querySelector('input[name="csrf_token"]');
    if (csrfTokenEl) {
        headers['X-CSRF-TOKEN'] = csrfTokenEl.value;
    }

    const config = {
        method: method.toUpperCase(),
        headers: headers
    };

    if (data && config.method !== 'GET') {
        if (data instanceof FormData) {
            config.body = data;
        } else {
            headers['Content-Type'] = 'application/json';
            config.body = JSON.stringify(data);
        }
    }

    try {
        const response = await fetch(url, config);
        const result = await response.json();
        if (!response.ok) {
            throw new Error(result.message || 'API request failed');
        }
        return result;
    } catch (error) {
        console.error('API Error:', error);
        throw error;
    }
}
