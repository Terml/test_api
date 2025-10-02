1) Настройка .env

APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=laravel
DB_PASSWORD=password

CACHE_DRIVER=file
QUEUE_CONNECTION=database
SESSION_DRIVER=file

API_KEY=1234567890

2) Запуск контейнеров

docker-compose up -d --build

3) Создание миграций

docker-compose exec app php artisan migrate:fresh --seed

4) Открытие документации

http://localhost:8000/api-docs

# Список зданий
docker-compose exec app curl -s -H "API-Key: 1234567890" -H "Accept: application/json" "http://localhost/api/buildings"

# Организации в здании (ID=1)
docker-compose exec app curl -s -H "API-Key: 1234567890" -H "Accept: application/json" "http://localhost/api/buildings/1/organizations"

# Виды деятельности
docker-compose exec app curl -s -H "API-Key: 1234567890" -H "Accept: application/json" "http://localhost/api/activities"

# Организации по виду деятельности
docker-compose exec app curl -s -H "API-Key: 1234567890" -H "Accept: application/json" "http://localhost/api/activities/1/organizations"

# Поиск организаций по названию
docker-compose exec app curl -s -H "API-Key: 1234567890" -H "Accept: application/json" "http://localhost/api/search/organizations?q=рога"

# Иерархический поиск по виду деятельности
docker-compose exec app curl -s -H "API-Key: 1234567890" -H "Accept: application/json" "http://localhost/api/search/activities/1/organizations"

# Поиск зданий/организаций в радиусе
docker-compose exec app curl -s -H "API-Key: 1234567890" -H "Accept: application/json" \
"http://localhost/api/search/radius?lat=55.7558&lng=37.6176&radius=5"