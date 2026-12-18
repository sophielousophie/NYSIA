-- INITIALIZE
-- mariadb --version
-- sudo mariadb

SELECT VERSION(); -- check for VECTOR(TYPE)

CREATE DATABASE assistant_pme
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;


CREATE USER 'assistant_user'@'localhost'
IDENTIFIED BY 'nysia42';

GRANT SELECT, INSERT, UPDATE, DELETE
ON assistant_pme.*
TO 'assistant_user'@'localhost';

FLUSH PRIVILEGES;

exit;
