# MelvinStore

Proyecto académico de tienda de tecnología desarrollado en PHP con arquitectura MVC y base de datos MariaDB/MySQL.

## Requisitos
- XAMPP (Apache y MySQL/MariaDB).
- PHP 7.4 o superior.
- Composer.

## Instalación local
1. Copia la carpeta `MVC` dentro de `C:\xampp\htdocs\`.
2. Crea la base de datos `melvinstore` e importa el archivo SQL entregado por el equipo.
3. Copia `parameters.env.example` y renombra la copia a `parameters.env`.
4. Completa la configuración local de la base de datos y los servicios que utilices. No publiques `parameters.env`.
5. Desde una terminal ubicada en `MVC`, ejecuta `composer install`.
6. Abre `http://localhost/MVC/index.php`.

## Seguridad para GitHub
No se incluyen `parameters.env` ni `vendor/`. No publiques contraseñas, claves privadas ni datos personales. `parameters.env.example` contiene nombres de variables y valores de ejemplo.

## Alcance
Este repositorio contiene MelvinStore. Se excluyó el módulo de vehículos porque corresponde a otra práctica académica.
