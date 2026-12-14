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


-- tester le user, password et les privilèges
exit;
-- mariadb -u assistant_user -p assistant_pme
-- password
SHOW GRANTS FOR 'assistant_user'@'localhost'
exit;

-- se relog sur root
-- sudo mariadb
USE assistant_pme;


-- CREER LES TABLES
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,

    first_name VARCHAR(100),
    last_name VARCHAR(100),

    role ENUM('USER', 'ADMIN') DEFAULT 'USER',
    is_verified BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE documents (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,

    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,

    original_filename VARCHAR(255) NOT NULL,
    storage_path VARCHAR(500) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_size BIGINT UNSIGNED DEFAULT NULL,
    
    indexation_status VARCHAR(30) NOT NULL DEFAULT 'PENDING',

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE document_chunks (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    document_id BIGINT UNSIGNED NOT NULL,

    chunk_index INT UNSIGNED NOT NULL,
    content TEXT NOT NULL,

    embedding VECTOR(1024) NOT NULL,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_chunks_document
        FOREIGN KEY (document_id)
        REFERENCES documents(id)
        ON DELETE CASCADE,

    CONSTRAINT uq_document_chunk
        UNIQUE (document_id, chunk_index)
) ENGINE=InnoDB;


