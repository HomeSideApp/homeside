# Prompts para las pantallas web que faltan en Stitch (HomeSide)

Cómo usarlos: en Stitch, dentro del proyecto **Homeside** (`projects/2764483313725490732`), con el design system **HomeSide** seleccionado, pegá cada bloque como prompt. Todas piden escritorio 1280px en claro; para oscuro, generá la variante o repetí el prompt añadiendo "tema oscuro, usando los tokens oscuros del design system" — los tokens del kit ya están cargados en el design system. Los textos en castellano son orientativos: si el diseño propone otro copy, está bien mientras respete el tono de HomeSide.

Referencia de estilo: "Paquete de Componentes (Web)" y las 23 vistas web ya existentes (Roles, Usuarios, Categorías, Productos, Mis Listas, Lista de la Compra, Recetas, Visualizador de Receta, Editor de Receta, Modo Cocina, Gastos…).

---

## Recetas

### 1. Recetas — Colecciones (índice + modal)

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Recetas — Colecciones», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Índice de colecciones del recetario personal. Cabecera con banda inferior: título «Colecciones» (headline-lg), chip «4 colecciones», subtítulo «Organiza tus recetas en colecciones y subcolecciones.», y a la derecha el botón primario «Nueva colección». Debajo, una fila con buscador abierto «Buscar colección…» (ícono de lupa). Grilla de tarjetas de colección (3 columnas): tile con ícono de carpeta, nombre de la colección, ruta de carpetas padre (p. ej. «Recetas › Postres»), línea «12 recetas», y acciones de lápiz (editar) y papelera (eliminar) al pie. Incluí un estado vacío con borde punteado, ícono, título «Sin colecciones todavía», texto de ayuda y CTA «Crear colección». Aparte, mostrá el modal «Nueva colección»: título + botón X, campo «Nombre» (placeholder «Ej. Postres»), select «Colección padre» con «Ninguna (raíz)» y las colecciones existentes, y pie con Cancelar / Guardar.
```

### 2. Recetas — Importar receta

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Recetas — Importar receta», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera contextual: flecha atrás, breadcrumb «Recetas › Importar» y título «Importar receta» (headline-lg). Card centrada con tabs «Desde URL o JSON-LD» y «Cooklang». En la primera: campo URL (placeholder «https://ejemplo.com/receta») o textarea para pegar JSON-LD, y botón primario «Analizar». En la segunda: textarea con el texto Cooklang y el mismo botón. Mostrá el estado de vista previa: card «Receta detectada» con nombre, raciones, tiempos, dificultad, lista de ingredientes (con un badge «Coincide con producto» / «Producto nuevo»), cantidad de pasos y botones «Cancelar» y «Importar receta». Agregá además los estados de carga («Analizando…» con spinner) y de error (alerta destructiva «No pudimos leer la receta» + Reintentar).
```

### 3. Recetas — Generar con IA

```text
Sección de escritorio 1280px, en español, para HomeSide: «Generar receta con IA», pensada para ir dentro del editor de recetas, con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Card con título «Generar receta con IA» y subtítulo «Describí lo que querés cocinar y la IA completa el formulario». Campo textarea grande «¿Qué querés cocinar?» (placeholder «Ej. Tarta de calabaza para 4 raciones, sin gluten…»), campo opcional «Instrucciones extra» (p. ej. «usá productos del catálogo, evitá lácteos»), botón primario «Generar receta» y nota al pie con el proveedor de IA activo. Mostrá también el estado cargando (botón con spinner «Generando…» y líneas skeleton) y el de error (alerta destructiva «No se pudo generar la receta» con botón «Reintentar»), y el estado con resultado: resumen «Receta generada» con nombre, raciones, ingredientes detectados y botón «Aplicar al editor».
```

### 4. Recetas — Modal «Añadir a la lista de la compra»

```text
Modal sobre el Visualizador de Receta (escritorio 1280px), en español, para HomeSide, con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Título «Añadir a la lista de la compra» + botón X. Contenido: select «Lista de destino» (con las listas del hogar y la personal), stepper «Raciones a cocinar» con el número de la receta y el texto de ayuda «Se escalan las cantidades de los ingredientes», y una lista de ingredientes con checkbox (todos marcados por defecto) mostrando nombre y cantidad escalada; los opcionales aparecen deshabilitados o con la nota «opcional — no se añade». Al pie, aviso «Se añadirán 7 productos a Compra semanal» y botones Cancelar / Añadir a la lista.
```

## Listas

### 5. Listas — Editar lista

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Listas — Editar lista», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera contextual con flecha atrás, breadcrumb «Mis listas › Editar» y título con el nombre de la lista (headline-lg). Card centrada (max-w-2xl) con los campos: «Nombre de la lista», «Descripción (opcional)», «Icono» (grilla de los 6 íconos del kit: cesta, casa, carpa, candado, cubiertos, destellos), «Foto de portada (opcional)» con vista previa y botones «Cambiar foto» / «Quitar». Al final, una zona de peligro con borde destructivo: «Eliminar lista», texto «Esta acción no se puede deshacer» y botón destructivo «Eliminar lista». Pie con Cancelar y Guardar cambios.
```

---

## Administración

### 6. Editar usuario

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Usuarios — Editar usuario», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera contextual con flecha atrás, breadcrumb «Usuarios › Editar», título «Editar usuario» (headline-lg) y un chip con el nombre del usuario. Card centrada (max-w-3xl): sección «Datos de la cuenta» con Nombre y Email (2 columnas); sección «Roles de plataforma» con las tarjetas-checkbox de los roles asignables (misma grilla 2x2 de «Crear usuario», con descripción por rol); sección «Puede crear hogares» con select («Delegar al plan» / «No permitir») y texto de ayuda; pie con Cancelar y Guardar cambios. Incluí también el estado de usuario de sistema/solo lectura (campos deshabilitados con nota).
```

### 7. Editar rol

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Roles — Editar rol», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera contextual con flecha atrás, breadcrumb «Roles › Editar», título «Editar rol» con chip del nombre del rol y chip «N permisos seleccionados». Card con fila de dos campos: «Nombre del rol» y «Filtrar permisos». Acordeón de módulos de permisos con contador «marcados/total» y «Seleccionar todo», cada permiso como tarjeta-checkbox con título y descripción (como «Crear rol»), con algunos marcados. Pie sticky: «11 módulos disponibles · N permisos marcados», Cancelar y Guardar cambios. Agregá además el estado de rol de sistema: campos y checkboxes deshabilitados con chip «Sistema» y botón «Volver».
```

### 8. Configuración IA — Proveedores (admin)

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Configuración IA — Proveedores», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera con banda: título «Configuración IA» (headline-lg), chip de conteo «3 proveedores», subtítulo «Proveedores de IA disponibles para los agentes de la plataforma.» y botón primario «Nuevo proveedor». Tabla con columnas: Nombre (con tile de ícono), Proveedor (OpenAI, Anthropic, Gemini…), Modelo por defecto, Estado (pill «Activo»/«Inactivo»), Prioridad y Acciones (editar/eliminar); un selector de proveedor por defecto arriba a la derecha. Incluí el modal «Nuevo proveedor»: Nombre, Tipo (select), Modelo, URL base, API key (input tipo password con «Probar conexión»), interruptor Activo y Cancelar/Guardar. Estado vacío con CTA si no hay proveedores.
```

### 9. Uso de IA (admin)

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Configuración IA — Uso», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera con banda: título «Uso de IA», subtítulo «Consumo de los agentes inteligentes por usuario y por día», y a la derecha un selector de periodo («Últimos 7 días»). Fila de tarjetas resumen (Llamadas totales, Tokens de entrada, Tokens de salida, Coste estimado) con número grande y comparativa. Debajo tabla con columnas: Fecha, Usuario, Agente, Llamadas, Tokens, Coste, con paginación; y un gráfico de barras simple de consumo por día a la izquierda o arriba de la tabla. Estado vacío «Sin consumo en el periodo».
```

### 10. Traducciones (admin)

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Traducciones», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera con banda: título «Traducciones» (headline-lg), chip de conteo, subtítulo «Textos de interfaz traducidos por idioma», y a la derecha el botón primario «Nueva traducción». Fila de filtros: buscador «Buscar clave o texto…», select de idioma («Español», «Inglés») y selector de estado (Todos / Pendiente / Revisado). Tabla con columnas Clave (en mono), Español, Inglés, Estado (pill «Revisado» accent / «Pendiente» warning) y Acciones (editar); incluye una fila en edición con dos inputs y botones Cancelar/Guardar en línea. Modal de edición con Clave, idioma, Texto y Estado. Estado vacío con CTA.
```

### 11. Registros de cuentas — índice (admin)

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Registros — Cuentas», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera con banda: título «Registros» (headline-lg), chip de conteo «4 pendientes», subtítulo «Cuentas en espera de aprobación o rechazo.» y a la derecha un botón secundario «Ajustes de registro» con ícono de ajustes. Tabs a la izquierda: «Pendientes (4)», «Aprobadas», «Rechazadas», «Bloqueadas»; buscador a la derecha. Tabla con columnas: Usuario (avatar con inicial + nombre), Email, Proveedor (Local/Google), Solicitada, Estado (pill «Pendiente» warning / «Aprobada» accent / «Rechazada» destructiva / «Bloqueada») y Acciones (aprobar con check, rechazar con X, ver detalle). Modal de rechazo con motivo obligatorio y Cancelar/Rechazar. Estado vacío «No hay cuentas pendientes».
```

### 12. Registros de cuentas — ajustes de política (admin)

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Registros — Ajustes», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera contextual con flecha atrás, breadcrumb «Registros › Ajustes» y título «Ajustes de registro». Card centrada (max-w-2xl) con tres selectores, uno por canal — «Contraseña (web)», «API» y «Google» — cada uno con opciones «Aprobación requerida», «Abierto (sin aprobación)» y «Deshabilitado», y un texto de ayuda por canal. Debajo, sección «Bloqueos de identidad» con una lista de emails/identidades bloqueadas con botón «Quitar» y un campo para añadir una nueva. Pie con Cancelar y Guardar cambios; toast de confirmación.
```

### 13. Planes (admin)

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Planes», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera con banda: título «Planes» (headline-lg), chip de conteo, subtítulo «Planes de suscripción y sus límites.» y botón primario «Nuevo plan». Grilla de tarjetas de plan (3 columnas): nombre, precio mensual/anual, estado (pill), lista de límites con íconos (hogares propios, almacenamiento, IA al mes) y acciones editar/eliminar. Incluí estado vacío. Modal «Nuevo plan»: Nombre, Precio mensual, Precio anual, límites numéricos y Cancelar/Guardar. Nota: si el módulo SaaS no está activo, mostrar estado vacío con texto «Los planes llegarán con la suscripción».
```

### 14. Productos personales (admin)

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Productos personales», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera con banda: título «Productos personales» (headline-lg), chip de conteo, subtítulo «Productos creados por usuarios pendientes de revisión.» y buscador a la derecha. Tabla con columnas: Nombre, Categoría (chip con punto de color), Creador, Veces usado, Estado (pill «Pendiente» / «Aprobado» / «Rechazado») y Acciones (promover al catálogo, aprobar, rechazar). Modal «Promover a producto del catálogo»: campos Nombre, Categoría (select), Icono (grilla), Notas y Cancelar/Promover. Estado vacío «No hay productos personales pendientes».
```

### 15. Productos personales — Promover

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Productos personales — Promover», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera contextual con flecha atrás, breadcrumb «Productos personales › Promover» y título «Promover al catálogo». Card centrada (max-w-2xl) con el producto de origen resumido arriba (nombre, creador, uso), campos: Nombre en catálogo, Categoría (select con punto de color), Icono (grilla de íconos con buscador), Descripción corta y un interruptor «Visible para todos los hogares». Pie con Cancelar y Promover.
```

### 16. Job Monitoring — Jobs

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Job Monitoring — Jobs», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera con banda: título «Jobs» (headline-lg), chip de conteo, subtítulo «Colas y trabajos en segundo plano.» y botón secundario «Actualizar». Tabs a la izquierda: «Todos», «En cola», «Ejecutando», «Fallidos», «Completados»; a la derecha buscador y selector de cola. Tabla con columnas: Job (nombre en mono), Cola (pill), Estado (pill pending/ejecutando/fallido/completado), Intentos, Duración y Acciones (ver detalle, reintentar). Modal de confirmación para reintentar. Estado vacío «No hay jobs en esta cola».
```

### 17. Job Monitoring — Dashboard

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Job Monitoring — Resumen», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera con banda: título «Monitor de jobs» (headline-lg), subtítulo «Estado de las colas y los workers en tiempo real.» y selector de rango. Primera fila: cuatro tarjetas KPI (En cola, Ejecutando, Fallidos hoy, Tiempo medio) con número grande y un ícono en tile. Debajo, dos columnas: a la izquierda una tabla compacta «Últimos fallos» (job, cola, hace cuánto, acción «Ver»); a la derecha una card «Workers» con lista de workers (nombre, cola, estado con punto verde/gris, último latido).
```

### 18. Job Monitoring — Detalle de job

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Job Monitoring — Detalle de job», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera contextual con flecha atrás, breadcrumb «Jobs › Detalle» y título con el nombre del job en mono (headline-lg) más una pill de estado. Card de metadatos en dos columnas (Cola, Intentos, Duración, Creado, Iniciado, Finalizado, ID). Debajo una card «Payload» y otra «Error / traza» con bloques de código monoespaciado sobre fondo secondary, con botón «Copiar». Si el job falló, botón destructivo «Reintentar» a la derecha del título.
```

---

## Economía

### 19. Cuentas — índice

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Economía — Cuentas», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera con banda: título «Cuentas» (headline-lg), chip de conteo, subtítulo «Cuentas y saldos del hogar.» y botón primario «Nueva cuenta». Fila de búsqueda a la izquierda y selector de tipo a la derecha. Grilla de tarjetas de cuenta (3 columnas): nombre con tile de ícono, tipo (pill), saldo grande en `tabular-nums` (mono), titular y acciones editar/ver. Estado vacío con CTA «Crear cuenta».
```

### 20. Cuenta — crear / editar

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Economía — Nueva cuenta» (y su variante «Editar cuenta»), con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera contextual con flecha atrás, breadcrumb «Cuentas › Nueva» y título «Nueva cuenta». Card centrada (max-w-2xl) con: Nombre, Tipo (select: efectivo, banco, tarjeta, ahorro…), Saldo inicial (input numérico con sufijo €), Moneda (select), Titular (select de miembros del hogar), Color (fila de swatches con nombres) y un interruptor «Incluir en el total del hogar». Pie con Cancelar y Guardar cuenta.
```

### 21. Cuenta — detalle

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Economía — Detalle de cuenta», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera contextual con flecha atrás, breadcrumb «Cuentas › Detalle», título de la cuenta (headline-lg) con pill de tipo y botón «Editar». Tarjeta resumen con el saldo actual en grande (mono), ingresos y gastos del mes. Debajo, tabla de movimientos de la cuenta (Fecha, Concepto, Categoría con punto de color, Importe con signo y color) con paginación y estado vacío «Sin movimientos».
```

### 22. Métodos de pago — índice

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Economía — Métodos de pago», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera con banda: título «Métodos de pago» (headline-lg), chip de conteo, subtítulo «Cómo se pagan los gastos del hogar.» y botón primario «Nuevo método». Tabla con columnas: Nombre (con ícono), Tipo (Efectivo, Tarjeta, Transferencia…), Últimos dígitos, Titular, Estado y Acciones (editar, eliminar). Modal «Nuevo método de pago»: Nombre, Tipo (select), Últimos dígitos, Titular y Cancelar/Guardar. Estado vacío con CTA.
```

### 23. Importar extracto — subir

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Economía — Importar extracto», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera contextual con flecha atrás, breadcrumb «Economía › Importar» y título «Importar extracto bancario». Card centrada (max-w-2xl) con zona de arrastrar y soltar grande (borde punteado, ícono de subir, «Arrastrá el archivo o hacé clic para elegirlo», formatos aceptados CSV/OFX/PDF) con estado de archivo cargado (nombre, tamaño, botón quitar), select «Cuenta de destino» y botón primario «Analizar movimientos». Mostrá estado de carga con progress bar y un estado de error destructivo.
```

### 24. Importar extracto — revisar

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Economía — Revisar importación», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera con banda: título «Revisar importación» (headline-lg), chip «24 movimientos» y subtítulo con la cuenta de destino. Barra de resumen: total detectado, seleccionados, duplicados ignorados. Tabla de movimientos con checkbox por fila, Fecha, Concepto editable en línea, Categoría (select con punto de color), Importe (mono, alineado a la derecha) y una pill «Duplicado» en warning. Pie sticky: «1.240,50 € seleccionados», botones Cancelar e «Importar 18 movimientos».
```

### 25. Gastos personales

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Economía — Gastos personales», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera con banda: título «Mis gastos» (headline-lg), chip del total del mes y botón primario «Nuevo gasto». Fila de filtros: buscador, tabs «Todos | Personales | Del hogar» a la izquierda y selector de mes a la derecha. Tarjeta de total mensual con barra de presupuesto. Debajo la tabla de movimientos (Fecha, Concepto, Categoría con punto de color, Ámbito pill, Importe mono) con paginación, siguiendo la tabla del kit. Estado vacío con CTA.
```

### 26. Detalle de gasto

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Economía — Detalle de gasto», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera contextual con flecha atrás, breadcrumb «Gastos › Detalle» y título del concepto (headline-lg) más importe grande a la derecha (mono, tabular-nums). Card con el resumen: fecha, categoría (chip con punto de color), cuenta, método de pago, quién lo pagó, ámbito (hogar o personal), notas. Si hay participantes, card «Reparto» con filas por miembro y su parte. Acciones: Editar (secundario) y Eliminar (destructivo, abre modal de confirmación).
```

---

## Hogares

### 27. Crear hogar

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Hogares — Nuevo hogar», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera contextual con flecha atrás, breadcrumb «Hogares › Nuevo» y título «Nuevo hogar». Card centrada (max-w-2xl) con: Nombre del hogar, Descripción (opcional), Color (fila de swatches con nombres), Foto de portada (opcional, vista previa + elegir/quitar) y un bloque «Módulos» con interruptores para Recetas, Listas, Economía y Contactos. Pie con Cancelar y Crear hogar.
```

### 28. Asistente de hogar nuevo (wizard)

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Hogares — Asistente», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera con banda y StepFlow horizontal de 4 pasos («Datos», «Módulos», «Miembros», «Listo»), el paso actual resaltado. Card central con el contenido del paso: en «Datos» los campos nombre y descripción; en «Módulos» tarjetas-checkbox de módulos con descripción; en «Miembros» un campo para invitar por email con lista de invitados; en «Listo» un resumen con ícono de check grande y CTA «Ir al hogar». Pie sticky con Anterior (secundario) y Siguiente / Finalizar (primario).
```

### 29. Seleccionar hogar

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Hogares — Elegir hogar», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera con banda: título «¿Con qué hogar querés entrar?» (headline-lg) y subtítulo. Grilla centrada de tarjetas de hogar (2 columnas) con portada o ícono, nombre, número de miembros y pill «Activo» en el hogar actual (tarjeta con borde primario de 2px). Debajo de la grilla, CTA secundario «Crear un hogar nuevo». Estado vacío con ilustración simple, «Todavía no tenés hogares» y botón primario «Crear hogar».
```

### 30. Detalle de hogar

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Hogares — Detalle», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera con la portada del hogar (o degradado del color del hogar), nombre en headline-lg, chip de miembros y botones «Ajustes del hogar» y «Invitar miembro». Debajo, fila de tarjetas de módulos activos (Recetas, Listas, Economía, Contactos) con conteo y acceso directo. Después, dos columnas: «Miembros» con lista (avatar, nombre, rol, acciones) a la izquierda y «Actividad reciente» con líneas de fecha y descripción a la derecha.
```

### 31. Dashboard del hogar

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Dashboard del hogar», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera con banda: título «Hola, {nombre}» (headline-lg), subtítulo con el nombre del hogar y selector de hogar a la derecha. Fila de tarjetas KPI (Listas activas, Pendientes de comprar, Gastos del mes, Recetas). Rejilla de dos columnas: «Lista en curso» con barra de progreso y los próximos 4 ítems pendientes; «Últimos gastos» con tres filas (concepto, categoría, importe); «Receta del día» como tarjeta tipo media card con badge de dificultad; y una card «Tareas rápidas» con dos CTA. Estado vacío del dashboard: ilustración, «Tu hogar está listo», checklist de 3 pasos.
```

### 32. Configuración IA del hogar

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Hogar — Configuración IA», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera contextual con flecha atrás, breadcrumb «Ajustes del hogar › Configuración IA» y título «Configuración IA». Card centrada (max-w-2xl) con: proveedor de IA del hogar (select), modelo por defecto (select), interruptor «Permitir sugerencias en listas», interruptor «Permitir recetas con IA» y campo «Instrucciones del hogar» (textarea) con texto de ayuda. Aviso informativo si el hogar no tiene proveedor configurado. Pie con Cancelar y Guardar.
```

### 33. Contactos del hogar (índice)

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Hogar — Contactos», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera con banda: título «Contactos del hogar» (headline-lg), chip de conteo, subtítulo «Directorio compartido del hogar.» y botón primario «Nuevo contacto». Fila con buscador a la izquierda y tabs «Todos | Favoritos» a la derecha. Tabla con columnas: Nombre (avatar con inicial + nombre), Email, Teléfono, Etiquetas (chips), Estado y Acciones (ver, editar, eliminar). Estado vacío con CTA.
```

---

## Contactos (personales)

### 34. Contactos — índice

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Contactos — Índice», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera con banda: título «Contactos» (headline-lg), chip de conteo, subtítulo «Tu libreta personal de contactos.» y botones secundarios «Fuentes» y primario «Nuevo contacto». Fila con buscador, tabs «Todos | Personales | Del hogar» y selector de etiqueta. Tabla con columnas: Nombre (avatar + nombre), Email, Teléfono, Etiquetas (chips), Origen (pill «Local»/«Google»/«CardDAV») y Acciones (ver, editar, eliminar).
```

### 35. Contacto — detalle

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Contactos — Detalle», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera contextual con flecha atrás, breadcrumb «Contactos › Detalle», avatar grande con inicial, nombre (headline-lg), etiquetas como chips y acciones Editar y Eliminar. Debajo, dos columnas: card «Datos» con email, teléfono, dirección, notas; card «Origen» con la fuente de sincronización y fecha de última actualización. Si hay duplicados candidatos, aviso con botón «Revisar duplicados».
```

### 36. Contacto — editar / crear

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Contactos — Editar contacto», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera contextual con flecha atrás, breadcrumb «Contactos › Editar» y título «Editar contacto». Card centrada (max-w-2xl) con: Nombre, Email, Teléfono, Dirección, Etiquetas (combobox con chips), Notas (textarea) y un bloque «Compartir con el hogar» con interruptor. Pie con Cancelar y Guardar cambios.
```

### 37. Fuentes de contactos

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Contactos — Fuentes», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera contextual con flecha atrás, breadcrumb «Contactos › Fuentes» y título «Fuentes de contactos» con botón primario «Conectar fuente». Lista de tarjetas de fuente (ícono, nombre, tipo Google/CardDAV/Local, estado con punto, última sincronización, contador de contactos) con acciones «Sincronizar ahora» y «Desconectar». Modal «Conectar fuente»: Tipo (select), Nombre, URL del servidor, usuario y contraseña (o botón «Conectar con Google»). Estado vacío con CTA.
```

### 38. Duplicados de contactos

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Contactos — Duplicados», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera contextual con flecha atrás, breadcrumb «Contactos › Duplicados» y título «Posibles duplicados». Lista de grupos de duplicados (tarjetas): dos o tres contactos lado a lado con avatar, nombre, email y teléfono, con el candidato principal resaltado. Botones por grupo: «Combinar» (primario) y «No son duplicados» (secundario). Pie de página: contador «3 grupos» y botón «Revisar uno por uno». Estado vacío «No hay duplicados».
```

---

## Asistente IA

### 39. Asistente — inicio

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Asistente», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera con banda: título «Asistente» (headline-lg), subtítulo «Preguntá sobre tus listas, recetas y gastos» y a la derecha chip del proveedor activo. Card central con textarea grande «Escribí tu mensaje…» y botón primario «Enviar» (con ícono de enviar), más tres sugerencias en chips («¿Qué tengo que comprar esta semana?», «Sugerime una receta con lo que tengo», «¿Cuánto gastamos en supermercado?»). Debajo, sección «Conversaciones recientes» con lista de tarjetas (título, extracto, hace cuánto). Estado vacío con ilustración y CTA.
```

### 40. Asistente — conversación

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Asistente — Conversación», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera contextual con flecha atrás, breadcrumb «Asistente › Conversación» y título del hilo. Área de mensajes tipo chat en una card: burbujas del usuario alineadas a la derecha con fondo accent, respuestas del asistente a la izquierda con fondo secondary, avatar circular con inicial, bloques de código mono si los hay, y estados «Escribiendo…» con puntos animados. Al pie, composer fijo: textarea de una línea creciente, botón de adjuntar y botón primario «Enviar». Mostrá también una tarjeta de propuesta de acción con botones «Aceptar» y «Descartar».
```

### 41. Asistente — propuestas

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Asistente — Propuestas», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Cabecera con banda: título «Propuestas» (headline-lg), chip «2 pendientes», subtítulo «Acciones que el asistente quiere aplicar por vos». Lista de tarjetas de propuesta: tipo de acción (pill), título, resumen del cambio (de/para), conversación de origen, fecha y botones «Aceptar» (primario) y «Descartar» (secundario); las ya resueltas en una segunda sección como historial atenuado. Modal de confirmación al aceptar; estado vacío «No hay propuestas pendientes».
```

---

## Autenticación

### 42. Iniciar sesión (dos pasos)

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Iniciar sesión», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Layout de dos columnas: a la izquierda panel con fondo primario y el logo HomeSide, una frase corta («Tu hogar, en orden») y una ilustración simple; a la derecha, card centrada con: título «Iniciar sesión», subtítulo, botón «Continuar con Google» (secundario con el logo), separador «o», campo Email, campo Contraseña con ícono de ver, enlace «¿Olvidaste tu contraseña?» y botón primario «Iniciar sesión». Mostrá también el segundo paso («Verificación en dos pasos»): ícono de escudo, texto «Ingresá el código de 6 dígitos de tu app de autenticación», InputOTP de 6 casillas, enlace «Usar un código de recuperación» y botón primario «Verificar».
```

### 43. Registro

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Crear cuenta», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Mismo layout de dos columnas que «Iniciar sesión» (panel primario a la izquierda con logo y frase). A la derecha card con: título «Crear cuenta», subtítulo, botón «Continuar con Google», separador «o», campos Nombre, Email y Contraseña (con ícono de ver) y texto de requisitos, botón primario «Crear cuenta» y pie «¿Ya tenés cuenta? Iniciá sesión». Debajo del formulario, aviso informativo si el registro requiere aprobación del administrador.
```

### 44. Verificación de email / configuración de OTP

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Verificación en dos pasos», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Card centrada (max-w-md) con: ícono circular con escudo, título «Configurá tu verificación en dos pasos», subtítulo «Escaneá el código con tu app de autenticación», un recuadro con el código QR y la clave manual en mono con botón «Copiar», InputOTP de 6 casillas para confirmar, botón primario «Activar» y enlace «Hacerlo más tarde». Mostrá también la variante «Códigos de recuperación»: lista de 8 códigos en una grilla de dos columnas con botones «Copiar» y «Ya los guardé».
```

### 45. Recuperación de contraseña / OTP

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Recuperar acceso», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Card centrada (max-w-md) con: ícono circular con llave, título «Recuperar acceso», subtítulo «Te enviamos un código para confirmar que sos vos», campo Email, botón primario «Enviar código», enlace «Volver a iniciar sesión». Mostrá además el paso de código: InputOTP de 6 casillas, texto «Código enviado a {email}», botón primario «Verificar» y enlace «Reenviar código» con cuenta atrás.
```

### 46. Invitación / establecer contraseña

```text
Pantalla de escritorio 1280px, en español, para HomeSide: «Aceptar invitación», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Card centrada (max-w-md) con: ícono circular de sobre, título «Te invitaron a HomeSide», subtítulo con el nombre del hogar y del invitador, campos Nombre y Contraseña (con requisitos), botón primario «Aceptar invitación» y enlace «Ya tengo cuenta». Variante «Enlace de invitación»: campo Email, texto de ayuda, botón primario «Continuar» y la misma tarjeta de confirmación enviada.
```

---

## Varios

### 47. Buscador de modelos del catálogo

```text
Componente/diálogo de escritorio, en español, para HomeSide: «Buscar modelo», con el estilo del Paquete de Componentes (Web) y el design system HomeSide. Modal (max-w-lg) con: título «Elegir modelo», buscador «Buscar por nombre, proveedor o capacidad…», lista agrupada por proveedor con opción seleccionada (check a la derecha, fondo secondary/60), cada ítem con nombre del modelo, chip de proveedor y descripción corta de capacidades; estado vacío «Sin resultados»; pie con Cancelar y Seleccionar.
```
