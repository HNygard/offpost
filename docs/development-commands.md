# Offpost development commands

From the repository root, use the following commands.

- Run unit tests using:
    ./organizer/src/vendor/bin/phpunit organizer/src/tests/

- Run e2e tests using:
    ./organizer/src/vendor/bin/phpunit organizer/src/e2e-tests/

- Run all tests (unit + e2e) using:
    ./organizer/src/vendor/bin/phpunit organizer/src/tests/ organizer/src/e2e-tests/

- The three commands above run on the host, which is how CI does it too (see
  .github/workflows/php.yml: docker provides only postgres/organizer, phpunit runs
  on the runner). They need PHP with pdo_pgsql and dev dependencies in
  organizer/src/vendor/ - the image installs --no-dev, and the anonymous
  /php-frontend/vendor volume keeps the container's copy off the host bind mount,
  so the host vendor/ is not populated for you.

- To run unit tests entirely in a container instead, with no host PHP or composer,
  use the `run-tests-in-container` skill (.claude/skills/run-tests-in-container/SKILL.md).

- If docker reports "permission denied ... /var/run/docker.sock" even though you
  are in the docker group, the shell session predates the group membership. Use
  `sg docker -c "<command>"` or start a new login session.

- Run system using:
    docker-compose -f docker-compose.dev.yaml up -d

- If migrations was added:
    See "restart" command below

- Complete reset of database (including recreating test data):
    ./reset-dev-database.sh

- Rebuild docker images:
    docker-compose -f docker-compose.dev.yaml down && docker-compose -f docker-compose.dev.yaml up --build -d

- Restart application/service:
    docker-compose -f docker-compose.dev.yaml down && docker-compose -f docker-compose.dev.yaml up -d

- Logs from organizer (the main container):
    docker-compose  -f docker-compose.dev.yaml logs organizer

- Check processes using:
    docker-compose -f docker-compose.dev.yaml ps

- Get into database:
    docker exec -it offpost_postgres_1 psql -U offpost -d offpost

- Reset Greenmail (clears emails and folders in mail server)
    docker-compose -f docker-compose.dev.yaml restart greenmail

## Database

All migrations are SQL scripts in `organizer/src/migrations/sql/`

To see the current schema for the database, read
`organizer/src/migrations/sql/99999-database-schema-after-migrations.sql`. This file is automatically updated when we make new migrations and run them.
