# Site speed setup (applied on dev 9 Dec 2026, not yet on live)

Measured before: every page took 0.8–1.8 s of server time (no page cache,
no object cache), and CSS/JS (78 files, ~412 KB) were sent uncompressed over HTTP/1.1.

| Change | Where |
|---|---|
| No PHP session for guests (iCarry called `session_start()` on every request: PHPSESSID cookie, `no-store`, requests waiting on the session lock) | `wp-content/mu-plugins/elvane-no-guest-sessions.php` (deployed with the code) |
| Guest page cache, 30 min, cleared automatically on product/stock/category/menu/settings changes; "Clear page cache" in the admin bar | nginx: `elvane-performance.conf` → `/etc/nginx/conf.d/`, plus the block below; plugin: `elvane-store/includes/page-cache.php` |
| gzip for CSS/JS/SVG/JSON | `elvane-performance.conf` |
| HTTP/2 | `listen 443 ssl http2;` and `listen [::]:443 ssl http2 ipv6only=on;` |
| PHP code cache sized for ~22,500 files | `99-elvane-opcache.ini` → `/etc/php/8.3/fpm/conf.d/` |

Never cached: POST, any `?query`, cart, checkout, my-account, wishlist, manage-profile,
account-security, order-tracking, lets-keep-in-touch, admin/login, wp-json, wc-ajax, sitemaps,
and visitors with a login or bag cookie. Response header `X-Elvane-Cache` shows HIT / MISS / BYPASS.

Inside the `location ~ \.php$` block, after `fastcgi_pass`:

```nginx
fastcgi_cache ELVANE;
fastcgi_cache_valid 200 301 302 30m;
fastcgi_cache_bypass $elvane_skip_cache;
fastcgi_no_cache $elvane_skip_cache;
fastcgi_cache_lock on;
fastcgi_cache_use_stale error timeout updating http_500 http_503;
fastcgi_cache_background_update on;
add_header X-Elvane-Cache $upstream_cache_status always;
```

Setup: `mkdir -p /var/cache/nginx/elvane && chown www-data:www-data /var/cache/nginx/elvane`,
back up `/etc/nginx`, `nginx -t`, `systemctl reload nginx`, `systemctl restart php8.3-fpm`.
Undo: remove the conf.d file and the block, reload nginx.
