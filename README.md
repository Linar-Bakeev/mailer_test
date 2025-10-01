Mailer example 
Files:
-db.sql — SQL для создания базы данных и таблиц (MySQL/MariaDB)
-db.php — подключение к базе данных через PDO
-upload.php — эндпоинт для загрузки CSV (multipart/form-data, поле file)
-enqueue.php — эндпоинт для создания кампании и постановки всех пользователей в очередь (POST JSON: title, body)
-worker.php — CLI-воркер для обработки ожидающих сообщений (php worker.php)
-example.csv — пример CSV файла (формат: phone,name)

Usage:
1. Импортировать db.sql в MySQL: ```mysql -u root -p < db.sql``` (подставьте свои учетные данные)
2. Отредактируйте db.php, указав свои данные для подключения к БД.
3. Поместите файлы в webroot или запускайте worker.php через CLI.
4. Загрузите CSV через POST multipart на upload.php (поле file).
     ``` curl -F "file=@example.csv" http://yourhost/upload.php```
5. Создайте кампанию:
     ```curl -X POST -H "Content-Type: application/json" -d '{"title":"Test","body":"Hello"}' http://yourhost/enqueue.php```
6. Запустите воркер для обработки очереди:
     ```php worker.php```
