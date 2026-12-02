-- Base dédiée aux tests PHPUnit (exécutée une seule fois, à la création du volume).
CREATE DATABASE IF NOT EXISTS restaurant_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON restaurant_test.* TO 'app'@'%';
FLUSH PRIVILEGES;
