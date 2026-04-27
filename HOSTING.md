# Mini-Drop hosting notes

Mini-Drop does not set its own file-size limit. Real upload limits are controlled by PHP and the web server before `upload.php` starts.

Included defaults:

- `.user.ini` works on many PHP-FPM/CGI shared hostings.
- `.htaccess` has `php_value` settings only inside `<IfModule mod_php.c>`, so it applies to Apache mod_php without breaking PHP-FPM.
- `serve.ps1` starts the local PHP server with upload limits disabled.

If uploads still fail with `upload_max_filesize`, change these values in the hosting control panel or server config:

```ini
upload_max_filesize = 0
post_max_size = 0
max_file_uploads = 50
memory_limit = 1024M
```

Some hostings do not allow unlimited uploads and will cap these values. On Nginx, the server may also need:

```nginx
client_max_body_size 0;
```
