FROM php:8.2-cli
WORKDIR /app
COPY ["ExpenseCloud_starter (1) (1)/", "/app/"]
EXPOSE 10000
CMD ["sh", "-c", "php -S 0.0.0.0:$PORT -t /app"]
