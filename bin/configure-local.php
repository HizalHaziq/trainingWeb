<?php

// Generates local credentials once. No passwords are printed or tracked.
declare(strict_types=1);

$root = dirname(__DIR__);
chdir($root);
umask(0077);

if (file_exists('.env') || file_exists('.env.testing') || file_exists('.runtime/mysql.env')) {
    fwrite(STDERR, "Local configuration already exists. Existing credentials were preserved.\n");
    exit(1);
}

@mkdir('.runtime/mysql-init', 0700, true);
chmod('.runtime', 0700);
$appPassword = bin2hex(random_bytes(24));
$testPassword = bin2hex(random_bytes(24));
$rootPassword = bin2hex(random_bytes(32));
$template = file_get_contents('.env.example');
file_put_contents('.env', str_replace('DB_PASSWORD=', 'DB_PASSWORD='.$appPassword, $template));
file_put_contents('.env.testing', str_replace(
    ['APP_ENV=local', 'APP_DEBUG=true', 'DB_DATABASE=company_training', 'DB_USERNAME=training_app', 'DB_PASSWORD='],
    ['APP_ENV=testing', 'APP_DEBUG=false', 'DB_DATABASE=company_training_testing', 'DB_USERNAME=training_test', 'DB_PASSWORD='.$testPassword],
    $template,
));
file_put_contents('.runtime/mysql.env', "MYSQL_ROOT_PASSWORD=$rootPassword\nMYSQL_DATABASE=company_training\nMYSQL_USER=training_app\nMYSQL_PASSWORD=$appPassword\n");
file_put_contents('.runtime/mysql-init/01-testing.sql', "CREATE DATABASE IF NOT EXISTS company_training_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\nCREATE USER IF NOT EXISTS 'training_test'@'%' IDENTIFIED BY '$testPassword';\nGRANT ALL PRIVILEGES ON company_training_testing.* TO 'training_test'@'%';\n");
// Entrypoint reads SQL as the container's mysql user. The parent directory is private.
chmod('.runtime/mysql-init', 0755);
chmod('.runtime/mysql-init/01-testing.sql', 0644);
echo "Generated .env, .env.testing and private local MySQL initialization files.\n";
