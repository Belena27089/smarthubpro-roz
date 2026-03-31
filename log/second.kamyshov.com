19.07.2023 07:15 => second.kamyshov.com /// webdomain.plain|||An error occurred while working with websites. Syntax error:  'nginx: [emerg] cannot load certificate "/var/www/httpd-cert/www-root/second.kamyshov.com.crtca": BIO_new_file() failed (SSL: error:02001002:system library:fopen:No such file or directory:fopen('/var/www/httpd-cert/www-root/second.kamyshov.com.crtca','r') error:2006D080:BIO routines:BIO_new_file:no such file)
nginx: configuration file /etc/nginx/nginx.conf test failed
'
19.07.2023 07:19 => second.kamyshov.com /// site.edit|||Name with 'second.kamyshov.com' already exists
19.07.2023 07:20 => second.kamyshov.com /// site.edit|||Name with 'second.kamyshov.com' already exists
