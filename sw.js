// sw.js - Service Worker pour Abu Media Group
const CACHE_NAME = 'abu-media-v1';
const urlsToCache = [
  '/',
  '/index.html',
  '/articles.html', 
  '/article-detail.html'
];

// Installation
self.addEventListener('install', function(event) {
  console.log('🛠️ Service Worker installé');
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(function(cache) {
        return cache.addAll(urlsToCache);
      })
  );
});

// Interception des requêtes
self.addEventListener('fetch', function(event) {
  event.respondWith(
    caches.match(event.request)
      .then(function(response) {
        return response || fetch(event.request);
      })
  );
});

// Gestion des notifications push
self.addEventListener('push', function(event) {
  console.log('📨 Notification push reçue');
  
  if (!event.data) {
    console.log('❌ Données de notification manquantes');
    return;
  }

  let data = {};
  try {
    data = event.data.json();
    console.log('✅ Données de notification:', data);
  } catch (e) {
    console.log('❌ Erreur parsing données:', e);
    data = {
      title: 'Abu Media Group',
      body: 'Nouvelle actualité disponible',
      icon: '/icons/icon-192x192.png'
    };
  }

  const options = {
    body: data.body || 'Actualité importante',
    icon: data.icon || '/icons/icon-192x192.png',
    badge: '/icons/badge-72x72.png',
    image: data.image,
    data: data.data || { url: '/' },
    actions: [
      {
        action: 'open',
        title: '📖 Lire'
      },
      {
        action: 'dismiss',
        title: '✕ Fermer'
      }
    ]
  };

  event.waitUntil(
    self.registration.showNotification(data.title, options)
  );
});

// Gestion des clics sur les notifications
self.addEventListener('notificationclick', function(event) {
  console.log('🖱️ Notification cliquée:', event.action);
  
  event.notification.close();

  if (event.action === 'open' || !event.action) {
    const url = event.notification.data.url || '/';
    event.waitUntil(
      clients.openWindow(url)
    );
  }
  // Pour 'dismiss', on ne fait rien
});

// Gestion de l'activation
self.addEventListener('activate', function(event) {
  console.log('🎯 Service Worker activé');
  event.waitUntil(
    caches.keys().then(function(cacheNames) {
      return Promise.all(
        cacheNames.map(function(cacheName) {
          if (cacheName !== CACHE_NAME) {
            console.log('🗑️ Suppression ancien cache:', cacheName);
            return caches.delete(cacheName);
          }
        })
      );
    })
  );
});