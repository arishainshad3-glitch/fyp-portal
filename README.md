# FYP Portal

A web-based Final Year Project management system for a university computer science department. It replaces emails, paper forms and notice boards with one portal for groups, topics, progress logs, documents, evaluation and results.

Roles: `student`, `supervisor`, `committee`, `admin`, `examiner`.

## Setup

Requirements: PHP 8.2 or newer, Composer and MySQL (XAMPP includes both PHP and MySQL).

```
composer install
cp .env.example .env
php -S localhost:8000 -t public
```

Open http://localhost:8000 in a browser. Put your own database and mail settings in `.env`, and never commit it.

Run the tests with:

```
php tests/run.php
```

## Documentation

See `docs/requirements.md` for the roles, modules and requirements.