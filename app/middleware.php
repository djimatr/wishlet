<?php
// app/middleware.php

function appBasePath(): string
{
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($scriptDir === '/' || $scriptDir === '.' || $scriptDir === '') {
        return '';
    }

    return rtrim($scriptDir, '/');
}

function isHtmxRequest(): bool
{
    return (($_SERVER['HTTP_HX_REQUEST'] ?? '') === 'true');
}

function requireAuth(): void
{
    if (!isset($_SESSION['user_id'])) {
        $loginUrl = appBasePath() . '/login';

        // If it's an HTMX request, send a 401 and trigger a client-side redirect header
        if (isHtmxRequest()) {
            header('HX-Redirect: ' . $loginUrl);
            http_response_code(401);
            exit;
        }

        // Standard browser request: redirect to login
        header('Location: ' . $loginUrl, true, 302);
        exit;
    }
}

function requireGuest(): void
{
    // Prevent logged-in users from visiting the login/register pages
    if (isset($_SESSION['user_id'])) {
        $basePath = appBasePath();
        $homeUrl = ($basePath !== '' ? $basePath . '/' : '/');

        header('Location: ' . $homeUrl, true, 302);
        exit;
    }
}