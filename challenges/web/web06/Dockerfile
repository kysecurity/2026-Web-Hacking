FROM php:8.2-apache

# 업로드 디렉토리 생성 및 권한 설정
RUN mkdir -p /var/www/html/uploads && \
    chmod 777 /var/www/html/uploads && \
    chown www-data:www-data /var/www/html/uploads

# 플래그 배치
RUN echo "FLAG{f1l3_upl04d_byp4ss_c0nt3nt_typ3_w3bsh3ll}" > /flag.txt && \
    chmod 644 /flag.txt

# PHP 파일 업로드 설정
RUN echo "upload_max_filesize = 10M" >> /usr/local/etc/php/php.ini && \
    echo "post_max_size = 10M" >> /usr/local/etc/php/php.ini

COPY index.php /var/www/html/index.php
COPY upload.php /var/www/html/upload.php

EXPOSE 80
