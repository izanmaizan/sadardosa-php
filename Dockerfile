FROM italoc/php53
COPY ./src /var/www/html
WORKDIR /var/www/html
EXPOSE 80
CMD ["apache2-foreground"]
