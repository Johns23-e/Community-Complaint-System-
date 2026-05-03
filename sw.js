/**
 * Service Worker for Dulag Community Complaint System
 * Provides offline functionality and caching
 */

const CACHE_NAME = 'dulag-ccs-v1.0.0';
const STATIC_CACHE = 'dulag-ccs-static-v1.0.0';
const DYNAMIC_CACHE = 'dulag-ccs-dynamic-v1.0.0';

// Files to cache for offline functionality
const STATIC_FILES = [
    '/',
    '/index.php',
    '/complaint_form.php',
    '/announcements.php',
    '/login.php',
    '/assets/css/style.css',
    '/assets/js/admin.js',
    '/includes/header.php',
    '/includes/footer.php',
    '/manifest.json',
    '/assets/images/logo-192.png',
    '/assets/images/logo-512.png'
];

// API endpoints to cache
const API_ENDPOINTS = [
    '/submit_complaint.php',
    '/admin/dashboard.php',
    '/admin/complaints.php',
    '/admin/announcements.php'
];

// Install event - cache static files
self.addEventListener('install', function(event) {
    console.log('Service Worker: Installing...');
    
    event.waitUntil(
        caches.open(STATIC_CACHE)
            .then(function(cache) {
                console.log('Service Worker: Caching static files');
                return cache.addAll(STATIC_FILES);
            })
            .then(function() {
                console.log('Service Worker: Static files cached');
                return self.skipWaiting();
            })
            .catch(function(error) {
                console.error('Service Worker: Error caching static files', error);
            })
    );
});

// Activate event - clean up old caches
self.addEventListener('activate', function(event) {
    console.log('Service Worker: Activating...');
    
    event.waitUntil(
        caches.keys()
            .then(function(cacheNames) {
                return Promise.all(
                    cacheNames.map(function(cacheName) {
                        if (cacheName !== STATIC_CACHE && cacheName !== DYNAMIC_CACHE) {
                            console.log('Service Worker: Deleting old cache', cacheName);
                            return caches.delete(cacheName);
                        }
                    })
                );
            })
            .then(function() {
                console.log('Service Worker: Activated');
                return self.clients.claim();
            })
    );
});

// Fetch event - serve from cache or network
self.addEventListener('fetch', function(event) {
    const request = event.request;
    const url = new URL(request.url);
    
    // Skip non-GET requests
    if (request.method !== 'GET') {
        return;
    }
    
    // Skip external requests
    if (url.origin !== location.origin) {
        return;
    }
    
    event.respondWith(
        caches.match(request)
            .then(function(response) {
                // Return cached version if available
                if (response) {
                    console.log('Service Worker: Serving from cache', request.url);
                    return response;
                }
                
                // Otherwise fetch from network
                return fetch(request)
                    .then(function(response) {
                        // Check if response is valid
                        if (!response || response.status !== 200 || response.type !== 'basic') {
                            return response;
                        }
                        
                        // Clone the response
                        const responseToCache = response.clone();
                        
                        // Cache dynamic content
                        if (isDynamicContent(request.url)) {
                            caches.open(DYNAMIC_CACHE)
                                .then(function(cache) {
                                    cache.put(request, responseToCache);
                                });
                        }
                        
                        return response;
                    })
                    .catch(function(error) {
                        console.log('Service Worker: Fetch failed', error);
                        
                        // Return offline page for navigation requests
                        if (request.mode === 'navigate') {
                            return caches.match('/offline.html');
                        }
                        
                        // Return cached version if available
                        return caches.match(request);
                    });
            })
    );
});

// Helper function to determine if content is dynamic
function isDynamicContent(url) {
    return API_ENDPOINTS.some(endpoint => url.includes(endpoint)) ||
           url.includes('.php') ||
           url.includes('admin/');
}

// Background sync for offline form submissions
self.addEventListener('sync', function(event) {
    if (event.tag === 'complaint-sync') {
        console.log('Service Worker: Background sync for complaints');
        event.waitUntil(syncComplaints());
    }
});

// Sync complaints when back online
function syncComplaints() {
    return new Promise(function(resolve) {
        // Get pending complaints from IndexedDB
        // This would be implemented with IndexedDB
        console.log('Service Worker: Syncing pending complaints');
        resolve();
    });
}

// Push notification handling
self.addEventListener('push', function(event) {
    console.log('Service Worker: Push notification received');
    
    const options = {
        body: event.data ? event.data.text() : 'New notification from Dulag CCS',
        icon: '/assets/images/logo-192.png',
        badge: '/assets/images/logo-72.png',
        vibrate: [200, 100, 200],
        data: {
            url: '/'
        },
        actions: [
            {
                action: 'view',
                title: 'View',
                icon: '/assets/images/icon-view.png'
            },
            {
                action: 'close',
                title: 'Close',
                icon: '/assets/images/icon-close.png'
            }
        ]
    };
    
    event.waitUntil(
        self.registration.showNotification('Dulag CCS', options)
    );
});

// Notification click handling
self.addEventListener('notificationclick', function(event) {
    console.log('Service Worker: Notification clicked');
    
    event.notification.close();
    
    if (event.action === 'view') {
        event.waitUntil(
            clients.openWindow(event.notification.data.url || '/')
        );
    }
});

// Message handling for communication with main thread
self.addEventListener('message', function(event) {
    if (event.data && event.data.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
    
    if (event.data && event.data.type === 'CACHE_URLS') {
        event.waitUntil(
            caches.open(STATIC_CACHE)
                .then(function(cache) {
                    return cache.addAll(event.data.urls);
                })
        );
    }
});

// Periodic background sync (if supported)
self.addEventListener('periodicsync', function(event) {
    if (event.tag === 'complaint-sync') {
        event.waitUntil(syncComplaints());
    }
});

// Handle app updates
self.addEventListener('message', function(event) {
    if (event.data.action === 'skipWaiting') {
        self.skipWaiting();
    }
});

console.log('Service Worker: Loaded successfully');
