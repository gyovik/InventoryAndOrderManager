# Inventory and Order Manager mini app

## Description
This is an application that can handle customer orders and inventory.

## Tech Stack
- Laravel 13
- PostgreSQL
- Redis
- Mailpit
- Nginx
- PHP-FPM
- Pest

all in Docker 

## Dependencies
- Docker Desktop
- Git

No need for PHP or Composer on your machine

## Quick start
Create a clone from the git repo and cd to the project folder then
copy api/.env.example to api/.env, and these docker commands:
```shell
cp api/.env.example api/.env
docker compose up -d --build
docker compose exec api composer install
docker compose exec api php artisan key:generate
docker compose exec api php artisan migrate --seed
```

Quick check that everything worked as expected:
```shell
docker compose exec postgresdb psql -U admin -d inventory_app -c "SELECT count(*) FROM orders;"
```
It should show 10,000 orders

Nginx answers at http://localhost:8000 , the endpoints are on the roadmap

## Services and Ports
|Service    |Port (localhost)|
|-----------|---------------|
|API        |8000           |
|Postgres   |5432           |
|Redis      |6379           |
|Mailpit    |8025           |
|SMTP       |1025           |

Database credentials for dev are defined in docker-compose.yml 

## Seeded data and dev logins
Users: 12 staff, 3 manager and 500 customer accounts seeded. These are the fixed test logins for roles: customer@example.com, staff@example.com and manager@example.com. The passwords are stored in UserSeeder.php

Seeded 10,000 orders with weighted statuses (unpaid, paid, shipped, canceled)

15 categories, 2000 products with categories and 4 warehouses

## Testing
Using Pest on a separate testing database. 
```shell
docker compose exec postgresdb psql -U admin -d inventory_app -c "CREATE DATABASE inventory_app_testing;"
```
Use this command:
```shell
docker compose exec api ./vendor/bin/pest
```
Or to run that one test file:
```shell
docker compose exec api ./vendor/bin/pest tests/Feature/OrderLifeCycleTest.php
```

## Business rules
 Order should follow one of these routes:
unpaid -> paid -> shipped or unpaid -> canceled
Rules:
 - Prices and ship to addresses (with customer details) are frozen at payment
 - Products that have orders are never hard deleted, discontinued flagged with is_available
 - Invalid transitions return a HTTP 409 status (request conflict with the current state of the target resource)

## Useful commands
For the logs you can run:
```shell
docker compose logs -f api
```
Composer and artisan can run in the docker image through docker compose exec api ..., for example resetting the db:
```shell
docker compose exec api php artisan migrate:fresh --seed
```

>[!WARNING]
>If you run
>```shell
>docker compose down -v
>```
>it will remove all data volumes.

## Roadmap
 - cart
 - stock deduction on payment
 - endpoints
 - Sanctum and React

