FROM php:8.2-apache

# Enable Apache modules: rewrite, headers
RUN a2enmod rewrite headers

# Allow .htaccess overrides and recognize Render's HTTPS reverse proxy
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf && \
    echo "SetEnvIf X-Forwarded-Proto https HTTPS=on" >> /etc/apache2/apache2.conf

# Configure PHP settings for video/audio file uploads
RUN echo "upload_max_filesize = 256M" > /usr/local/etc/php/conf.d/uploads.ini && \
    echo "post_max_size = 256M" >> /usr/local/etc/php/conf.d/uploads.ini && \
    echo "memory_limit = 512M" >> /usr/local/etc/php/conf.d/uploads.ini && \
    echo "max_execution_time = 300" >> /usr/local/etc/php/conf.d/uploads.ini && \
    echo "max_input_time = 300" >> /usr/local/etc/php/conf.d/uploads.ini

# Copy backend PHP files into Apache web directory
COPY . /var/www/html/

# Create necessary upload subdirectories and set permissions for www-data
RUN mkdir -p /var/www/html/uploads \
             /var/www/html/downloads \
             /var/www/html/videos \
             /var/www/html/thumbnails \
             /var/www/html/recordings \
             /var/www/html/previews && \
    chown -R www-data:www-data /var/www/html && \
    chmod -R 775 /var/www/html

EXPOSE 80

CMD ["apache2-foreground"]
