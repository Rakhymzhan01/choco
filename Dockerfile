# One container with PHP 8.3 + PostgreSQL (SnapDeploy, Hugging Face Spaces or plain Docker).
# The site listens on $PORT, or 7860 when no PORT is given.
# The database is created and filled from sql/ on every start, so each restart is a fresh demo.
FROM php:8.3-cli-bookworm

RUN apt-get update \
 && apt-get install -y --no-install-recommends postgresql libpq-dev \
 && docker-php-ext-install pdo_pgsql \
 && apt-get purge -y libpq-dev && apt-get autoremove -y && rm -rf /var/lib/apt/lists/*

# run as an ordinary user (Hugging Face Spaces use uid 1000; PostgreSQL refuses to run as root)
RUN useradd -m -u 1000 user
ENV PATH="/usr/lib/postgresql/15/bin:${PATH}" \
    PGDATA=/tmp/pgdata \
    PHP_CLI_SERVER_WORKERS=3

WORKDIR /app
COPY --chown=user:user . /app
RUN chmod +x /app/docker/start.sh
USER user

EXPOSE 7860
CMD ["/app/docker/start.sh"]
