
FROM php:8.3-cli

WORKDIR /app

COPY . .

RUN mkdir -p /app/storage

CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-8080} -t /app"]
