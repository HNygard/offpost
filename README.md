# Offpost

Offpost - Offentlig post - er en tjeneste for å sende e-post til offentlige myndigheter.

Tjenesten baserer seg på at man lager en forespørsel til en myndighet. Denne får en unik profil med tilfeldig navn og epost. Eposten brukes for å sende e-post og å motta svar. De tilfeldige navnene baserer seg på Motorvognregisteret, så det er ekte navn men kombinasjonen av fornavn og etternavn er sannsynligvis unik siden navene ikke er vektet.

Offpost was internally known as "email-engine". From 06.12.2024, this project have been written by AI tools.

## Architecture

Offpost is mainly a PHP application running on a web server. It revolves around email threads sent to public entities.

One email thread is a conversation between the system and a public entity. Or mulitple in case of a complaint.
Connected to the thread is a profile of first name, last name and email address. This is unique for each thread.

It uses IMAP to get emails from a mail server and store them in local storage. The emails are sorted into threads
based on the to/from addresses that matches the profile of the thread.

## Components

### Organizer
- Main program that provides client, API and JSON storage for email threads
- Runs on PHP 8.2.35; see [PHP security updates and deployment verification](infrastructure/production/README.md#php-version).
- Creates threads and "identities" in Roundcube
- Sorts email using IMAP folders directly on the server
- Reports missing IMAP UIDs to administrators with recent operation history and before/after mailbox diagnostics; see [diagnostic interpretation](docs/superpowers/specs/2026-08-01-one-off-processing-error-alert-design.md#missing-imap-uid-diagnostics).
- Server-to-server API for norske-postlister.no (`/api/np/*`): create document, case and postjournal (`postliste:<period>`) requests, list threads with filters, reclassify replies, queue replies and download attachments; see [docs/np-api.md](docs/np-api.md).
- MCP server at `/mcp` (OAuth bearer auth; Offpost is its own OAuth server for MCP clients, the web login uses Auth0) for AI clients to read threads and queue emails; see [docs/mcp.md](docs/mcp.md).
- Automatic follow-up plans: `speedy` sends one reminder after 5 days without human release, `slow` stages one after 14 days for a human to release; `postliste` sends reminders on day 10 and 20 without human release, restarting the count when norske-postlister replies; see [Follow-up plans](docs/np-api.md#follow-up-plans). Staged emails can be released or deleted on `/email-sending-overview`; each deletion is logged in the thread history.
- Automatic classification of incoming email (auto-replies and next-day receipt confirmations, released documents, refusals in attached letters) and automatic archiving of norske-postlister threads that finished successfully; see [Classification](docs/np-api.md#classification-of-incoming-email) and [Automatic archiving](docs/np-api.md#automatic-archiving).
- Admin-only export API (`/api/admin/export/*`) and a `tools/pull-thread-export.php` CLI to pull every thread's full data to a local, gitignored folder; see [docs/thread-export-api.md](docs/thread-export-api.md). Each exported email carries the cumulative thread state as of that email; see [docs/thread-state.md](docs/thread-state.md). A local `tools/analyze-threads.php` CLI runs headless Claude Code over that export, one call per event, to build and evaluate that thread state; see [docs/thread-analysis.md](docs/thread-analysis.md). In prod, an analysis queue (`/api/admin/analysis/*`) stores every run, and `tools/analysis-worker.php` drives it from the owner's machine with headless Claude Code; see [docs/thread-analysis.md, "Worker"](docs/thread-analysis.md#worker).

### Roundcube
- Webmail client using the IMAP server directly
- Email threads are stored as folders on the IMAP server
- Uses MySQL for storage

### Sendgrid (Production only)
- Used to send emails
- Handles copying to the IMAP server

### IMAP Server
- Used to store email threads
- Email threads are organized as folders on the server

### Auth Service (Development only)
- Simple authentication service for development
- Not intended for production use

### GreenMail (Development only)
- SMTP/IMAP server for development environment
- Provides email testing capabilities without external dependencies
- Configured with test accounts for local development

## Development

### Setup

1. Install the PHP dependencies, then start the development services. The organizer
container mounts `organizer/src` including its `vendor/` (production runs the same image
with code and `vendor/` baked in):
```bash
(cd organizer/src && composer install)
docker-compose -f docker-compose.dev.yaml up -d
```
Without host PHP, install with the image's composer instead:
`docker compose -f docker-compose.dev.yaml run --rm --no-deps --user www-data --entrypoint composer organizer install`

2. Access Roundcube (mail client):
- URL: http://localhost:25080/

3. For new database setup:
- Create Roundcube identities: http://localhost:25081/update-identities.php
- Update IMAP and sort folders: http://localhost:25081/update-imap.php

### Production

See [infrastructure/production/README.md](infrastructure/production/README.md) for details.

For production deployment:
```bash
docker-compose -f docker-compose.prod.yaml up -d
```

Note: The auth service is only available in development. For production uses auth0.

### Running Tests

To run the organizer tests:
```bash
cd organizer/src && ./vendor/bin/phpunit tests/
```

### Available Services

- Organizer (PHP Client): http://localhost:25081/
- PHPMyAdmin: http://localhost:25082/ (Development only)
- Adminer: http://localhost:25084/ (Development only - supports both PostgreSQL and MySQL)
- Test Tools: http://localhost:25081/send-test-mail.php

### Starting a New Email Thread

1. Generate a profile:
```bash
php generate-profile.php
```

2. Use the generated link (example):
```
http://localhost:25081/start-thread.php?my_email=asmund.visnes%40offpost.no&my_name=%C3%85smund+Visnes
```

3. Create thread:
   - Set title and label
   - Connect to Entity

4. Sync with Roundcube:
   - Update identities: http://localhost:25081/update-identities.php
   - Open Roundcube: http://localhost:25080/
   - Send email from the identity

5. Post-send steps:
   - Sync to repo: http://localhost:25081/update-imap.php
   - Update thread details:
     - Set sent = true
     - Update status_type and status_text

### Extracting information from emails

From an email there are multiple ways to extract text. The diagram below shows the different paths for text extraction from emails, including plain text conversion, HTML parsing, and handling of attachments like PDFs and images.

```mermaid
graph TD;
    A[Email] -->|EML to plain Text| B(Plain Text)
    A -->|EML to HTML| C(HTML)
    A --> D(Attachments)
    D --> E(PDF)
    D --> F(Images)
    E -->|pdftotext| G(PDF Text)
    E -->|pdfimages| H(PDF Images)
    H --> F
    B --> I(Text)
    C -->|HTML to text| I
    G --> I
    F -->|LLM describe| I
```
