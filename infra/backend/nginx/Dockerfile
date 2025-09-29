FROM nginx:1.27

# Copy the nginx configuration
COPY default.conf /etc/nginx/conf.d/default.conf

# Create directories for the application
RUN mkdir -p /var/www/html/backend /usr/share/nginx/html

EXPOSE 80