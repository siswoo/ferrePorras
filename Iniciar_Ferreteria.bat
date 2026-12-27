@echo off
title Servidor Ferreteria Pauna
echo =======================================================
echo INICIANDO SERVICIOS DE FERRETERIA PAUNA...
echo =======================================================

:: 1. Iniciar Apache y MySQL de XAMPP de forma silenciosa
start "" "C:\xampp\mysql_start.bat"
start "" "C:\xampp\apache_start.bat"

:: 2. Iniciar el Bot de WhatsApp en Node.js
cd /d C:\xampp\htdocs\ferreteria1\bot-whatsapp
start /min node index.js

:: 3. Esperar 3 segundos a que carguen los servidores y abrir Chrome
timeout /t 3 /nobreak > nul
start chrome http://localhost/ferreteria1

echo =======================================================
echo SISTEMA LISTO Y OPERATIVO EN PANTALLA.
echo =======================================================