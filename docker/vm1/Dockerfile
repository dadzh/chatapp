# Frontend: Nginx with the static files
FROM nginx:stable-alpine
COPY docker/vm1/nginx.conf.template /etc/nginx/templates/default.conf.template
COPY index.html chat.html admin.html /usr/share/nginx/html/
COPY css /usr/share/nginx/html/css
COPY js /usr/share/nginx/html/js
