# Use a imagem oficial do PHP com Apache
FROM php:8.2-apache

# Copia o conteúdo da pasta devstudy para o diretório padrão do Apache
COPY devstudy/ /var/www/html/

# Habilita o módulo rewrite do Apache (útil para muitos projetos PHP)
RUN a2enmod rewrite

# Define permissões (opcional, mas recomendado)
RUN chown -R www-data:www-data /var/www/html

# Expõe a porta padrão do Apache
EXPOSE 80

# Inicia o Apache em foreground
CMD ["apache2-foreground"]
