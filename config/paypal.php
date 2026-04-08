<?php
/**
 * Configuration PayPal
 */

// PayPal Client ID (À remplacer par votre client ID réel)
// Pour le développement/test, utilisez un client ID de sandbox
// Pour la production, utilisez votre client ID réel
define('PAYPAL_CLIENT_ID', getenv('PAYPAL_CLIENT_ID') ?: 'YOUR_PAYPAL_CLIENT_ID');

// PayPal Client Secret (À remplacer par votre secret réel)
define('PAYPAL_CLIENT_SECRET', getenv('PAYPAL_CLIENT_SECRET') ?: 'YOUR_PAYPAL_CLIENT_SECRET');

// URL de l'API PayPal
define('PAYPAL_API_URL_SANDBOX', 'https://api-m.sandbox.paypal.com');
define('PAYPAL_API_URL_LIVE', 'https://api-m.paypal.com');

// Environnement (sandbox ou live)
define('PAYPAL_ENVIRONMENT', getenv('PAYPAL_ENVIRONMENT') ?: 'sandbox');

// URL de base PayPal selon l'environnement
define('PAYPAL_API_URL', PAYPAL_ENVIRONMENT === 'sandbox' ? PAYPAL_API_URL_SANDBOX : PAYPAL_API_URL_LIVE);
