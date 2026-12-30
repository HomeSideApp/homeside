<?php

return [

    'groups' => [
        'admin' => 'Admin',
        'contacts' => 'Contactos',
        'dashboard' => 'Dashboard',
        'economy' => 'Economía',
        'households' => 'Hogares',
        'inventory' => 'Inventario',
        'job_monitoring' => 'Job Monitoring',
        'lists' => 'Listas',
        'products' => 'Productos',
        'recipes' => 'Recetas',
        'registrations' => 'Registros',
        'tasks' => 'Tareas',
        'saas' => 'SaaS',
    ],

    'items' => [
        'saas.plans.index' => [
            'title' => 'Ver planes de SaaS',
            'description' => 'Ver planes de SaaS',
        ],
        'saas.billing.index' => [
            'title' => 'Ver facturación de SaaS',
            'description' => 'Ver facturación de SaaS',
        ],
        'saas.upgrade.store' => [
            'title' => 'Iniciar una mejora de plan',
            'description' => 'Iniciar una mejora de plan',
        ],
        'saas.redeem.store' => [
            'title' => 'Canjear un código de promoción',
            'description' => 'Canjear un código de promoción de SaaS',
        ],
        'admin.saas.billing.view' => [
            'title' => 'Ver facturación SaaS (admin)',
            'description' => 'Ver facturación de SaaS (admin)',
        ],
        'admin.saas.plans.manage' => [
            'title' => 'Gestionar planes SaaS (admin)',
            'description' => 'Gestionar planes de SaaS (admin)',
        ],
        'admin.saas.grants.manage' => [
            'title' => 'Gestionar grants SaaS (admin)',
            'description' => 'Gestionar grants de SaaS (admin)',
        ],
        'admin.saas.promotions.manage' => [
            'title' => 'Gestionar promociones SaaS (admin)',
            'description' => 'Gestionar promociones de SaaS (admin)',
        ],
        'admin.ai-providers' => [
            'title' => 'Ver proveedores IA globales',
            'description' => 'Ver proveedores IA globales',
        ],
        'admin.ai-providers.default' => [
            'title' => 'Marcar proveedor IA global predeterminado',
            'description' => 'Marcar proveedor IA global como predeterminado',
        ],
        'admin.ai-providers.destroy' => [
            'title' => 'Eliminar proveedores IA globales',
            'description' => 'Eliminar proveedores IA globales',
        ],
        'admin.ai-providers.store' => [
            'title' => 'Crear proveedores IA globales',
            'description' => 'Crear proveedores IA globales',
        ],
        'admin.ai-providers.test' => [
            'title' => 'Probar conexión de proveedores IA globales',
            'description' => 'Probar conexión de proveedores IA globales',
        ],
        'admin.ai-providers.test-config' => [
            'title' => 'Probar configuración de proveedores IA globales',
            'description' => 'Probar configuración de proveedores IA globales sin guardar',
        ],
        'admin.ai-providers.update' => [
            'title' => 'Actualizar proveedores IA globales',
            'description' => 'Actualizar proveedores IA globales',
        ],
        'admin.ai-settings.global-prompt' => [
            'title' => 'Actualizar prompt global IA',
            'description' => 'Actualizar prompt global IA',
        ],
        'admin.ai-settings.module-prompt' => [
            'title' => 'Actualizar prompt por módulo IA',
            'description' => 'Actualizar prompt por módulo IA',
        ],
        'admin.categories' => [
            'title' => 'Ver categorías',
            'description' => 'Ver categorías',
        ],
        'admin.categories.create' => [
            'title' => 'Formulario crear categoría',
            'description' => 'Formulario crear categoría',
        ],
        'admin.categories.destroy' => [
            'title' => 'Eliminar categorías',
            'description' => 'Eliminar categorías',
        ],

        'admin.inventory-categories.index' => [
            'title' => 'Listar categorías de inventario',
            'description' => 'Ver el catálogo global de categorías de inventario',
        ],
        'admin.inventory-categories.store' => [
            'title' => 'Crear categorías de inventario',
            'description' => 'Crear categorías globales de inventario',
        ],
        'admin.inventory-categories.update' => [
            'title' => 'Editar categorías de inventario',
            'description' => 'Actualizar categorías globales de inventario',
        ],
        'admin.inventory-categories.destroy' => [
            'title' => 'Eliminar categorías de inventario',
            'description' => 'Eliminar categorías globales de inventario',
        ],
        'admin.categories.edit' => [
            'title' => 'Formulario editar categoría',
            'description' => 'Formulario editar categoría',
        ],
        'admin.categories.store' => [
            'title' => 'Crear categorías',
            'description' => 'Crear categorías',
        ],
        'admin.categories.update' => [
            'title' => 'Actualizar categorías',
            'description' => 'Actualizar categorías',
        ],
        'admin.payment-methods.destroy' => [
            'title' => 'Eliminar métodos de pago globales',
            'description' => 'Métodos de pago globales (destroy)',
        ],
        'admin.payment-methods.index' => [
            'title' => 'Ver métodos de pago globales',
            'description' => 'Métodos de pago globales (index)',
        ],
        'admin.payment-methods.store' => [
            'title' => 'Crear métodos de pago globales',
            'description' => 'Métodos de pago globales (store)',
        ],
        'admin.payment-methods.update' => [
            'title' => 'Actualizar métodos de pago globales',
            'description' => 'Métodos de pago globales (update)',
        ],
        'admin.personal-products.generate-icon' => [
            'title' => 'Generar icono de producto personal',
            'description' => 'Generar icono de un producto personal compartido',
        ],
        'admin.personal-products.index' => [
            'title' => 'Ver productos personales compartidos',
            'description' => 'Ver productos personales compartidos',
        ],
        'admin.personal-products.promote' => [
            'title' => 'Promover producto personal a global',
            'description' => 'Promover un producto personal compartido a producto global',
        ],
        'admin.personal-products.show' => [
            'title' => 'Ver producto personal',
            'description' => 'Ver un producto personal compartido',
        ],
        'admin.products' => [
            'title' => 'Ver productos admin',
            'description' => 'Ver productos admin',
        ],
        'admin.products.create' => [
            'title' => 'Formulario crear producto',
            'description' => 'Formulario crear producto',
        ],
        'admin.products.destroy' => [
            'title' => 'Eliminar productos',
            'description' => 'Eliminar productos',
        ],
        'admin.products.edit' => [
            'title' => 'Formulario editar producto',
            'description' => 'Formulario editar producto',
        ],
        'admin.products.store' => [
            'title' => 'Crear productos admin',
            'description' => 'Crear productos admin',
        ],
        'admin.products.update' => [
            'title' => 'Actualizar productos',
            'description' => 'Actualizar productos',
        ],
        'admin.roles' => [
            'title' => 'Ver roles',
            'description' => 'Ver roles',
        ],
        'admin.roles.create' => [
            'title' => 'Formulario crear rol',
            'description' => 'Formulario crear rol',
        ],
        'admin.roles.destroy' => [
            'title' => 'Eliminar roles',
            'description' => 'Eliminar roles',
        ],
        'admin.roles.edit' => [
            'title' => 'Formulario editar rol',
            'description' => 'Formulario editar rol',
        ],
        'admin.roles.show' => [
            'title' => 'Ver rol',
            'description' => 'Ver rol',
        ],
        'admin.roles.store' => [
            'title' => 'Guardar roles',
            'description' => 'Guardar roles',
        ],
        'admin.roles.update' => [
            'title' => 'Actualizar roles',
            'description' => 'Actualizar roles',
        ],
        'admin.translations' => [
            'title' => 'Ver panel de traducciones',
            'description' => 'Ver panel de traducciones',
        ],
        'admin.translations.destroy' => [
            'title' => 'Eliminar traducciones',
            'description' => 'Eliminar traducciones',
        ],
        'admin.translations.generate' => [
            'title' => 'Generar traducciones con IA',
            'description' => 'Generar traducciones con IA',
        ],
        'admin.translations.publish' => [
            'title' => 'Publicar y despublicar traducciones',
            'description' => 'Publicar y despublicar traducciones',
        ],
        'admin.translations.store' => [
            'title' => 'Crear traducciones',
            'description' => 'Crear traducciones',
        ],
        'admin.translations.update' => [
            'title' => 'Actualizar traducciones',
            'description' => 'Actualizar traducciones',
        ],
        'admin.users' => [
            'title' => 'Ver usuarios',
            'description' => 'Ver usuarios',
        ],
        'admin.users.assign-roles' => [
            'title' => 'Asignar roles a usuarios',
            'description' => 'Asignar roles a usuarios',
        ],
        'admin.users.block' => [
            'title' => 'Bloquear usuario (ciclo de vida)',
            'description' => 'Bloquear usuario (ciclo de vida)',
        ],
        'admin.users.create' => [
            'title' => 'Formulario crear usuario',
            'description' => 'Formulario crear usuario',
        ],
        'admin.users.delete' => [
            'title' => 'Eliminar usuario (ciclo de vida)',
            'description' => 'Eliminar usuario (ciclo de vida)',
        ],
        'admin.users.delete-and-block' => [
            'title' => 'Eliminar y bloquear usuario (ciclo de vida)',
            'description' => 'Eliminar y bloquear usuario (ciclo de vida)',
        ],
        'admin.users.destroy' => [
            'title' => 'Eliminar usuarios',
            'description' => 'Eliminar usuarios',
        ],
        'admin.users.edit' => [
            'title' => 'Formulario editar usuario',
            'description' => 'Formulario editar usuario',
        ],
        'admin.users.store' => [
            'title' => 'Guardar usuarios',
            'description' => 'Guardar usuarios',
        ],
        'admin.users.suspend' => [
            'title' => 'Suspender usuario (ciclo de vida)',
            'description' => 'Suspender usuario (ciclo de vida)',
        ],
        'admin.users.unblock' => [
            'title' => 'Desbloquear usuario (ciclo de vida)',
            'description' => 'Desbloquear usuario (ciclo de vida)',
        ],
        'admin.users.update' => [
            'title' => 'Actualizar usuarios',
            'description' => 'Actualizar usuarios',
        ],
        'api.v1.admin.translations.destroy' => [
            'title' => 'Eliminar traducciones (API)',
            'description' => 'API: traducciones (destroy)',
        ],
        'api.v1.admin.translations.generate' => [
            'title' => 'Generar traducciones (API)',
            'description' => 'API: traducciones (generate)',
        ],
        'api.v1.admin.translations.index' => [
            'title' => 'Listar traducciones (API)',
            'description' => 'API: traducciones (index)',
        ],
        'api.v1.admin.translations.publish' => [
            'title' => 'Publicar traducciones (API)',
            'description' => 'API: traducciones (publish)',
        ],
        'api.v1.admin.translations.store' => [
            'title' => 'Crear traducciones (API)',
            'description' => 'API: traducciones (store)',
        ],
        'api.v1.admin.translations.update' => [
            'title' => 'Actualizar traducciones (API)',
            'description' => 'API: traducciones (update)',
        ],
        'scramble.docs.ui' => [
            'title' => 'Ver documentación de la API',
            'description' => 'Ver documentación de la API',
        ],
        'admin.images.approve' => [
            'title' => 'Aprobar imágenes',
            'description' => 'Aprobar imágenes',
        ],
        'admin.products.generate-images' => [
            'title' => 'Generar imágenes de productos',
            'description' => 'Generar imágenes de productos',
        ],
        'admin.products.pending' => [
            'title' => 'Ver productos pendientes',
            'description' => 'Ver productos pendientes',
        ],
        'households.products.quick-create' => [
            'title' => 'Creación rápida de productos',
            'description' => 'Creación rápida de productos',
        ],
        'households.products.store' => [
            'title' => 'Crear productos',
            'description' => 'Crear productos',
        ],
        'admin.registration-blocks.release' => [
            'title' => 'Liberar bloqueos de registro',
            'description' => 'Liberar bloqueos de registro',
        ],
        'admin.registration-blocks.view' => [
            'title' => 'Ver bloqueos de registro',
            'description' => 'Ver bloqueos de registro',
        ],
        'admin.registrations.approve' => [
            'title' => 'Aprobar registros',
            'description' => 'Aprobar registros',
        ],
        'admin.registrations.manage-settings' => [
            'title' => 'Gestionar ajustes de registro',
            'description' => 'Gestionar ajustes de registro',
        ],
        'admin.registrations.reject' => [
            'title' => 'Rechazar registros',
            'description' => 'Rechazar registros',
        ],
        'admin.registrations.release-rejection' => [
            'title' => 'Liberar rechazos de registro',
            'description' => 'Liberar rechazos de registro',
        ],
        'admin.registrations.view' => [
            'title' => 'Ver registros',
            'description' => 'Ver registros',
        ],
        'contacts.create' => [
            'title' => 'Crear contactos',
            'description' => 'Crear contactos',
        ],
        'contacts.delete' => [
            'title' => 'Eliminar contactos',
            'description' => 'Eliminar contactos',
        ],
        'contacts.home.create' => [
            'title' => 'Crear contactos del hogar',
            'description' => 'Crear contactos del hogar',
        ],
        'contacts.home.delete' => [
            'title' => 'Eliminar contactos del hogar',
            'description' => 'Eliminar contactos del hogar',
        ],
        'contacts.home.update' => [
            'title' => 'Actualizar contactos del hogar',
            'description' => 'Actualizar contactos del hogar',
        ],
        'contacts.home.view' => [
            'title' => 'Ver contactos del hogar',
            'description' => 'Ver contactos del hogar',
        ],
        'contacts.sources.create' => [
            'title' => 'Crear fuentes de contactos',
            'description' => 'Crear fuentes de contactos',
        ],
        'contacts.sources.delete' => [
            'title' => 'Eliminar fuentes de contactos',
            'description' => 'Eliminar fuentes de contactos',
        ],
        'contacts.sources.sync' => [
            'title' => 'Sincronizar fuentes de contactos',
            'description' => 'Sincronizar fuentes de contactos',
        ],
        'contacts.sources.update' => [
            'title' => 'Actualizar fuentes de contactos',
            'description' => 'Actualizar fuentes de contactos',
        ],
        'contacts.sources.view' => [
            'title' => 'Ver fuentes de contactos',
            'description' => 'Ver fuentes de contactos',
        ],
        'contacts.update' => [
            'title' => 'Actualizar contactos',
            'description' => 'Actualizar contactos',
        ],
        'contacts.view' => [
            'title' => 'Ver contactos',
            'description' => 'Ver contactos',
        ],
        'dashboard' => [
            'title' => 'Ver dashboard',
            'description' => 'Ver dashboard',
        ],
        'economy.categories.index' => [
            'title' => 'Listar categorías de economía',
            'description' => 'Listar el catálogo de categorías de economía',
        ],
        'economy.crypto-assets.index' => [
            'title' => 'Listar activos cripto',
            'description' => 'Listar el catálogo de activos cripto activos',
        ],
        'economy.me.accounts.archive' => [
            'title' => 'Archivar cuentas privadas',
            'description' => 'Cuentas privadas del usuario (archive)',
        ],
        'economy.me.accounts.create' => [
            'title' => 'Crear cuentas privadas',
            'description' => 'Cuentas privadas del usuario (create)',
        ],
        'economy.me.accounts.destroy' => [
            'title' => 'Eliminar cuentas privadas',
            'description' => 'Cuentas privadas del usuario (destroy)',
        ],
        'economy.me.accounts.edit' => [
            'title' => 'Editar cuentas privadas',
            'description' => 'Cuentas privadas del usuario (edit)',
        ],
        'economy.me.accounts.index' => [
            'title' => 'Ver cuentas privadas',
            'description' => 'Cuentas privadas del usuario (index)',
        ],
        'economy.me.accounts.show' => [
            'title' => 'Ver cuenta privada',
            'description' => 'Cuentas privadas del usuario (show)',
        ],
        'economy.me.accounts.store' => [
            'title' => 'Guardar cuentas privadas',
            'description' => 'Cuentas privadas del usuario (store)',
        ],
        'economy.me.accounts.update' => [
            'title' => 'Actualizar cuentas privadas',
            'description' => 'Cuentas privadas del usuario (update)',
        ],
        'economy.me.attachments.destroy' => [
            'title' => 'Eliminar adjuntos privados',
            'description' => 'Adjuntos de transacciones privadas (destroy)',
        ],
        'economy.me.attachments.file' => [
            'title' => 'Descargar adjuntos privados',
            'description' => 'Adjuntos de transacciones privadas (file)',
        ],
        'economy.me.attachments.store' => [
            'title' => 'Subir adjuntos privados',
            'description' => 'Adjuntos de transacciones privadas (store)',
        ],
        'economy.me.create' => [
            'title' => 'Formulario crear transacción privada',
            'description' => 'Formulario crear transacción privada',
        ],
        'economy.me.destroy' => [
            'title' => 'Eliminar transacción privada',
            'description' => 'Eliminar transacción privada',
        ],
        'economy.me.documents.destroy' => [
            'title' => 'Eliminar documentos privados (API)',
            'description' => 'API: documentos privados (destroy)',
        ],
        'economy.me.documents.index' => [
            'title' => 'Listar documentos privados (API)',
            'description' => 'API: documentos privados (index)',
        ],
        'economy.me.documents.show' => [
            'title' => 'Ver documento privado (API)',
            'description' => 'API: documentos privados (show)',
        ],
        'economy.me.documents.store' => [
            'title' => 'Crear documentos privados (API)',
            'description' => 'API: documentos privados (store)',
        ],
        'economy.me.documents.update' => [
            'title' => 'Actualizar documentos privados (API)',
            'description' => 'API: documentos privados (update)',
        ],
        'economy.me.edit' => [
            'title' => 'Editar transacción privada',
            'description' => 'Editar transacción privada',
        ],
        'economy.me.imports.allow-ai' => [
            'title' => 'Permitir IA en importaciones privadas',
            'description' => 'Dar permiso de IA para tickets y reintentar una importación privada',
        ],
        'economy.me.imports.confirm' => [
            'title' => 'Confirmar importación privada (API)',
            'description' => 'API: confirmar importación privada',
        ],
        'economy.me.imports.create' => [
            'title' => 'Formulario de importación privada',
            'description' => 'Abrir el formulario de importación de documentos económicos privados',
        ],
        'economy.me.imports.destroy' => [
            'title' => 'Eliminar importaciones privadas (API)',
            'description' => 'API: importaciones privadas (destroy)',
        ],
        'economy.me.imports.discard' => [
            'title' => 'Descartar importación privada (API)',
            'description' => 'API: descartar importación privada',
        ],
        'economy.me.imports.index' => [
            'title' => 'Listar importaciones privadas',
            'description' => 'Listar importaciones privadas',
        ],
        'economy.me.imports.reprocess' => [
            'title' => 'Reencuadrar y reanalizar importaciones privadas',
            'description' => 'Reencuadrar y reanalizar importaciones privadas',
        ],
        'economy.me.imports.retry' => [
            'title' => 'Reintentar importación privada (API)',
            'description' => 'API: reintentar importación privada',
        ],
        'economy.me.imports.show' => [
            'title' => 'Ver importación privada (API)',
            'description' => 'API: importaciones privadas (show)',
        ],
        'economy.me.imports.store' => [
            'title' => 'Crear importaciones privadas (API)',
            'description' => 'API: importaciones privadas (store)',
        ],
        'economy.me.imports.update' => [
            'title' => 'Actualizar importaciones privadas (API)',
            'description' => 'API: importaciones privadas (update)',
        ],
        'economy.me.index' => [
            'title' => 'Ver resumen de cuenta privada',
            'description' => 'Ver resumen de cuenta privada',
        ],
        'economy.me.payment-methods.destroy' => [
            'title' => 'Eliminar métodos de pago del usuario',
            'description' => 'Métodos de pago del usuario (destroy)',
        ],
        'economy.me.payment-methods.index' => [
            'title' => 'Ver métodos de pago del usuario',
            'description' => 'Métodos de pago del usuario (index)',
        ],
        'economy.me.payment-methods.show' => [
            'title' => 'Ver método de pago del usuario (API)',
            'description' => 'API: métodos de pago del usuario (show)',
        ],
        'economy.me.payment-methods.store' => [
            'title' => 'Crear métodos de pago del usuario',
            'description' => 'Métodos de pago del usuario (store)',
        ],
        'economy.me.payment-methods.update' => [
            'title' => 'Actualizar métodos de pago del usuario',
            'description' => 'Métodos de pago del usuario (update)',
        ],
        'economy.me.show' => [
            'title' => 'Ver transacción privada',
            'description' => 'Ver transacción privada',
        ],
        'economy.me.store' => [
            'title' => 'Guardar transacción privada',
            'description' => 'Guardar transacción privada',
        ],
        'economy.me.totals' => [
            'title' => 'Ver totales personales (API)',
            'description' => 'API: total personal',
        ],
        'economy.me.transactions.destroy' => [
            'title' => 'Eliminar transacciones privadas (API)',
            'description' => 'API: transacciones privadas (destroy)',
        ],
        'economy.me.transactions.index' => [
            'title' => 'Listar transacciones privadas (API)',
            'description' => 'API: transacciones privadas (index)',
        ],
        'economy.me.transactions.show' => [
            'title' => 'Ver transacción privada (API)',
            'description' => 'API: transacciones privadas (show)',
        ],
        'economy.me.transactions.store' => [
            'title' => 'Crear transacciones privadas (API)',
            'description' => 'API: transacciones privadas (store)',
        ],
        'economy.me.transactions.update' => [
            'title' => 'Actualizar transacciones privadas (API)',
            'description' => 'API: transacciones privadas (update)',
        ],
        'economy.me.update' => [
            'title' => 'Actualizar transacción privada',
            'description' => 'Actualizar transacción privada',
        ],
        'economy.me.reimbursements.paid' => [
            'title' => 'Marcar reembolso personal pagado',
            'description' => 'Marcar como pagado un reembolso externo privado',
        ],
        'households.economy.accounts.archive' => [
            'title' => 'Archivar cuentas del hogar',
            'description' => 'Archivar o restaurar cuentas del hogar',
        ],
        'households.economy.accounts.create' => [
            'title' => 'Formulario crear cuenta del hogar',
            'description' => 'Formulario de creación de cuentas del hogar',
        ],
        'households.economy.accounts.destroy' => [
            'title' => 'Eliminar cuentas del hogar',
            'description' => 'Eliminar cuentas del hogar',
        ],
        'households.economy.accounts.edit' => [
            'title' => 'Formulario editar cuenta del hogar',
            'description' => 'Formulario de edición de cuentas del hogar',
        ],
        'households.economy.accounts.index' => [
            'title' => 'Ver cuentas del hogar',
            'description' => 'Ver cuentas del hogar',
        ],
        'households.economy.accounts.show' => [
            'title' => 'Ver cuenta del hogar',
            'description' => 'Ver una cuenta del hogar',
        ],
        'households.economy.accounts.store' => [
            'title' => 'Crear cuentas del hogar',
            'description' => 'Crear cuentas del hogar',
        ],
        'households.economy.accounts.update' => [
            'title' => 'Actualizar cuentas del hogar',
            'description' => 'Actualizar cuentas del hogar',
        ],
        'households.economy.payment-methods.destroy' => [
            'title' => 'Eliminar métodos de pago del contexto del hogar',
            'description' => 'Eliminar métodos de pago del contexto del hogar',
        ],
        'households.economy.payment-methods.index' => [
            'title' => 'Ver métodos de pago del contexto del hogar',
            'description' => 'Ver métodos de pago del contexto del hogar',
        ],
        'households.economy.payment-methods.store' => [
            'title' => 'Crear métodos de pago del contexto del hogar',
            'description' => 'Crear métodos de pago del contexto del hogar',
        ],
        'households.economy.payment-methods.update' => [
            'title' => 'Actualizar métodos de pago del contexto del hogar',
            'description' => 'Actualizar métodos de pago del contexto del hogar',
        ],
        'households.economy.reimbursements.paid' => [
            'title' => 'Marcar reembolso del hogar pagado',
            'description' => 'Marcar como pagado un reembolso privado del hogar',
        ],
        'households.economy.settle.close' => [
            'title' => 'Cerrar ciclo de liquidación',
            'description' => 'Cerrar el ciclo abierto de liquidación e iniciar uno nuevo',
        ],
        'households.economy.settle.index' => [
            'title' => 'Ver página de liquidación',
            'description' => 'Ver la página de liquidación del hogar',
        ],
        'households.economy.settle.payments.paid' => [
            'title' => 'Marcar pago de liquidación pagado',
            'description' => 'Marcar como pagado un pago de liquidación',
        ],
        'households.economy.attachments.destroy' => [
            'title' => 'Eliminar adjuntos de transacciones del hogar',
            'description' => 'Adjuntos de transacciones de casa (destroy)',
        ],
        'households.economy.attachments.file' => [
            'title' => 'Descargar adjuntos de transacciones del hogar',
            'description' => 'Adjuntos de transacciones de casa (file)',
        ],
        'households.economy.attachments.store' => [
            'title' => 'Subir adjuntos de transacciones del hogar',
            'description' => 'Adjuntos de transacciones de casa (store)',
        ],
        'households.economy.create' => [
            'title' => 'Formulario crear transacción',
            'description' => 'Formulario crear transacción',
        ],
        'households.economy.destroy' => [
            'title' => 'Eliminar transacción',
            'description' => 'Eliminar transacción',
        ],
        'households.economy.documents.destroy' => [
            'title' => 'Eliminar documentos del hogar (API)',
            'description' => 'API: documentos de casa (destroy)',
        ],
        'households.economy.documents.index' => [
            'title' => 'Listar documentos del hogar (API)',
            'description' => 'API: documentos de casa (index)',
        ],
        'households.economy.documents.show' => [
            'title' => 'Ver documento del hogar (API)',
            'description' => 'API: documentos de casa (show)',
        ],
        'households.economy.documents.store' => [
            'title' => 'Crear documentos del hogar (API)',
            'description' => 'API: documentos de casa (store)',
        ],
        'households.economy.documents.update' => [
            'title' => 'Actualizar documentos del hogar (API)',
            'description' => 'API: documentos de casa (update)',
        ],
        'households.economy.edit' => [
            'title' => 'Editar transacción',
            'description' => 'Editar transacción',
        ],
        'households.economy.imports.allow-ai' => [
            'title' => 'Permitir IA en importaciones del hogar',
            'description' => 'Dar permiso de IA para tickets y reintentar una importación del hogar',
        ],
        'households.economy.imports.confirm' => [
            'title' => 'Confirmar importación del hogar (API)',
            'description' => 'API: confirmar importación de casa',
        ],
        'households.economy.imports.create' => [
            'title' => 'Formulario de importación del hogar',
            'description' => 'Abrir el formulario de importación de documentos económicos del hogar',
        ],
        'households.economy.imports.destroy' => [
            'title' => 'Eliminar importaciones del hogar (API)',
            'description' => 'API: importaciones de casa (destroy)',
        ],
        'households.economy.imports.discard' => [
            'title' => 'Descartar importación del hogar (API)',
            'description' => 'API: descartar importación de casa',
        ],
        'households.economy.imports.index' => [
            'title' => 'Listar importaciones del hogar',
            'description' => 'Listar importaciones del hogar',
        ],
        'households.economy.imports.reprocess' => [
            'title' => 'Reencuadrar y reanalizar importaciones del hogar',
            'description' => 'Reencuadrar y reanalizar importaciones del hogar',
        ],
        'households.economy.imports.retry' => [
            'title' => 'Reintentar importación del hogar (API)',
            'description' => 'API: reintentar importación de casa',
        ],
        'households.economy.imports.show' => [
            'title' => 'Ver importación del hogar (API)',
            'description' => 'API: importaciones de casa (show)',
        ],
        'households.economy.imports.store' => [
            'title' => 'Crear importaciones del hogar (API)',
            'description' => 'API: importaciones de casa (store)',
        ],
        'households.economy.imports.update' => [
            'title' => 'Actualizar importaciones del hogar (API)',
            'description' => 'API: importaciones de casa (update)',
        ],
        'households.economy.index' => [
            'title' => 'Ver transacciones',
            'description' => 'Ver transacciones',
        ],
        'households.economy.show' => [
            'title' => 'Ver transacción',
            'description' => 'Ver transacción',
        ],
        'households.economy.store' => [
            'title' => 'Guardar transacción',
            'description' => 'Guardar transacción',
        ],
        'households.economy.transactions.destroy' => [
            'title' => 'Eliminar transacciones del hogar (API)',
            'description' => 'API: transacciones de casa (destroy)',
        ],
        'households.economy.transactions.index' => [
            'title' => 'Listar transacciones del hogar (API)',
            'description' => 'API: transacciones de casa (index)',
        ],
        'households.economy.transactions.show' => [
            'title' => 'Ver transacción del hogar (API)',
            'description' => 'API: transacciones de casa (show)',
        ],
        'households.economy.transactions.store' => [
            'title' => 'Crear transacciones del hogar (API)',
            'description' => 'API: transacciones de casa (store)',
        ],
        'households.economy.transactions.update' => [
            'title' => 'Actualizar transacciones del hogar (API)',
            'description' => 'API: transacciones de casa (update)',
        ],
        'households.economy.update' => [
            'title' => 'Actualizar transacción',
            'description' => 'Actualizar transacción',
        ],
        'households.ai-providers.destroy' => [
            'title' => 'Eliminar proveedores IA del hogar',
            'description' => 'Eliminar proveedores IA del hogar',
        ],
        'households.ai-providers.index' => [
            'title' => 'Ver proveedores IA del hogar',
            'description' => 'Ver proveedores IA del hogar',
        ],
        'households.ai-providers.store' => [
            'title' => 'Crear proveedores IA del hogar',
            'description' => 'Crear proveedores IA del hogar',
        ],
        'households.ai-providers.test' => [
            'title' => 'Probar conexión de proveedores IA',
            'description' => 'Probar conexión de proveedores IA',
        ],
        'households.ai-providers.test-config' => [
            'title' => 'Probar configuración de proveedores IA',
            'description' => 'Probar configuración de proveedores IA sin guardar',
        ],
        'households.ai-providers.update' => [
            'title' => 'Actualizar proveedores IA del hogar',
            'description' => 'Actualizar proveedores IA del hogar',
        ],
        'households.create' => [
            'title' => 'Formulario crear hogar',
            'description' => 'Formulario crear hogar',
        ],
        'households.destroy' => [
            'title' => 'Eliminar hogar',
            'description' => 'Eliminar hogar',
        ],
        'households.edit' => [
            'title' => 'Editar hogar',
            'description' => 'Editar hogar',
        ],
        'households.index' => [
            'title' => 'Ver hogares',
            'description' => 'Ver hogares',
        ],
        'households.invite' => [
            'title' => 'Invitar miembros',
            'description' => 'Invitar miembros',
        ],
        'households.invite-links.destroy' => [
            'title' => 'Revocar enlaces de invitación del hogar',
            'description' => 'Revocar enlaces de invitación del hogar',
        ],
        'households.invite-links.store' => [
            'title' => 'Crear enlaces de invitación del hogar',
            'description' => 'Crear enlaces de invitación del hogar',
        ],
        'households.members.permissions' => [
            'title' => 'Gestionar permisos de miembros',
            'description' => 'Gestionar permisos de los miembros del hogar',
        ],
        'households.ownership.transfer' => [
            'title' => 'Transferir propiedad del hogar',
            'description' => 'Transferir la propiedad del hogar',
        ],
        'households.remove' => [
            'title' => 'Eliminar miembros',
            'description' => 'Eliminar miembros',
        ],
        'households.settings.edit' => [
            'title' => 'Editar configuración del hogar',
            'description' => 'Editar configuración del hogar',
        ],
        'households.settings.update' => [
            'title' => 'Actualizar configuración del hogar',
            'description' => 'Actualizar configuración del hogar',
        ],
        'households.show' => [
            'title' => 'Ver un hogar',
            'description' => 'Ver un hogar',
        ],
        'households.store' => [
            'title' => 'Guardar hogar',
            'description' => 'Guardar hogar',
        ],
        'households.switch' => [
            'title' => 'Cambiar hogar activo',
            'description' => 'Cambiar hogar activo',
        ],
        'households.update' => [
            'title' => 'Actualizar hogar',
            'description' => 'Actualizar hogar',
        ],
        'households.lists.create' => [
            'title' => 'Formulario crear listas',
            'description' => 'Formulario crear listas',
        ],
        'households.lists.destroy' => [
            'title' => 'Eliminar listas',
            'description' => 'Eliminar listas',
        ],
        'households.lists.index' => [
            'title' => 'Ver listas',
            'description' => 'Ver listas',
        ],
        'households.lists.items.destroy' => [
            'title' => 'Eliminar elementos',
            'description' => 'Eliminar elementos',
        ],
        'households.lists.items.store' => [
            'title' => 'Añadir elementos',
            'description' => 'Añadir elementos',
        ],
        'households.lists.items.update' => [
            'title' => 'Actualizar elementos',
            'description' => 'Actualizar elementos',
        ],
        'households.lists.search-products' => [
            'title' => 'Buscar productos en una lista',
            'description' => 'Buscar productos en una lista',
        ],
        'households.lists.search-products.quick-create' => [
            'title' => 'Creación rápida y añadir producto a lista',
            'description' => 'Creación rápida y añadir producto a lista',
        ],
        'households.lists.show' => [
            'title' => 'Ver una lista',
            'description' => 'Ver una lista',
        ],
        'households.lists.store' => [
            'title' => 'Guardar listas',
            'description' => 'Guardar listas',
        ],
        'households.lists.update' => [
            'title' => 'Actualizar listas',
            'description' => 'Actualizar listas',
        ],
        'sync.changes' => [
            'title' => 'Leer cambios offline',
            'description' => 'Leer el delta de sincronización offline',
        ],
        'sync.push' => [
            'title' => 'Enviar cambios offline',
            'description' => 'Enviar el lote de operaciones offline',
        ],
        'households.recipes.add-to-list' => [
            'title' => 'Añadir ingredientes de receta a lista',
            'description' => 'Añadir ingredientes de receta a lista',
        ],
        'households.recipes.index' => [
            'title' => 'Ver recetas del hogar',
            'description' => 'Ver recetas del hogar',
        ],
        'households.recipes.share' => [
            'title' => 'Compartir recetas con el hogar',
            'description' => 'Compartir recetas con el hogar',
        ],
        'households.recipes.unshare' => [
            'title' => 'Dejar de compartir recetas',
            'description' => 'Dejar de compartir recetas',
        ],
        'recipes.cook' => [
            'title' => 'Modo cocción',
            'description' => 'Modo cocción',
        ],
        'recipes.create' => [
            'title' => 'Formulario crear receta',
            'description' => 'Formulario crear receta',
        ],
        'recipes.destroy' => [
            'title' => 'Eliminar recetas',
            'description' => 'Eliminar recetas',
        ],
        'recipes.edit' => [
            'title' => 'Formulario editar receta',
            'description' => 'Formulario editar receta',
        ],
        'recipes.export' => [
            'title' => 'Exportar recetas',
            'description' => 'Exportar recetas',
        ],
        'recipes.export.cooklang' => [
            'title' => 'Exportar receta Cooklang',
            'description' => 'Exportar receta Cooklang',
        ],
        'recipes.fork' => [
            'title' => 'Forkear recetas',
            'description' => 'Forkear recetas',
        ],
        'recipes.import' => [
            'title' => 'Importar recetas',
            'description' => 'Importar recetas',
        ],
        'recipes.import.cooklang' => [
            'title' => 'Importar receta Cooklang',
            'description' => 'Importar receta Cooklang',
        ],
        'recipes.import.json-ld' => [
            'title' => 'Importar receta JSON-LD',
            'description' => 'Importar receta JSON-LD',
        ],
        'recipes.import.review' => [
            'title' => 'Revisar importación',
            'description' => 'Revisar importación',
        ],
        'recipes.index' => [
            'title' => 'Ver mis recetas',
            'description' => 'Ver mis recetas',
        ],
        'recipes.show' => [
            'title' => 'Ver una receta',
            'description' => 'Ver una receta',
        ],
        'recipes.store' => [
            'title' => 'Guardar recetas',
            'description' => 'Guardar recetas',
        ],
        'recipes.update' => [
            'title' => 'Actualizar recetas',
            'description' => 'Actualizar recetas',
        ],
        'jobs-monitor.index' => [
            'title' => 'Ver dashboard de job monitoring',
            'description' => 'Ver dashboard de job monitoring',
        ],
        'jobs-monitor.jobs' => [
            'title' => 'Ver listado de ejecuciones de jobs',
            'description' => 'Ver listado de ejecuciones de jobs',
        ],
        'jobs-monitor.retry' => [
            'title' => 'Reintentar jobs fallidos',
            'description' => 'Reintentar jobs fallidos',
        ],
        'jobs-monitor.show' => [
            'title' => 'Ver detalle de una ejecución de job',
            'description' => 'Ver detalle de una ejecución de job',
        ],
        'households.inventory.index' => [
            'title' => 'ver inventario del hogar',
            'description' => 'Ver el inventario y las ubicaciones del hogar',
        ],
        'households.inventory.storage.index' => [
            'title' => 'ver almacenamiento del hogar',
            'description' => 'Ver el espacio de ubicaciones de almacenamiento del hogar',
        ],
        'households.inventory.move' => [
            'title' => 'mover objetos del inventario',
            'description' => 'Mover objetos o lotes entre ubicaciones',
        ],
        'households.inventory.items.index' => [
            'title' => 'listar objetos del inventario',
            'description' => 'Listar los objetos del inventario del hogar',
        ],
        'households.inventory.items.create' => [
            'title' => 'crear objeto del inventario',
            'description' => 'Abrir el formulario para crear un objeto del inventario',
        ],
        'households.inventory.items.store' => [
            'title' => 'guardar objetos del inventario',
            'description' => 'Crear un nuevo objeto del inventario',
        ],
        'households.inventory.items.show' => [
            'title' => 'ver objeto del inventario',
            'description' => 'Ver el detalle de un objeto del inventario',
        ],
        'households.inventory.items.edit' => [
            'title' => 'editar objeto del inventario',
            'description' => 'Abrir el formulario para editar un objeto del inventario',
        ],
        'households.inventory.items.update' => [
            'title' => 'actualizar objetos del inventario',
            'description' => 'Actualizar un objeto existente del inventario',
        ],
        'households.inventory.items.archive' => [
            'title' => 'archivar objetos del inventario',
            'description' => 'Archivar o retirar un objeto del inventario',
        ],
        'households.inventory.items.move' => [
            'title' => 'mover objeto del inventario',
            'description' => 'Mover lotes de cantidad de un objeto del inventario',
        ],
        'households.inventory.items.individualize' => [
            'title' => 'individualizar objetos del inventario',
            'description' => 'Crear unidades individuales para un objeto del inventario',
        ],
        'households.inventory.items.stock' => [
            'title' => 'ajustar stock del inventario',
            'description' => 'Ajustar manualmente el stock de un objeto del inventario',
        ],
        'households.inventory.items.qr' => [
            'title' => 'ver QR de objeto del inventario',
            'description' => 'Generar el código QR de un objeto del inventario',
        ],
        'households.inventory.locations.index' => [
            'title' => 'listar ubicaciones del inventario',
            'description' => 'Listar las ubicaciones de almacenamiento del hogar',
        ],
        'households.inventory.locations.create' => [
            'title' => 'crear ubicación del inventario',
            'description' => 'Abrir el formulario para crear una ubicación',
        ],
        'households.inventory.locations.store' => [
            'title' => 'guardar ubicaciones del inventario',
            'description' => 'Crear una nueva ubicación de almacenamiento',
        ],
        'households.inventory.locations.show' => [
            'title' => 'ver ubicación del inventario',
            'description' => 'Ver el detalle de una ubicación de almacenamiento',
        ],
        'households.inventory.locations.edit' => [
            'title' => 'editar ubicación del inventario',
            'description' => 'Abrir el formulario para editar una ubicación',
        ],
        'households.inventory.locations.update' => [
            'title' => 'actualizar ubicaciones del inventario',
            'description' => 'Actualizar una ubicación de almacenamiento existente',
        ],
        'households.inventory.locations.destroy' => [
            'title' => 'eliminar ubicaciones del inventario',
            'description' => 'Eliminar una ubicación de almacenamiento vacía',
        ],
        'households.inventory.locations.move' => [
            'title' => 'mover ubicación del inventario',
            'description' => 'Mover una ubicación dentro del árbol de ubicaciones',
        ],
        'households.inventory.locations.qr' => [
            'title' => 'ver QR de ubicación del inventario',
            'description' => 'Generar el código QR de una ubicación de almacenamiento',
        ],
        'households.inventory.locations.photo.store' => [
            'title' => 'subir fotografía de ubicación del inventario',
            'description' => 'Subir o reemplazar la fotografía de una ubicación de almacenamiento',
        ],
        'households.inventory.locations.photo.destroy' => [
            'title' => 'eliminar fotografía de ubicación del inventario',
            'description' => 'Eliminar la fotografía de una ubicación de almacenamiento',
        ],
        'households.inventory.locations.photo.show' => [
            'title' => 'ver fotografía de ubicación del inventario',
            'description' => 'Ver la fotografía de una ubicación de almacenamiento',
        ],
        'households.inventory.categories.index' => [
            'title' => 'listar categorías del inventario',
            'description' => 'Listar las categorías de inventario del hogar',
        ],
        'households.inventory.loans.index' => [
            'title' => 'listar préstamos del inventario',
            'description' => 'Listar préstamos del inventario y devoluciones pendientes',
        ],
        'households.inventory.loans.store' => [
            'title' => 'guardar préstamos del inventario',
            'description' => 'Registrar un nuevo préstamo de inventario',
        ],
        'households.inventory.loans.return' => [
            'title' => 'devolver préstamos del inventario',
            'description' => 'Registrar la devolución parcial o total de un préstamo',
        ],
        'households.inventory.scan' => [
            'title' => 'escanear códigos del inventario',
            'description' => 'Resolver un código de inventario o ubicación desde un QR',
        ],
        'households.inventory.qr' => [
            'title' => 'ver códigos QR del inventario',
            'description' => 'Generar códigos QR para objetos y ubicaciones del inventario',
        ],
        'households.tasks.index' => [
            'title' => 'ver centro de tareas del hogar',
            'description' => 'Ver el centro de tareas del hogar, KPIs y listados',
        ],
        'households.tasks.calendar' => [
            'title' => 'ver calendario de tareas',
            'description' => 'Ver las ocurrencias de tareas del hogar en el calendario',
        ],
        'households.tasks.create' => [
            'title' => 'crear formulario de tarea',
            'description' => 'Abrir el formulario unificado de creación de tarea',
        ],
        'households.tasks.store' => [
            'title' => 'guardar tareas del hogar',
            'description' => 'Crear una tarea, rutina o intervención de mantenimiento',
        ],
        'households.tasks.show' => [
            'title' => 'ver tarea del hogar',
            'description' => 'Ver el detalle de una tarea, rutina o mantenimiento',
        ],
        'households.tasks.edit' => [
            'title' => 'editar tarea del hogar',
            'description' => 'Abrir el formulario unificado de edición de una tarea',
        ],
        'households.tasks.update' => [
            'title' => 'actualizar tareas del hogar',
            'description' => 'Actualizar una tarea, rutina o intervención de mantenimiento',
        ],
        'households.tasks.destroy' => [
            'title' => 'eliminar tareas del hogar',
            'description' => 'Eliminar una tarea y su configuración',
        ],
        'households.tasks.complete' => [
            'title' => 'completar tareas del hogar',
            'description' => 'Marcar una tarea u ocurrencia como completada',
        ],
        'households.tasks.start' => [
            'title' => 'iniciar tareas del hogar',
            'description' => 'Iniciar la ejecución de una tarea',
        ],
        'households.tasks.pause' => [
            'title' => 'pausar tareas del hogar',
            'description' => 'Pausar una tarea o rutina',
        ],
        'households.tasks.resume' => [
            'title' => 'reanudar tareas del hogar',
            'description' => 'Reanudar una tarea o rutina pausada',
        ],
        'households.tasks.archive' => [
            'title' => 'archivar tareas del hogar',
            'description' => 'Archivar una tarea, rutina o plantilla',
        ],
        'households.tasks.duplicate' => [
            'title' => 'duplicar tareas del hogar',
            'description' => 'Duplicar una tarea o rutina',
        ],
        'households.tasks.reschedule' => [
            'title' => 'reprogramar tareas del hogar',
            'description' => 'Reprogramar una o varias ocurrencias futuras',
        ],
        'households.tasks.reassign' => [
            'title' => 'reasignar tareas del hogar',
            'description' => 'Cambiar el miembro responsable de una tarea',
        ],
        'households.tasks.rotations.update' => [
            'title' => 'gestionar rotaciones de tareas',
            'description' => 'Actualizar miembros y siguiente turno de una rotación',
        ],
        'households.tasks.comments.store' => [
            'title' => 'comentar en tareas del hogar',
            'description' => 'Publicar un comentario hilado en una tarea o incidencia',
        ],
        'households.tasks.executions.show' => [
            'title' => 'ver ejecución de tarea',
            'description' => 'Ver la página de ejecución de una tarea o mantenimiento',
        ],
        'households.tasks.executions.start' => [
            'title' => 'iniciar ejecución de tarea',
            'description' => 'Iniciar una ocurrencia de ejecución',
        ],
        'households.tasks.executions.pause' => [
            'title' => 'pausar ejecución de tarea',
            'description' => 'Pausar una ocurrencia de ejecución',
        ],
        'households.tasks.executions.resume' => [
            'title' => 'reanudar ejecución de tarea',
            'description' => 'Reanudar una ocurrencia de ejecución pausada',
        ],
        'households.tasks.executions.complete' => [
            'title' => 'completar ejecución de tarea',
            'description' => 'Completar una ocurrencia con sus datos reales',
        ],
        'households.tasks.executions.finalize' => [
            'title' => 'finalizar intervención de mantenimiento',
            'description' => 'Confirmar datos finales, stock y economía de la intervención',
        ],
        'households.tasks.routines.index' => [
            'title' => 'listar rutinas',
            'description' => 'Listar las rutinas del hogar y su estado',
        ],
        'households.tasks.routines.show' => [
            'title' => 'ver rutina',
            'description' => 'Ver el progreso de una rutina y sus pasos',
        ],
        'households.tasks.routines.start' => [
            'title' => 'iniciar rutina',
            'description' => 'Iniciar la ejecución de una rutina',
        ],
        'households.tasks.routines.pause' => [
            'title' => 'pausar rutina',
            'description' => 'Pausar una rutina en curso',
        ],
        'households.tasks.routines.resume' => [
            'title' => 'reanudar rutina',
            'description' => 'Reanudar una rutina pausada',
        ],
        'households.tasks.routines.finish' => [
            'title' => 'finalizar rutina',
            'description' => 'Finalizar la ejecución de una rutina',
        ],
        'households.tasks.routines.archive' => [
            'title' => 'archivar rutina',
            'description' => 'Archivar una rutina del hogar',
        ],
        'households.tasks.routines.duplicate' => [
            'title' => 'duplicar rutina',
            'description' => 'Duplicar una rutina del hogar',
        ],
        'households.tasks.maintenance.index' => [
            'title' => 'ver mantenimiento',
            'description' => 'Ver intervenciones de mantenimiento y resumen de incidencias',
        ],
        'households.tasks.family.index' => [
            'title' => 'ver responsabilidades familiares',
            'description' => 'Ver cargas por miembro, próximos turnos y rotaciones',
        ],
        'households.tasks.history.index' => [
            'title' => 'ver historial de tareas',
            'description' => 'Listar ejecuciones históricas de tareas y mantenimientos',
        ],
        'households.tasks.history.show' => [
            'title' => 'ver detalle de ejecución histórica',
            'description' => 'Ver una ejecución histórica con mediciones, materiales y documentos',
        ],
        'households.tasks.incidents.index' => [
            'title' => 'listar incidencias',
            'description' => 'Listar las incidencias del hogar y su estado',
        ],
        'households.tasks.incidents.create' => [
            'title' => 'crear formulario de incidencia',
            'description' => 'Abrir el formulario de registro de incidencia',
        ],
        'households.tasks.incidents.store' => [
            'title' => 'guardar incidencias',
            'description' => 'Registrar una incidencia con gravedad, estado operativo y fotos',
        ],
        'households.tasks.incidents.show' => [
            'title' => 'ver incidencia',
            'description' => 'Ver el detalle de una incidencia, tareas correctivas y comentarios',
        ],
        'households.tasks.incidents.edit' => [
            'title' => 'editar formulario de incidencia',
            'description' => 'Abrir el formulario de edición de incidencia',
        ],
        'households.tasks.incidents.update' => [
            'title' => 'actualizar incidencias',
            'description' => 'Actualizar gravedad, estado operativo y detalles de una incidencia',
        ],
        'households.tasks.incidents.resolve' => [
            'title' => 'resolver incidencias',
            'description' => 'Resolver explícitamente una incidencia del hogar',
        ],
        'households.tasks.incidents.destroy' => [
            'title' => 'eliminar incidencias',
            'description' => 'Eliminar una incidencia del hogar',
        ],
        'households.tasks.templates.index' => [
            'title' => 'listar plantillas de tareas',
            'description' => 'Listar las plantillas de tareas del hogar',
        ],
        'households.tasks.templates.create' => [
            'title' => 'crear formulario de plantilla',
            'description' => 'Abrir el formulario de creación de plantilla de tareas',
        ],
        'households.tasks.templates.store' => [
            'title' => 'guardar plantillas de tareas',
            'description' => 'Crear una plantilla de tareas del hogar',
        ],
        'households.tasks.templates.show' => [
            'title' => 'ver plantilla de tareas',
            'description' => 'Ver el detalle de una plantilla de tareas',
        ],
        'households.tasks.templates.edit' => [
            'title' => 'editar plantilla de tareas',
            'description' => 'Abrir el formulario de edición de una plantilla de tareas',
        ],
        'households.tasks.templates.update' => [
            'title' => 'actualizar plantillas de tareas',
            'description' => 'Actualizar una plantilla de tareas del hogar',
        ],
        'households.tasks.templates.destroy' => [
            'title' => 'eliminar plantillas de tareas',
            'description' => 'Eliminar una plantilla de tareas del hogar',
        ],
        'households.tasks.templates.preview' => [
            'title' => 'previsualizar plantilla de tareas',
            'description' => 'Previsualizar y personalizar una plantilla antes de crear una rutina',
        ],
        'households.tasks.templates.use' => [
            'title' => 'usar plantilla de tareas',
            'description' => 'Crear una rutina en el hogar a partir de una plantilla',
        ],
    ],

];
