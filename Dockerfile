FROM php:8.2-apache

ADD https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/

RUN chmod +x /usr/local/bin/install-php-extensions && \
    install-php-extensions mbstring intl tidy sockets bcmath

RUN apt-get update && apt-get install -y python3 python3-pip git curl unzip
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

RUN a2enmod rewrite headers

RUN echo "PassEnv RMQ_URL RMQ_PORT RMQ_USER RMQ_PASS RMQ_VHOST" >> /etc/apache2/conf-enabled/expose-env.conf

RUN python3 -m pip install --no-cache-dir pika requests python-dotenv --break-system-packages

WORKDIR /var/www/html

ENV LANG C.utf8

ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Allow .htaccess files to work
RUN echo '<Directory /var/www/html/public>\n\
    Options Indexes FollowSymLinks\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>' > /etc/apache2/conf-available/allow-override.conf && \
    a2enconf allow-override