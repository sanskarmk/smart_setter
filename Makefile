.PHONY: setup demo serve test

# Create .env (if missing) and the database tables
setup:
	@test -f .env || cp .env.example .env
	php bin/migrate.php

# Load synthetic demo data (safe to run twice)
demo: setup
	php bin/seed-demo.php

# Start the app at http://localhost:8000
serve:
	php -S localhost:8000 -t public

test:
	php tests/run.php
