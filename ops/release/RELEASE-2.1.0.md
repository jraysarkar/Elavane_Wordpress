# Release 2.1.0 to live: checklist

Tested on dev (9 Dec 2026). Nothing here has been done on live yet.
Do it at a quiet hour. It takes about 20 minutes. The shop stays open throughout.

## What changes on live

- **Code** (`elvane-deploy live`): the home page shows products first, plus the
  Collections rows, the per-banner product picker, the new Site settings fields
  and the guest page cache plugin code. A must-use plugin stops PHP sessions for
  guests.
- **Server**: guest page cache, gzip and a larger PHP code cache. Live already
  has HTTP/2.
- **Data** (`release-2.1.0-data.php`): Shop sorted newest first, 11 category
  photos (only for categories without one), and the About page's new text and
  photo.
- **Live keeps its own** announcement bar text, banners, products and orders.
  Nothing from dev's database is copied.

## 0. Before starting

- [ ] `develop` and `main` on GitHub hold the 2.1.0 commit (tag `v2.1.0`).
- [ ] Note any orders placed in the last hour (Orders screen) so they can be
      checked afterwards.

## 1. Back up live (on the live server)

```bash
B=/root/backups/pre-2.1.0-$(date +%Y%m%d-%H%M); mkdir -p $B
cd /var/www/wordpress && wp --allow-root db export $B/db.sql && gzip $B/db.sql
cp -a /etc/nginx $B/nginx && cp -a /etc/php/8.3/fpm/conf.d $B/php-conf.d
```

The code backup is made by `elvane-deploy` itself (in `/var/backups/elvane-deploy/<time>`).

## 2. Deploy the code

From the Mac, in the repository on `main`:

```bash
rsync -a --delete --exclude .git ./ root@<live-server>:/home/deploy/incoming/
ssh root@<live-server> /usr/local/bin/elvane-deploy live
```

- [ ] Home page opens. Products appear right under the first banner.

## 3. Store data

```bash
cd /var/www/wordpress
wp --allow-root eval-file /home/deploy/incoming/ops/release/release-2.1.0-data.php /home/deploy/incoming
wp --allow-root eval-file /home/deploy/incoming/ops/release/release-2.1.0-data.php /home/deploy/incoming apply
```

The dry run should list: default sorting, 11 category photos and the About
page. If it says the About page "was changed since 9 Dec", it has been left
alone; edit it in Elementor instead.

## 4. Server speed (follow `ops/server/README-performance.md`)

```bash
cp /home/deploy/incoming/ops/server/elvane-performance.conf /etc/nginx/conf.d/
cp /home/deploy/incoming/ops/server/99-elvane-opcache.ini /etc/php/8.3/fpm/conf.d/
mkdir -p /var/cache/nginx/elvane && chown www-data:www-data /var/cache/nginx/elvane
```

- Add the 8 `fastcgi_cache …` lines from the README inside
  `location ~ \.php$ { … }` of the **`server_name elvaneclothing.com;`** block
  in `/etc/nginx/sites-enabled/elvaneclothing.com`, after `fastcgi_pass`.
  Leave the `www` redirect block and `staging.elvaneclothing.com` unchanged.

```bash
nginx -t && systemctl reload nginx && systemctl restart php8.3-fpm
```

If `nginx -t` fails, fix the problem or copy `$B/nginx` back before reloading.

## 5. Check

- [ ] `curl -sI https://elvaneclothing.com/ | grep -i x-elvane-cache`: MISS,
      then HIT on the second try.
- [ ] `curl -sI https://elvaneclothing.com/cart/ | grep -i x-elvane-cache`: BYPASS.
- [ ] Phone and computer:
  - home page shows the banner, New arrivals, Shop by category with photos,
    Collections rows, Why Elvane and Our Story;
  - Shop opens newest first;
  - About shows "Elevating the Everyday." and the white-shirt photo.
- [ ] As a guest: add to bag, open the bag and checkout, then log in with OTP.
- [ ] Admin (logged in): the page shows as you edit it. Change a product price,
      then the guest view shows the new price within seconds. Banners → Site
      settings shows "Banners at the top" and "Collections heading".
- [ ] `bash ops/tests/smoke.sh https://elvaneclothing.com` from the Mac.
- [ ] Orders, iCarry sync and Razorpay need no action, but check the next real
      order arrives normally.

## Undo

- **Code:** copy the newest `/var/backups/elvane-deploy/<time>/` folders back,
  or deploy tag `v2.0.2` the same way.
- **Server:** remove `/etc/nginx/conf.d/elvane-performance.conf`,
  `/etc/php/8.3/fpm/conf.d/99-elvane-opcache.ini` and the 8 cache lines.
  Reload nginx and restart PHP.
- **Data:** the old values are in `/root/backups/release-2.1.0-data-<time>.json`.
  The full database is in `$B/db.sql.gz`, but restoring it also removes orders
  placed since the backup, so restore single values instead.
