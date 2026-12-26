# Demo hosting image (Render, Fly.io, any Docker host). Not for production.
FROM php:8.3-apache
RUN a2enmod rewrite headers deflate \
 && sed -i 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
 && echo 'Header always set X-Robots-Tag "noindex, nofollow"' > /etc/apache2/conf-enabled/demo-noindex.conf
COPY . /var/www/html
WORKDIR /var/www/html
# Fresh dummy data on every start, so the demo always resets itself.
CMD ["sh", "-c", "sed -i \"s/Listen 80/Listen ${PORT:-80}/\" /etc/apache2/ports.conf && sed -i \"s/:80>/:${PORT:-80}>/\" /etc/apache2/sites-enabled/000-default.conf && php tools/seed.php --reset && chown -R www-data:www-data data uploads includes/config.local.php && exec apache2-foreground"]
