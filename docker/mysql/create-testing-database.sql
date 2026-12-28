-- Runs once, when the database volume is first created
CREATE DATABASE tekala_testing;
GRANT ALL PRIVILEGES ON tekala_testing.* TO 'tekala'@'%';
