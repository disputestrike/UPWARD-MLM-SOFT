-- Runs once on first DB init (before the data import 01-upward.sql).
-- Ensures the app's DB users can connect over the container network with a
-- PHP 7.4-compatible auth plugin.

-- Main app connects as root (see lib/config.php).
CREATE USER IF NOT EXISTS 'root'@'%' IDENTIFIED WITH mysql_native_password BY 'root@max05';
GRANT ALL PRIVILEGES ON *.* TO 'root'@'%' WITH GRANT OPTION;

-- Stripe payment code connects as this user (see stripe/constants.php).
CREATE USER IF NOT EXISTS 'upwardint24_upward'@'%' IDENTIFIED WITH mysql_native_password BY ')-XT0aRHK8Ho';
GRANT ALL PRIVILEGES ON `upwardint24_upward`.* TO 'upwardint24_upward'@'%';

FLUSH PRIVILEGES;
