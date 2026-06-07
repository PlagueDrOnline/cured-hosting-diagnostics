# Managed MU Deployment Guide

This guide explains how to deploy the Cured Hosting Diagnostics Suite as a Must-Use plugin for managed, bulletproof WordPress hosting.

## Why use MU deployment

- Must-Use plugins load automatically on every request.
- MU plugins cannot be disabled from the normal Plugins screen.
- This is ideal for managed hosting and security products.
- Use it for the `CuredHosting Bulletproof Hosting` service at $100/month.

## Recommended structure

Place a single bootstrap file in `wp-content/mu-plugins/` and keep the supporting files next to it.

Example layout:

```
wp-content/mu-plugins/cured-hosting-diagnostics.php
wp-content/mu-plugins/class-diagnostics.php
wp-content/mu-plugins/class-seo.php
wp-content/mu-plugins/class-seo-admin.php
wp-content/mu-plugins/class-sentinel.php
wp-content/mu-plugins/class-media-pipeline.php
wp-content/mu-plugins/class-copilot.php
wp-content/mu-plugins/class-gallery-maker.php
wp-content/mu-plugins/class-banner-affiliate.php
wp-content/mu-plugins/class-airbag.php
wp-content/mu-plugins/beak-armor.php
wp-content/mu-plugins/leech-drain-cache.php
wp-content/mu-plugins/plaguedr-core.php
wp-content/mu-plugins/login-sentinel/login-sentinel.php
wp-content/mu-plugins/code-assistant/code-assistant.php
wp-content/mu-plugins/miasma-shield/miasma-shield.php
wp-content/mu-plugins/pixel-pure/pixel-pure.php
wp-content/mu-plugins/proxy-crawler/proxy-crawler-core.php
wp-content/mu-plugins/proxy-crawler/proxy-crawler-admin.php
```

> Important: WordPress only auto-loads PHP files placed directly inside `wp-content/mu-plugins/`.
> The suite bootstrap file must live in that directory.

## MU deployment steps

1. Copy the plugin files into `wp-content/mu-plugins/`.
2. Ensure `cured-hosting-diagnostics.php` is in the MU root.
3. Do not place the plugin inside a subdirectory unless you also add a separate root loader file.
4. Visit the WordPress admin dashboard once to allow the suite to initialize.
5. Configure license and premium options from the admin screens.

## Important differences from normal plugins

- No activation screen is available for MU plugins.
- The suite loads on every request automatically.
- To remove the suite, delete or rename `wp-content/mu-plugins/cured-hosting-diagnostics.php`.

## Managed hosting positioning

Use this for your `CuredHosting Bulletproof Hosting` offer:

- Deploy as MU plugin for clients who need tamper-resistant site protection.
- Position as a managed service for WordPress sites that must stay online and secure.
- Charge `$100/month` for the managed deployment and automatic diagnostics layer.

## Note for managed clients

If you want a simplified client package, deliver a copy of `cured-hosting-diagnostics.php` plus all dependent files in the `mu-plugins` root.

For customers who want the same protection without manual plugin activation, this is the strongest configuration.
