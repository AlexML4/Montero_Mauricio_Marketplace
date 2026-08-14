# Guía de grabación y explicación

## Antes de grabar

1. Inicia PostgreSQL, Laravel en el puerto 8000 y Angular en el 4200.
2. Ejecuta las migraciones y el seeder con una contraseña administrativa definida sólo en `BACKEND/.env`.
3. Carga al menos una URL pública real de Google Drive en un producto desde Administración.
4. Ten abiertas la aplicación, PostgreSQL, el repositorio y el código del backend.

## Video 4 — Frontend

1. Abre la página principal y explica que Angular obtiene el catálogo desde `/api/products`.
2. Escribe parte de un nombre en Buscar, pulsa **Buscar** y después combina la búsqueda con una categoría.
3. Pulsa **Ver detalle** y señala descripción, precio, categoría, existencia e imagen.
4. Registra o inicia sesión. Agrega productos, abre **Carrito**, aumenta y disminuye cantidades, elimina uno y muestra el total.
5. Enseña los formularios de registro y, con administrador, el formulario de productos. Provoca una validación breve con un campo vacío.

## Video 5 — Backend

1. Muestra `routes/api.php`: rutas públicas de autenticación/catálogo y rutas protegidas de pedidos/administración.
2. Muestra `AuthController`: validación, hash del modelo y emisión de un token cuyo valor guardado está cifrado con SHA-256.
3. Muestra `ProductController`: búsqueda, filtro y CRUD. Explica que Eloquent y los parámetros enlazados evitan concatenar entradas en SQL.
4. Muestra `OrderController`: transacción, bloqueo del producto, validación de stock, partidas, precio histórico, total y descuento de existencias.
5. Muestra los modelos, relaciones y migraciones. En PostgreSQL abre `users`, `products`, `orders` y `order_items`.
6. Prueba una ruta sin token y un dato inválido para enseñar respuestas 401/422 comprensibles.

## Video 6 — Google Drive

1. En la cuenta institucional, crea una carpeta del Marketplace y organiza allí las imágenes.
2. Sube una imagen y configura el acceso permitido por la institución. No muestres credenciales.
3. Copia una URL HTTPS pública que entregue la imagen y pégala en **Administración → URL pública de imagen**.
4. Guarda el producto; en PostgreSQL muestra que `productos.imagen_url` contiene sólo la referencia, no el archivo.
5. Abre el catálogo y el detalle para mostrar que el navegador descarga la imagen mediante esa URL.

Si una imagen deja de estar disponible, el producto y el pedido permanecen; la interfaz conserva un espacio de imagen neutro. Corrige el permiso o actualiza `image_url` desde Administración.

## Video 7 — Recorrido de pruebas en orden

1. **Registro inválido:** abre Ingresar → Crear cuenta; deja campos vacíos, usa un correo inválido y contraseñas distintas.
2. **Registro válido:** usa un correo nuevo y una contraseña de ocho o más caracteres. Queda autenticado.
3. **Cierre e inicio:** cierra sesión; intenta abrir el carrito para demostrar la protección; prueba una contraseña incorrecta y luego la correcta.
4. **Consulta:** muestra el catálogo y abre el detalle de un producto.
5. **Búsqueda y filtros:** busca “Laptop”, filtra por Tecnología, limpia filtros y muestra la lista completa.
6. **Carrito:** agrega dos productos, incrementa una cantidad, disminúyela y elimina una partida. Enseña total y existencias.
7. **Carrito vacío:** elimina todo e indica que el botón/servidor no permiten finalizarlo; vuelve a agregar un producto.
8. **Generar pedido:** finaliza la compra y anota el folio. La aplicación abre Mis pedidos.
9. **Persistencia:** recarga, cierra sesión, vuelve a entrar y abre Mis pedidos; el folio y sus partidas siguen allí.
10. **Permisos:** con un cliente intenta acceder a Administración; después entra con el administrador sembrado.
11. **Alta:** crea un producto con categoría, precio, stock y URL real de imagen.
12. **Modificación:** edita nombre, precio o stock y comprueba el cambio en catálogo.
13. **Desactivación:** desactiva el producto y muestra que ya no aparece en el catálogo público, pero permanece en Administración.
14. **Base de datos:** enseña el pedido, sus partidas, total, fecha, usuario y el stock actualizado.

## Video 8 — Implementación

1. Abre GitHub y muestra el repositorio sin `.env`, secretos ni contraseñas.
2. Explica commits separados por función: base de datos/backend, frontend, pruebas/documentación y despliegue.
3. Muestra variables de producción ocultando valores: `APP_ENV`, `APP_DEBUG=false`, `APP_URL`, `FRONTEND_URL` y PostgreSQL.
4. Muestra `public/config.js` con la URL pública del backend y la compilación de Angular.
5. Abre la URL pública, inicia sesión y realiza búsqueda, detalle, carrito, pedido e historial.
6. Enseña en PostgreSQL el pedido recién creado y la referencia de imagen; vuelve a la aplicación para cerrar con la prueba final.

No se ha realizado un despliegue desde este proyecto porque requiere que el propietario elija la plataforma y configure sus credenciales. El código queda preparado para un frontend y API separados o para un único dominio.

## Respuestas técnicas cortas

### Base de datos

- **¿Cómo diseñaste las tablas?** Separé usuarios, categorías, productos, pedidos y partidas para evitar datos repetidos y conservar el historial de compra.
- **¿Qué relaciones existen?** Una categoría tiene productos; un usuario tiene pedidos; un pedido tiene partidas; cada partida puede apuntar al producto original.
- **¿Qué claves foráneas utilizaste?** `usuarios.rol_id`, `productos.usuario_id`, las dos claves de `producto_categoria`, `pedidos.usuario_id`, `detalle_pedido.pedido_id` y `detalle_pedido.producto_id`.
- **¿Cómo garantizas la integridad?** Con claves foráneas, validaciones, una transacción al comprar, bloqueo de stock y restricciones de borrado.

### Backend

- **¿Cómo se comunica el frontend con el backend?** Angular envía solicitudes HTTP JSON a la API de Laravel y agrega un token Bearer cuando la ruta requiere sesión.
- **¿Cómo se conecta el backend con PostgreSQL?** Laravel usa el controlador `pgsql` y las variables `DB_*` del archivo `.env` privado.
- **¿Qué endpoints implementaste?** Registro, login, logout, usuario actual, categorías, catálogo, detalle, CRUD administrativo, crear pedido y consultar mis pedidos.
- **¿Cómo realizas las validaciones?** Laravel valida tipos, formatos, límites, referencias y unicidad; Angular anticipa errores básicos en los formularios.

### Frontend

- **¿Cómo obtienes los productos?** Los solicito a `/api/products`; no están escritos en el HTML.
- **¿Cómo realizas la búsqueda?** Envío texto y categoría como parámetros; Laravel filtra nombre, descripción y categoría en la consulta.
- **¿Cómo funciona el carrito?** Guarda producto y cantidad por usuario en el navegador; al finalizar envía sólo IDs y cantidades, y el backend recalcula precios y total.
- **¿Cómo manejas los formularios?** Uso formularios de Angular con validación básica y muestro también los errores exactos que devuelve la API.

### Seguridad

- **¿Cómo proteges las contraseñas?** El modelo Laravel aplica hash seguro automáticamente; nunca devuelve la contraseña en JSON.
- **¿Cómo evitas SQL Injection?** Uso Eloquent y parámetros enlazados, no concateno texto del usuario dentro del SQL.
- **¿Cómo controlas los permisos?** Un middleware valida el token y otro comprueba el rol administrador para el CRUD.
- **¿Qué validaciones implementaste?** Correo, contraseña, confirmación, campos obligatorios, categorías existentes, precio, stock, URL, cantidades, autenticación y disponibilidad.

### Google Drive

- **¿Por qué las imágenes no se guardan en PostgreSQL?** La base guarda datos y una URL ligera; Drive almacena y entrega el archivo pesado.
- **¿Cómo relacionas una imagen con un producto?** Cada producto tiene el campo `imagen_url`; la API lo presenta al frontend como `image_url`.
- **¿Cómo obtiene la aplicación la imagen?** Angular usa esa referencia como origen de la etiqueta de imagen.
- **¿Qué sucede si deja de estar disponible?** Se oculta la imagen rota y se conserva el producto; un administrador puede corregir la URL.

### Git

- **¿Por qué utilizaste Git?** Para mantener historial, recuperar versiones y demostrar cada avance del examen.
- **¿Qué cambios registraste?** Modelo de datos, API, autenticación, catálogo, carrito, pedidos, administración, imágenes, pruebas y documentación.
- **¿Cómo organizaste tus commits?** Por bloques funcionales pequeños y descriptivos, sin mezclar credenciales ni archivos generados.
