# Seguridad y privacidad

Los datos corporales y los informes pueden contener datos de salud sensibles. Diseñar para privacidad por defecto.

## Obligatorio
- Autenticación robusta, sesiones seguras, cierre de sesión y protección CSRF según modo Sanctum.
- Autorización por propietario en cada recurso, incluidas descargas y vínculos documento-medición.
- Validación backend y límites de tamaño, extensión y MIME real de archivos.
- Guardar documentos en disco privado, nunca en `public/` ni accesibles por URL directa.
- Generar nombres internos aleatorios, evitar traversal, servir archivos mediante controlador autorizado.
- HTTPS en producción, cookies `Secure`, `HttpOnly`, `SameSite` según despliegue.
- Rate limiting de login y subida; mensajes que no revelen datos de otros usuarios.
- Nunca guardar claves o tokens en Git, frontend, logs ni excepciones visibles.
- Evitar registrar datos corporales o documentos completos en logs.
- Backups protegidos, política de retención y procedimiento de borrado/exportación.
- Pruebas de acceso cruzado entre dos usuarios y de archivos maliciosos.

## Privacidad y normativa
Para uso personal local, minimizar datos y exposición. Si se publica para terceros, revisar obligaciones aplicables del RGPD y condiciones de tratamiento antes del lanzamiento. No afirmar cumplimiento legal automático.

## IA futura
Consentimiento informado antes de enviar datos a terceros; minimización y opción de desactivar. Nunca transmitir informes completos por defecto. Recomendaciones no sustituyen atención médica.
