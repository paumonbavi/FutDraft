FROM php:8.3-apache
WORKDIR /var/www/app
COPY . .
RUN sed -i 's#/var/www/html#/var/www/app/public#' /etc/apache2/sites-available/000-default.conf \
 && mkdir -p data && chown www-data:www-data data
CMD ["sh","start.sh"]
