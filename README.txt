GALGAMUWA DS - STORE REQUEST & ISSUE SYSTEM  (PHP 8 + MySQL/MariaDB, XAMPP)

1. XAMPP Control Panel: start Apache and MySQL.
2. Copy this folder to  C:\xampp\htdocs\ds_store
3. Open http://localhost/phpmyadmin -> Import -> choose database.sql -> Go
   (if MySQL has a root password, edit DB_PASS in config.php)
4. Open http://localhost/ds_store/   (LAN: http://<server-ip>/ds_store/)
5. First login:  admin / Admin@123   -> change password (Users > Reset) and create Users & Approvers.
6. For Excel export make sure  extension=zip  is enabled in C:\xampp\php\php.ini (default on).

UPGRADE (v2): new role 'Issuer' (store). If DB already exists, import upgrade_existing_db.sql in phpMyAdmin, then copy the new files over the old ones.
Create an Issuer in Users; set each requesting user's Division so division reports work.
