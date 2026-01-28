#Docker Hub-eko PHP + Apache-ko irudi ofiziala

FROM php:8.2-apache

# 1. Copiar los archivos de tu proyecto al contenedor
COPY . /var/www/html

# 2. Establecer el directorio de trabajo
WORKDIR /var/www/html

# 3. Dar permisos a la carpeta de html (Importante para evitar errores 403)
RUN chown -R www-data:www-data /var/www/html

# 4. Habilitar mod_rewrite de Apache (útil para configuraciones web futuras)
RUN a2enmod rewrite

# 5. Exponer el puerto 80 (Render usa este puerto internamente)
EXPOSE 80