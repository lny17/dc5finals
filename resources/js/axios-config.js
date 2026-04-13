import axios from 'axios';

// Function to get CSRF token
const getCsrfToken = () => {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    if (!token) {
        console.warn('CSRF token not found in meta tag');
    }
    return token;
};

// Configure axios defaults
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
axios.defaults.headers.common['Accept'] = 'application/json';
axios.defaults.withCredentials = true;

// Set CSRF token if available
const token = getCsrfToken();
if (token) {
    axios.defaults.headers.common['X-CSRF-TOKEN'] = token;
}

// Request interceptor to ensure CSRF token is always fresh
axios.interceptors.request.use(config => {
    const freshToken = getCsrfToken();
    if (freshToken) {
        config.headers['X-CSRF-TOKEN'] = freshToken;
    }

    // For POST requests, ensure content-type is set
    if (config.method === 'post' || config.method === 'put' || config.method === 'patch') {
        config.headers['Content-Type'] = 'application/json';
    }

    console.log(`Making ${config.method?.toUpperCase()} request to: ${config.url}`);
    return config;
}, error => {
    return Promise.reject(error);
});

// Response interceptor to handle 419 errors
axios.interceptors.response.use(
    response => {
        console.log(`Response from ${response.config.url}:`, response.status);
        return response;
    },
error => {
        if (error.response?.status === 419) {
            console.error('CSRF token mismatch (419). Reloading page...');
            window.location.reload();
        }
        return Promise.reject(error);
    }
);

export default axios;
