# Carpeta privada y regla de servidor

Convoca Courses guarda en `wp-content/uploads/convoca-privado/` el material de los cursos de pago,
los informes por alumno y los certificados en PDF. Esa carpeta **no debe servirse por HTTP**: los
ficheros se entregan por endpoints que comprueban matrícula, permiso o código de verificación.

El plugin crea un `.htaccess` con `Require all denied` / `Deny from all` para Apache. nginx no lee
ese fichero, así que cada entorno debe incluir `servidor/nginx-convoca-courses.conf` en su bloque
`server`:

```nginx
location ^~ /wp-content/uploads/convoca-privado/ {
    deny all;
    return 403;
}
```

Comprobación rápida tras desplegar:

```bash
curl -I https://sitio.example/wp-content/uploads/convoca-privado/.htaccess
# Debe responder 403 (o 404), nunca 200.
```

La protección no depende solo del servidor: aunque una regla faltara, los endpoints de descarga
siguen comprobando permisos y los nombres de informe no son enumerables.
