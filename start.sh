P=${PORT:-10000}
sed -i "s/^Listen .*/Listen $P/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:$P>/" /etc/apache2/sites-available/000-default.conf
exec apache2-foreground
