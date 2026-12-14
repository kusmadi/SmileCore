#!/bin/bash
# Verifikasi XAMPP: PHP 8.5 termuat, vhost per situs, port 80, MariaDB 3306.
set -u
X=/Applications/XAMPP/xamppfiles
CONF="$X/etc/extra/httpd-xampp.conf"

echo "== 1. module Apache =="
grep -n "LoadModule php_module" "$CONF"
echo "== 2. config =="
grep -nE "^Listen|^User|^Group|httpd-vhosts.conf" "$X/etc/httpd.conf"

echo "== 3. verifikasi port 80 (Host header) =="
for host in jagotka.test supersmk.test sia.test phpmyadmin.test; do
  code=$(curl -s -o /tmp/v-$host.html -m 10 -w "%{http_code}" -H "Host: $host" http://127.0.0.1/)
  title=$(grep -m1 -o "<title>[^<]*" "/tmp/v-$host.html" 2>/dev/null | sed 's/<title>//')
  echo "  $host -> HTTP $code | ${title:-<tanpa title>}"
done
echo "  localhost (htdocs) -> HTTP $(curl -s -o /dev/null -m 10 -w "%{http_code}" http://127.0.0.1/)"

echo "== 4. PHP + ekstensi =="
curl -s -m 10 http://127.0.0.1/dashboard/phpinfo.php | grep -m1 -o "PHP Version [0-9.]*"
curl -s -m 10 http://127.0.0.1/dashboard/phpinfo.php | grep -oE "curl|intl|gd|bcmath|ldap|mysqli|zip|opcache" | sort -u | tr '\n' ' '
echo
"$X/php85/bin/php" -v | head -1
"$X/php85/bin/php" -r 'echo "gd=", (int)extension_loaded("gd"), " bcmath=", (int)extension_loaded("bcmath"), " intl=", (int)extension_loaded("intl"), " zip=", (int)extension_loaded("zip"), " mysqli=", (int)extension_loaded("mysqli"), PHP_EOL;'

echo "== 5. service lain =="
echo "  Apache macOS listen 80: $(lsof -nP -iTCP:80 -sTCP:LISTEN 2>/dev/null | grep -c '/usr/sbin/httpd') baris (harus 0)"
echo "  MariaDB: $("$X/bin/mysql" -uroot -N -e 'select concat(@@version, \" port \", @@port)' 2>/dev/null)"
