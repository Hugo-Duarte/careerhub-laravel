#!/bin/sh
# Runs once, on first initialisation of an empty data directory.
# Creates the dedicated test database used by PHPUnit and the Playwright
# integration suite. Its name must end in "_test" (enforced by the backend).
set -eu

psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" <<-SQL
    CREATE DATABASE careerhub_test OWNER "$POSTGRES_USER";
SQL
