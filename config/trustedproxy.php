<?php

// Addresses of your load balancer, separated by commas. Without them every visitor behind it
// has the same address and shares one rate limit; with "*" a visitor can invent his address
// unless the server is reachable through the load balancer only.

return [
    'proxies' => env('TRUSTED_PROXIES'),
];
