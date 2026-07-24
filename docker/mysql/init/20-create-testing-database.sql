CREATE DATABASE IF NOT EXISTS finance_soft_testing
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

GRANT ALL PRIVILEGES ON finance_soft_testing.*
    TO 'finance'@'%';
