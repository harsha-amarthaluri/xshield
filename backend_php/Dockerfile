FROM php:8.2-apache

# Install cron and curl
RUN apt-get update && apt-get install -y cron curl && rm -rf /var/lib/apt/lists/*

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

# Setup 14-minute cron job to run cleanup.php inside Render container
RUN echo "*/14 * * * * root php /var/www/html/cleanup.php >> /var/log/cron.log 2>&1" > /etc/cron.d/cleanup-cron && \
    chmod 0644 /etc/cron.d/cleanup-cron && \
    crontab /etc/cron.d/cleanup-cron && \
    touch /var/log/cron.log

# Make start script executable
RUN chmod +x /var/www/html/start.sh

EXPOSE 80

CMD ["/var/www/html/start.sh"]
