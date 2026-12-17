FROM php:8.4-apache-bookworm

# Render sets PORT; use the same default when running locally.
ENV PORT=10000
RUN sed -i 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf \
    && chmod 755 /var/www/html

COPY src/ /var/www/src/
COPY public/ /var/www/html/

EXPOSE 10000
