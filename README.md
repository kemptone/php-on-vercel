# PHP on Vercel Demo

This is a minimal proof of concept for running PHP code on Vercel with the community [`vercel-php`](https://github.com/vercel-community/php) runtime.

## What is included

- `api/index.php`: a PHP front controller that renders the HTML demo and JSON endpoints.
- `vercel.json`: configures Vercel to build PHP files with `vercel-php@0.9.0` and route every request to `api/index.php`.
- `package.json`: convenience scripts for Vercel CLI commands.

## Routes

- `/`: HTML demo page rendered by PHP.
- `/api/status`: JSON runtime and request status.
- `/health`: JSON health check alias.
- `/headers`: JSON request header inspection.

## Deploy

Create a new project in Vercel, then link this directory:

```bash
vercel login
vercel link
vercel
```

For production:

```bash
vercel --prod
```

## Local development

The community runtime recommends PHP's built-in development server for local work:

```bash
php -S localhost:8000 api/index.php
```

This machine does not need PHP installed for Vercel to build the project remotely, but local PHP is required for the command above.
