FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev libcurl4-openssl-dev \
    && docker-php-ext-install mysqli pdo_mysql mbstring curl \
    && rm -rf /var/lib/apt/lists/*
COPY . /var/www/html/
COPY deployment/apache.conf /etc/apache2/conf-enabled/bookstory.conf
RUN mv /var/www/html/uploaded_img /opt/bookstory-images \
    && chmod +x /var/www/html/deployment/start.sh
ENV PORT=3000 DATA_DIR=/data
EXPOSE 3000
CMD ["/var/www/html/deployment/start.sh"]
