@echo off
TITLE Iniciando Ferresoluciones Porras...

:: 1. Iniciar Apache y MySQL de XAMPP (Ajusta la ruta si XAMPP no está en C:)
echo Iniciando servicios de XAMPP (Apache y MySQL)...
start "" "C:\xampp\apache\bin\httpd.exe"
start "" "C:\xampp\mysql\bin\mysqld.exe"

:: 2. Esperar 10 segundos a que las bases de datos levanten por completo
timeout /t 10 /nobreak > nul

echo Servidores locales listos.
exit