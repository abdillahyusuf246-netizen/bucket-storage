FROM php:8.3-apache

# Batas upload (bawaan PHP hanya 2 MB)
RUN printf 'upload_max_filesize=10M\npost_max_size=12M\n' > /usr/local/etc/php/conf.d/uploads.ini

# Matikan daftar isi direktori
RUN printf '<Directory /var/www/html>\n    Options -Indexes\n</Directory>\n' > /etc/apache2/conf-available/bucket.conf \
    && a2enconf bucket

# Tempatkan project di direktori web server
COPY index.php /var/www/html/

# Saat container start: pakai satu MPM, ikuti PORT dari Railway,
# dan beri Apache izin menulis ke folder storage (volume)
CMD ["sh", "-c", "rm -f /etc/apache2/mods-enabled/mpm_*; a2enmod mpm_prefork && sed -i \"s/^Listen .*/Listen ${PORT:-8080}/\" /etc/apache2/ports.conf && sed -i \"s/:80>/:${PORT:-8080}>/\" /etc/apache2/sites-available/000-default.conf && mkdir -p /var/www/html/storage && chown -R www-data:www-data /var/www/html/storage && exec apache2-foreground"]
