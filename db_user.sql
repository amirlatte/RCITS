CREATE USER IF NOT EXISTS 'rcits_app'@'localhost' IDENTIFIED BY 'RuangCafe#2026';
GRANT SELECT, INSERT, UPDATE, DELETE ON ruangcafe.* TO 'rcits_app'@'localhost';
FLUSH PRIVILEGES;
