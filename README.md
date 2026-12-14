# Inventory and Order Manager mini app

## Description
This is an application that can handle customer orders and inventory.
The purpose of the project is to learn and show my skills using Docker, NGINX, PostgreSQL, Laravel, React

## Tech Stack
- Laravel 13
- PostgreSQL
- Redis
- Mailpit
- Nginx
- PHP-FPM

all in Docker 

## Dependencies
- Docker Desktop
- Git

No need for PHP or Composer on your machine

## Quick start
Create a clone from the git repo and cd to the project folder then
copy api/.env.example to api/.env, and these docker commands:
```shell
docker compose up -d --build
docker compose exec api composer install
docker compose exec api php artisan key:generate
docker compose exec api php artisan migrate
```
Reach the site's API at http://localhost:8000

## Services and Ports
|Service    |Port (localhost)|
|-----------|---------------|
|API        |8000           |
|Postgres   |5432           |
|Redis      |6379           |
|Mailpit    |8025           |
|SMTP       |1025           |

## Db credentials (for dev only)
|Database       |User       |Password   |
|---------------|-----------|-----------|
|inventory_app  |admin      |password   |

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

