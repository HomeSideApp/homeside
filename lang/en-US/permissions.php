<?php

return [

    'groups' => [
        'admin' => 'Admin',
        'contacts' => 'Contacts',
        'dashboard' => 'Dashboard',
        'economy' => 'Economy',
        'households' => 'Households',
        'inventory' => 'Inventory',
        'job_monitoring' => 'Job Monitoring',
        'lists' => 'Lists',
        'products' => 'Products',
        'recipes' => 'Recipes',
        'registrations' => 'Registrations',
        'tasks' => 'Tasks',
        'saas' => 'SaaS',
    ],

    'items' => [
        'saas.plans.index' => [
            'title' => 'view saas plans',
            'description' => 'View SaaS plans',
        ],
        'saas.billing.index' => [
            'title' => 'view saas billing',
            'description' => 'View SaaS billing',
        ],
        'saas.upgrade.store' => [
            'title' => 'store saas upgrade',
            'description' => 'Start a plan upgrade',
        ],
        'saas.redeem.store' => [
            'title' => 'store saas promotion redemption',
            'description' => 'Redeem a SaaS promotion code',
        ],
        'admin.saas.billing.view' => [
            'title' => 'view admin saas billing',
            'description' => 'View SaaS billing (admin)',
        ],
        'admin.saas.plans.manage' => [
            'title' => 'manage admin saas plans',
            'description' => 'Manage SaaS plans (admin)',
        ],
        'admin.saas.grants.manage' => [
            'title' => 'manage admin saas grants',
            'description' => 'Manage SaaS grants (admin)',
        ],
        'admin.saas.promotions.manage' => [
            'title' => 'manage admin saas promotions',
            'description' => 'Manage SaaS promotions (admin)',
        ],
        'admin.ai-providers' => [
            'title' => 'view global ai providers',
            'description' => 'View global AI providers',
        ],
        'admin.ai-providers.default' => [
            'title' => 'default global ai providers',
            'description' => 'Mark a global AI provider as default',
        ],
        'admin.ai-providers.destroy' => [
            'title' => 'delete global ai providers',
            'description' => 'Delete global AI providers',
        ],
        'admin.ai-providers.store' => [
            'title' => 'create global ai providers',
            'description' => 'Create global AI providers',
        ],
        'admin.ai-providers.test' => [
            'title' => 'test global ai providers',
            'description' => 'Test connection of global AI providers',
        ],
        'admin.ai-providers.test-config' => [
            'title' => 'test config global ai providers',
            'description' => 'Test configuration of global AI providers without saving',
        ],
        'admin.ai-providers.update' => [
            'title' => 'update global ai providers',
            'description' => 'Update global AI providers',
        ],
        'admin.ai-settings.global-prompt' => [
            'title' => 'update global ai prompt',
            'description' => 'Update global AI prompt',
        ],
        'admin.ai-settings.module-prompt' => [
            'title' => 'update module ai prompt',
            'description' => 'Update per-module AI prompt',
        ],
        'admin.categories' => [
            'title' => 'view categories',
            'description' => 'View categories',
        ],
        'admin.categories.create' => [
            'title' => 'create category form',
            'description' => 'Create category form',
        ],
        'admin.categories.destroy' => [
            'title' => 'delete categories',
            'description' => 'Delete categories',
        ],

        'admin.inventory-categories.index' => [
            'title' => 'list inventory categories',
            'description' => 'View the global inventory category catalogue',
        ],
        'admin.inventory-categories.store' => [
            'title' => 'create inventory categories',
            'description' => 'Create global inventory categories',
        ],
        'admin.inventory-categories.update' => [
            'title' => 'edit inventory categories',
            'description' => 'Update global inventory categories',
        ],
        'admin.inventory-categories.destroy' => [
            'title' => 'delete inventory categories',
            'description' => 'Delete global inventory categories',
        ],
        'admin.categories.edit' => [
            'title' => 'edit categories',
            'description' => 'Edit category form',
        ],
        'admin.categories.store' => [
            'title' => 'create categories',
            'description' => 'Create categories',
        ],
        'admin.categories.update' => [
            'title' => 'update categories',
            'description' => 'Update categories',
        ],
        'admin.payment-methods.destroy' => [
            'title' => 'admin payment methods destroy',
            'description' => 'Global payment methods (destroy)',
        ],
        'admin.payment-methods.index' => [
            'title' => 'admin payment methods index',
            'description' => 'Global payment methods (index)',
        ],
        'admin.payment-methods.store' => [
            'title' => 'admin payment methods store',
            'description' => 'Global payment methods (store)',
        ],
        'admin.payment-methods.update' => [
            'title' => 'admin payment methods update',
            'description' => 'Global payment methods (update)',
        ],
        'admin.personal-products.generate-icon' => [
            'title' => 'generate personal product icon',
            'description' => 'Generate the icon of a shared personal product',
        ],
        'admin.personal-products.index' => [
            'title' => 'view personal products',
            'description' => 'View shared personal products',
        ],
        'admin.personal-products.promote' => [
            'title' => 'promote personal product',
            'description' => 'Promote a shared personal product to a global product',
        ],
        'admin.personal-products.show' => [
            'title' => 'view personal product',
            'description' => 'View a shared personal product',
        ],
        'admin.products' => [
            'title' => 'view admin products',
            'description' => 'View admin products',
        ],
        'admin.products.create' => [
            'title' => 'create product form',
            'description' => 'Create product form',
        ],
        'admin.products.destroy' => [
            'title' => 'delete products',
            'description' => 'Delete products',
        ],
        'admin.products.edit' => [
            'title' => 'edit products',
            'description' => 'Edit product form',
        ],
        'admin.products.store' => [
            'title' => 'create admin products',
            'description' => 'Create admin products',
        ],
        'admin.products.update' => [
            'title' => 'update products',
            'description' => 'Update products',
        ],
        'admin.roles' => [
            'title' => 'view roles',
            'description' => 'View roles',
        ],
        'admin.roles.create' => [
            'title' => 'create role form',
            'description' => 'Create role form',
        ],
        'admin.roles.destroy' => [
            'title' => 'delete roles',
            'description' => 'Delete roles',
        ],
        'admin.roles.edit' => [
            'title' => 'edit roles',
            'description' => 'Edit role form',
        ],
        'admin.roles.show' => [
            'title' => 'show role',
            'description' => 'View role',
        ],
        'admin.roles.store' => [
            'title' => 'store roles',
            'description' => 'Store roles',
        ],
        'admin.roles.update' => [
            'title' => 'update roles',
            'description' => 'Update roles',
        ],
        'admin.translations' => [
            'title' => 'view translations',
            'description' => 'View translations panel',
        ],
        'admin.translations.destroy' => [
            'title' => 'delete translations',
            'description' => 'Delete translations',
        ],
        'admin.translations.generate' => [
            'title' => 'generate translations with AI',
            'description' => 'Generate translations with AI',
        ],
        'admin.translations.publish' => [
            'title' => 'publish translations',
            'description' => 'Publish and unpublish translations',
        ],
        'admin.translations.store' => [
            'title' => 'store translations',
            'description' => 'Create translations',
        ],
        'admin.translations.update' => [
            'title' => 'update translations',
            'description' => 'Update translations',
        ],
        'admin.users' => [
            'title' => 'view users',
            'description' => 'View users',
        ],
        'admin.users.assign-roles' => [
            'title' => 'assign roles to users',
            'description' => 'Assign roles to users',
        ],
        'admin.users.block' => [
            'title' => 'block user',
            'description' => 'Block user (lifecycle)',
        ],
        'admin.users.create' => [
            'title' => 'create user form',
            'description' => 'Create user form',
        ],
        'admin.users.delete' => [
            'title' => 'delete user',
            'description' => 'Delete user (lifecycle)',
        ],
        'admin.users.delete-and-block' => [
            'title' => 'delete and block user',
            'description' => 'Delete and block user (lifecycle)',
        ],
        'admin.users.destroy' => [
            'title' => 'delete users',
            'description' => 'Delete users',
        ],
        'admin.users.edit' => [
            'title' => 'edit users',
            'description' => 'Edit user form',
        ],
        'admin.users.store' => [
            'title' => 'store users',
            'description' => 'Store users',
        ],
        'admin.users.suspend' => [
            'title' => 'suspend user',
            'description' => 'Suspend user (lifecycle)',
        ],
        'admin.users.unblock' => [
            'title' => 'unblock user',
            'description' => 'Unblock user (lifecycle)',
        ],
        'admin.users.update' => [
            'title' => 'update users',
            'description' => 'Update users',
        ],
        'api.v1.admin.translations.destroy' => [
            'title' => 'translations api destroy',
            'description' => 'API: translations (destroy)',
        ],
        'api.v1.admin.translations.generate' => [
            'title' => 'translations api generate',
            'description' => 'API: translations (generate)',
        ],
        'api.v1.admin.translations.index' => [
            'title' => 'translations api index',
            'description' => 'API: translations (index)',
        ],
        'api.v1.admin.translations.publish' => [
            'title' => 'translations api publish',
            'description' => 'API: translations (publish)',
        ],
        'api.v1.admin.translations.store' => [
            'title' => 'translations api store',
            'description' => 'API: translations (store)',
        ],
        'api.v1.admin.translations.update' => [
            'title' => 'translations api update',
            'description' => 'API: translations (update)',
        ],
        'scramble.docs.ui' => [
            'title' => 'view api documentation',
            'description' => 'View API documentation',
        ],
        'admin.images.approve' => [
            'title' => 'approve images',
            'description' => 'Approve images',
        ],
        'admin.products.generate-images' => [
            'title' => 'generate product images',
            'description' => 'Generate product images',
        ],
        'admin.products.pending' => [
            'title' => 'view pending products',
            'description' => 'View pending products',
        ],
        'households.products.quick-create' => [
            'title' => 'quick create products',
            'description' => 'Quick create products',
        ],
        'households.products.store' => [
            'title' => 'store products',
            'description' => 'Create products',
        ],
        'admin.registration-blocks.release' => [
            'title' => 'release registration blocks',
            'description' => 'Release registration blocks',
        ],
        'admin.registration-blocks.view' => [
            'title' => 'view registration blocks',
            'description' => 'View registration blocks',
        ],
        'admin.registrations.approve' => [
            'title' => 'approve registrations',
            'description' => 'Approve registrations',
        ],
        'admin.registrations.manage-settings' => [
            'title' => 'manage registration settings',
            'description' => 'Manage registration settings',
        ],
        'admin.registrations.reject' => [
            'title' => 'reject registrations',
            'description' => 'Reject registrations',
        ],
        'admin.registrations.release-rejection' => [
            'title' => 'release registration rejections',
            'description' => 'Release registration rejections',
        ],
        'admin.registrations.view' => [
            'title' => 'view registrations',
            'description' => 'View registrations',
        ],
        'contacts.create' => [
            'title' => 'create contacts',
            'description' => 'Create contacts',
        ],
        'contacts.delete' => [
            'title' => 'delete contacts',
            'description' => 'Delete contacts',
        ],
        'contacts.home.create' => [
            'title' => 'create household contacts',
            'description' => 'Create household contacts',
        ],
        'contacts.home.delete' => [
            'title' => 'delete household contacts',
            'description' => 'Delete household contacts',
        ],
        'contacts.home.update' => [
            'title' => 'update household contacts',
            'description' => 'Update household contacts',
        ],
        'contacts.home.view' => [
            'title' => 'view household contacts',
            'description' => 'View household contacts',
        ],
        'contacts.sources.create' => [
            'title' => 'create contact sources',
            'description' => 'Create contact sources',
        ],
        'contacts.sources.delete' => [
            'title' => 'delete contact sources',
            'description' => 'Delete contact sources',
        ],
        'contacts.sources.sync' => [
            'title' => 'sync contact sources',
            'description' => 'Sync contact sources',
        ],
        'contacts.sources.update' => [
            'title' => 'update contact sources',
            'description' => 'Update contact sources',
        ],
        'contacts.sources.view' => [
            'title' => 'view contact sources',
            'description' => 'View contact sources',
        ],
        'contacts.update' => [
            'title' => 'update contacts',
            'description' => 'Update contacts',
        ],
        'contacts.view' => [
            'title' => 'view contacts',
            'description' => 'View contacts',
        ],
        'dashboard' => [
            'title' => 'view dashboard',
            'description' => 'View dashboard',
        ],
        'economy.categories.index' => [
            'title' => 'list economy categories',
            'description' => 'List the economy category catalogue',
        ],
        'economy.crypto-assets.index' => [
            'title' => 'list crypto assets',
            'description' => 'List the active crypto asset catalogue',
        ],
        'economy.me.accounts.archive' => [
            'title' => 'personal economy accounts archive',
            'description' => 'User private accounts (archive)',
        ],
        'economy.me.accounts.create' => [
            'title' => 'personal economy accounts create',
            'description' => 'User private accounts (create)',
        ],
        'economy.me.accounts.destroy' => [
            'title' => 'personal economy accounts destroy',
            'description' => 'User private accounts (destroy)',
        ],
        'economy.me.accounts.edit' => [
            'title' => 'personal economy accounts edit',
            'description' => 'User private accounts (edit)',
        ],
        'economy.me.accounts.index' => [
            'title' => 'personal economy accounts index',
            'description' => 'User private accounts (index)',
        ],
        'economy.me.accounts.show' => [
            'title' => 'personal economy accounts show',
            'description' => 'User private accounts (show)',
        ],
        'economy.me.accounts.store' => [
            'title' => 'personal economy accounts store',
            'description' => 'User private accounts (store)',
        ],
        'economy.me.accounts.update' => [
            'title' => 'personal economy accounts update',
            'description' => 'User private accounts (update)',
        ],
        'economy.me.attachments.destroy' => [
            'title' => 'personal economy attachments destroy',
            'description' => 'Private transaction attachments (destroy)',
        ],
        'economy.me.attachments.file' => [
            'title' => 'personal economy attachments file',
            'description' => 'Private transaction attachments (file)',
        ],
        'economy.me.attachments.store' => [
            'title' => 'personal economy attachments store',
            'description' => 'Private transaction attachments (store)',
        ],
        'economy.me.create' => [
            'title' => 'create personal economy form',
            'description' => 'Create private transaction form',
        ],
        'economy.me.destroy' => [
            'title' => 'delete personal economy',
            'description' => 'Delete private transaction',
        ],
        'economy.me.documents.destroy' => [
            'title' => 'personal economy api documents destroy',
            'description' => 'API: private documents (destroy)',
        ],
        'economy.me.documents.index' => [
            'title' => 'personal economy api documents index',
            'description' => 'API: private documents (index)',
        ],
        'economy.me.documents.show' => [
            'title' => 'personal economy api documents show',
            'description' => 'API: private documents (show)',
        ],
        'economy.me.documents.store' => [
            'title' => 'personal economy api documents store',
            'description' => 'API: private documents (store)',
        ],
        'economy.me.documents.update' => [
            'title' => 'personal economy api documents update',
            'description' => 'API: private documents (update)',
        ],
        'economy.me.edit' => [
            'title' => 'edit personal economy',
            'description' => 'Edit private transaction',
        ],
        'economy.me.imports.allow-ai' => [
            'title' => 'allow ai for personal economy imports',
            'description' => 'Grant AI receipt consent and retry a private import',
        ],
        'economy.me.imports.confirm' => [
            'title' => 'personal economy api imports confirm',
            'description' => 'API: confirm private import',
        ],
        'economy.me.imports.create' => [
            'title' => 'Create personal economy import form',
            'description' => 'Open the private economic document import form.',
        ],
        'economy.me.imports.destroy' => [
            'title' => 'personal economy api imports destroy',
            'description' => 'API: private imports (destroy)',
        ],
        'economy.me.imports.discard' => [
            'title' => 'personal economy api imports discard',
            'description' => 'API: discard private import',
        ],
        'economy.me.imports.index' => [
            'title' => 'list personal economy imports',
            'description' => 'List private imports',
        ],
        'economy.me.imports.reprocess' => [
            'title' => 'reprocess personal economy imports',
            'description' => 'Reframe and reanalyze private imports',
        ],
        'economy.me.imports.retry' => [
            'title' => 'personal economy api imports retry',
            'description' => 'API: retry private import',
        ],
        'economy.me.imports.show' => [
            'title' => 'personal economy api imports show',
            'description' => 'API: private imports (show)',
        ],
        'economy.me.imports.store' => [
            'title' => 'personal economy api imports store',
            'description' => 'API: private imports (store)',
        ],
        'economy.me.imports.update' => [
            'title' => 'personal economy api imports update',
            'description' => 'API: private imports (update)',
        ],
        'economy.me.index' => [
            'title' => 'view personal economy',
            'description' => 'View private account summary',
        ],
        'economy.me.payment-methods.destroy' => [
            'title' => 'personal payment methods destroy',
            'description' => 'User payment methods (destroy)',
        ],
        'economy.me.payment-methods.index' => [
            'title' => 'personal payment methods index',
            'description' => 'User payment methods (index)',
        ],
        'economy.me.payment-methods.show' => [
            'title' => 'personal payment methods api show',
            'description' => 'API: user payment methods (show)',
        ],
        'economy.me.payment-methods.store' => [
            'title' => 'personal payment methods store',
            'description' => 'User payment methods (store)',
        ],
        'economy.me.payment-methods.update' => [
            'title' => 'personal payment methods update',
            'description' => 'User payment methods (update)',
        ],
        'economy.me.show' => [
            'title' => 'view personal economy transaction',
            'description' => 'View private transaction',
        ],
        'economy.me.store' => [
            'title' => 'store personal economy',
            'description' => 'Store private transaction',
        ],
        'economy.me.totals' => [
            'title' => 'personal economy api totals',
            'description' => 'API: personal totals',
        ],
        'economy.me.transactions.destroy' => [
            'title' => 'personal economy api transactions destroy',
            'description' => 'API: private transactions (destroy)',
        ],
        'economy.me.transactions.index' => [
            'title' => 'personal economy api transactions index',
            'description' => 'API: private transactions (index)',
        ],
        'economy.me.transactions.show' => [
            'title' => 'personal economy api transactions show',
            'description' => 'API: private transactions (show)',
        ],
        'economy.me.transactions.store' => [
            'title' => 'personal economy api transactions store',
            'description' => 'API: private transactions (store)',
        ],
        'economy.me.transactions.update' => [
            'title' => 'personal economy api transactions update',
            'description' => 'API: private transactions (update)',
        ],
        'economy.me.update' => [
            'title' => 'update personal economy',
            'description' => 'Update private transaction',
        ],
        'economy.me.reimbursements.paid' => [
            'title' => 'mark personal reimbursement paid',
            'description' => 'Mark a private external reimbursement as paid',
        ],
        'households.economy.accounts.archive' => [
            'title' => 'household economy accounts archive',
            'description' => 'Archive or restore household accounts',
        ],
        'households.economy.accounts.create' => [
            'title' => 'household economy accounts create',
            'description' => 'Create household accounts form',
        ],
        'households.economy.accounts.destroy' => [
            'title' => 'household economy accounts destroy',
            'description' => 'Delete household accounts',
        ],
        'households.economy.accounts.edit' => [
            'title' => 'household economy accounts edit',
            'description' => 'Edit household accounts form',
        ],
        'households.economy.accounts.index' => [
            'title' => 'household economy accounts index',
            'description' => 'View household accounts',
        ],
        'households.economy.accounts.show' => [
            'title' => 'household economy accounts show',
            'description' => 'View a household account',
        ],
        'households.economy.accounts.store' => [
            'title' => 'household economy accounts store',
            'description' => 'Create household accounts',
        ],
        'households.economy.accounts.update' => [
            'title' => 'household economy accounts update',
            'description' => 'Update household accounts',
        ],
        'households.economy.payment-methods.destroy' => [
            'title' => 'household payment methods destroy',
            'description' => 'Delete household-context payment methods',
        ],
        'households.economy.payment-methods.index' => [
            'title' => 'household payment methods index',
            'description' => 'View household-context payment methods',
        ],
        'households.economy.payment-methods.store' => [
            'title' => 'household payment methods store',
            'description' => 'Create household-context payment methods',
        ],
        'households.economy.payment-methods.update' => [
            'title' => 'household payment methods update',
            'description' => 'Update household-context payment methods',
        ],
        'households.economy.reimbursements.paid' => [
            'title' => 'mark household reimbursement paid',
            'description' => 'Mark a household private reimbursement as paid',
        ],
        'households.economy.settle.close' => [
            'title' => 'close settlement cycle',
            'description' => 'Close the open settlement cycle and start a new one',
        ],
        'households.economy.settle.index' => [
            'title' => 'view settlement page',
            'description' => 'View the household settlement page',
        ],
        'households.economy.settle.payments.paid' => [
            'title' => 'mark settlement payment paid',
            'description' => 'Mark a settlement payment as paid',
        ],
        'households.economy.attachments.destroy' => [
            'title' => 'household economy attachments destroy',
            'description' => 'Household transaction attachments (destroy)',
        ],
        'households.economy.attachments.file' => [
            'title' => 'household economy attachments file',
            'description' => 'Household transaction attachments (file)',
        ],
        'households.economy.attachments.store' => [
            'title' => 'household economy attachments store',
            'description' => 'Household transaction attachments (store)',
        ],
        'households.economy.create' => [
            'title' => 'create economy form',
            'description' => 'Create transaction form',
        ],
        'households.economy.destroy' => [
            'title' => 'delete economy',
            'description' => 'Delete transaction',
        ],
        'households.economy.documents.destroy' => [
            'title' => 'economy api documents destroy',
            'description' => 'API: household documents (destroy)',
        ],
        'households.economy.documents.index' => [
            'title' => 'economy api documents index',
            'description' => 'API: household documents (index)',
        ],
        'households.economy.documents.show' => [
            'title' => 'economy api documents show',
            'description' => 'API: household documents (show)',
        ],
        'households.economy.documents.store' => [
            'title' => 'economy api documents store',
            'description' => 'API: household documents (store)',
        ],
        'households.economy.documents.update' => [
            'title' => 'economy api documents update',
            'description' => 'API: household documents (update)',
        ],
        'households.economy.edit' => [
            'title' => 'edit economy',
            'description' => 'Edit transaction',
        ],
        'households.economy.imports.allow-ai' => [
            'title' => 'allow ai for household economy imports',
            'description' => 'Grant AI receipt consent and retry a household import',
        ],
        'households.economy.imports.confirm' => [
            'title' => 'economy api imports confirm',
            'description' => 'API: confirm household import',
        ],
        'households.economy.imports.create' => [
            'title' => 'Create household economy import form',
            'description' => 'Open the household economic document import form.',
        ],
        'households.economy.imports.destroy' => [
            'title' => 'economy api imports destroy',
            'description' => 'API: household imports (destroy)',
        ],
        'households.economy.imports.discard' => [
            'title' => 'economy api imports discard',
            'description' => 'API: discard household import',
        ],
        'households.economy.imports.index' => [
            'title' => 'list household economy imports',
            'description' => 'List household imports',
        ],
        'households.economy.imports.reprocess' => [
            'title' => 'reprocess household economy imports',
            'description' => 'Reframe and reanalyze household imports',
        ],
        'households.economy.imports.retry' => [
            'title' => 'economy api imports retry',
            'description' => 'API: retry household import',
        ],
        'households.economy.imports.show' => [
            'title' => 'economy api imports show',
            'description' => 'API: household imports (show)',
        ],
        'households.economy.imports.store' => [
            'title' => 'economy api imports store',
            'description' => 'API: household imports (store)',
        ],
        'households.economy.imports.update' => [
            'title' => 'economy api imports update',
            'description' => 'API: household imports (update)',
        ],
        'households.economy.index' => [
            'title' => 'view economy',
            'description' => 'View transactions',
        ],
        'households.economy.show' => [
            'title' => 'view economy transaction',
            'description' => 'View transaction',
        ],
        'households.economy.store' => [
            'title' => 'store economy',
            'description' => 'Store transaction',
        ],
        'households.economy.transactions.destroy' => [
            'title' => 'economy api transactions destroy',
            'description' => 'API: household transactions (destroy)',
        ],
        'households.economy.transactions.index' => [
            'title' => 'economy api transactions index',
            'description' => 'API: household transactions (index)',
        ],
        'households.economy.transactions.show' => [
            'title' => 'economy api transactions show',
            'description' => 'API: household transactions (show)',
        ],
        'households.economy.transactions.store' => [
            'title' => 'economy api transactions store',
            'description' => 'API: household transactions (store)',
        ],
        'households.economy.transactions.update' => [
            'title' => 'economy api transactions update',
            'description' => 'API: household transactions (update)',
        ],
        'households.economy.update' => [
            'title' => 'update economy',
            'description' => 'Update transaction',
        ],
        'households.ai-providers.destroy' => [
            'title' => 'delete ai providers',
            'description' => 'Delete household AI providers',
        ],
        'households.ai-providers.index' => [
            'title' => 'view ai providers',
            'description' => 'View household AI providers',
        ],
        'households.ai-providers.store' => [
            'title' => 'create ai providers',
            'description' => 'Create household AI providers',
        ],
        'households.ai-providers.test' => [
            'title' => 'test ai providers',
            'description' => 'Test connection of AI providers',
        ],
        'households.ai-providers.test-config' => [
            'title' => 'test config ai providers',
            'description' => 'Test configuration of AI providers without saving',
        ],
        'households.ai-providers.update' => [
            'title' => 'update ai providers',
            'description' => 'Update household AI providers',
        ],
        'households.create' => [
            'title' => 'create household form',
            'description' => 'Create household form',
        ],
        'households.destroy' => [
            'title' => 'delete households',
            'description' => 'Delete household',
        ],
        'households.edit' => [
            'title' => 'edit households',
            'description' => 'Edit household',
        ],
        'households.index' => [
            'title' => 'view households',
            'description' => 'View households',
        ],
        'households.invite' => [
            'title' => 'invite members',
            'description' => 'Invite members',
        ],
        'households.invite-links.destroy' => [
            'title' => 'revoke household invite links',
            'description' => 'Revoke household invite links',
        ],
        'households.invite-links.store' => [
            'title' => 'create household invite links',
            'description' => 'Create household invite links',
        ],
        'households.members.permissions' => [
            'title' => 'manage member permissions',
            'description' => 'Manage household member permissions',
        ],
        'households.ownership.transfer' => [
            'title' => 'transfer household ownership',
            'description' => 'Transfer household ownership',
        ],
        'households.remove' => [
            'title' => 'remove members',
            'description' => 'Remove members',
        ],
        'households.settings.edit' => [
            'title' => 'edit household settings',
            'description' => 'Edit household settings',
        ],
        'households.settings.update' => [
            'title' => 'update household settings',
            'description' => 'Update household settings',
        ],
        'households.show' => [
            'title' => 'view household',
            'description' => 'View a household',
        ],
        'households.store' => [
            'title' => 'store households',
            'description' => 'Store household',
        ],
        'households.switch' => [
            'title' => 'switch household',
            'description' => 'Switch active household',
        ],
        'households.update' => [
            'title' => 'update households',
            'description' => 'Update household',
        ],
        'households.lists.create' => [
            'title' => 'create lists',
            'description' => 'Create lists form',
        ],
        'households.lists.destroy' => [
            'title' => 'delete lists',
            'description' => 'Delete lists',
        ],
        'households.lists.index' => [
            'title' => 'view lists',
            'description' => 'View lists',
        ],
        'households.lists.items.destroy' => [
            'title' => 'delete list items',
            'description' => 'Delete list items',
        ],
        'households.lists.items.store' => [
            'title' => 'store list items',
            'description' => 'Add list items',
        ],
        'households.lists.items.update' => [
            'title' => 'update list items',
            'description' => 'Update list items',
        ],
        'households.lists.search-products' => [
            'title' => 'search products in list',
            'description' => 'Search products in a list',
        ],
        'households.lists.search-products.quick-create' => [
            'title' => 'quick create and add product',
            'description' => 'Quick create and add product to list',
        ],
        'households.lists.show' => [
            'title' => 'view list',
            'description' => 'View a list',
        ],
        'households.lists.store' => [
            'title' => 'store lists',
            'description' => 'Store lists',
        ],
        'households.lists.update' => [
            'title' => 'update lists',
            'description' => 'Update lists',
        ],
        'sync.changes' => [
            'title' => 'read offline changes',
            'description' => 'Read the offline sync delta',
        ],
        'sync.push' => [
            'title' => 'push offline changes',
            'description' => 'Push the batch of offline operations',
        ],
        'households.recipes.add-to-list' => [
            'title' => 'add recipe to list',
            'description' => 'Add recipe ingredients to a list',
        ],
        'households.recipes.index' => [
            'title' => 'view household recipes',
            'description' => 'View household recipes',
        ],
        'households.recipes.share' => [
            'title' => 'share recipes',
            'description' => 'Share recipes with the household',
        ],
        'households.recipes.unshare' => [
            'title' => 'unshare recipes',
            'description' => 'Stop sharing recipes',
        ],
        'recipes.cook' => [
            'title' => 'cook recipe',
            'description' => 'Cooking mode',
        ],
        'recipes.create' => [
            'title' => 'create recipe form',
            'description' => 'Create recipe form',
        ],
        'recipes.destroy' => [
            'title' => 'delete recipes',
            'description' => 'Delete recipes',
        ],
        'recipes.edit' => [
            'title' => 'edit recipe form',
            'description' => 'Edit recipe form',
        ],
        'recipes.export' => [
            'title' => 'export recipes',
            'description' => 'Export recipes',
        ],
        'recipes.export.cooklang' => [
            'title' => 'export cooklang',
            'description' => 'Export Cooklang recipe',
        ],
        'recipes.fork' => [
            'title' => 'fork recipes',
            'description' => 'Fork recipes',
        ],
        'recipes.import' => [
            'title' => 'import recipes',
            'description' => 'Import recipes',
        ],
        'recipes.import.cooklang' => [
            'title' => 'import cooklang',
            'description' => 'Import Cooklang recipe',
        ],
        'recipes.import.json-ld' => [
            'title' => 'import json-ld',
            'description' => 'Import JSON-LD recipe',
        ],
        'recipes.import.review' => [
            'title' => 'review import',
            'description' => 'Review import',
        ],
        'recipes.index' => [
            'title' => 'view my recipes',
            'description' => 'View my recipes',
        ],
        'recipes.show' => [
            'title' => 'view recipe',
            'description' => 'View a recipe',
        ],
        'recipes.store' => [
            'title' => 'store recipes',
            'description' => 'Store recipes',
        ],
        'recipes.update' => [
            'title' => 'update recipes',
            'description' => 'Update recipes',
        ],
        'jobs-monitor.index' => [
            'title' => 'view job monitoring dashboard',
            'description' => 'View job monitoring dashboard',
        ],
        'jobs-monitor.jobs' => [
            'title' => 'view job runs',
            'description' => 'View list of job runs',
        ],
        'jobs-monitor.retry' => [
            'title' => 'retry failed jobs',
            'description' => 'Retry failed jobs',
        ],
        'jobs-monitor.show' => [
            'title' => 'view job run',
            'description' => 'View details of a job run',
        ],
        'households.inventory.index' => [
            'title' => 'view household inventory',
            'description' => 'View the household inventory and locations overview',
        ],
        'households.inventory.storage.index' => [
            'title' => 'view household storage',
            'description' => 'View the household storage locations workspace',
        ],
        'households.inventory.move' => [
            'title' => 'move household inventory items',
            'description' => 'Move items or lots between storage locations',
        ],
        'households.inventory.items.index' => [
            'title' => 'list inventory items',
            'description' => 'List the household inventory items',
        ],
        'households.inventory.items.create' => [
            'title' => 'create inventory item form',
            'description' => 'Open the form to create an inventory item',
        ],
        'households.inventory.items.store' => [
            'title' => 'store inventory items',
            'description' => 'Create a new inventory item',
        ],
        'households.inventory.items.show' => [
            'title' => 'view inventory item',
            'description' => 'View an inventory item detail',
        ],
        'households.inventory.items.edit' => [
            'title' => 'edit inventory item',
            'description' => 'Open the form to edit an inventory item',
        ],
        'households.inventory.items.update' => [
            'title' => 'update inventory items',
            'description' => 'Update an existing inventory item',
        ],
        'households.inventory.items.archive' => [
            'title' => 'archive inventory items',
            'description' => 'Archive or retire an inventory item',
        ],
        'households.inventory.items.move' => [
            'title' => 'move inventory item',
            'description' => 'Move quantity lots of an inventory item',
        ],
        'households.inventory.items.individualize' => [
            'title' => 'individualize inventory items',
            'description' => 'Create individualized units for an inventory item',
        ],
        'households.inventory.items.stock' => [
            'title' => 'adjust inventory stock',
            'description' => 'Manually adjust the stock of an inventory item',
        ],
        'households.inventory.items.qr' => [
            'title' => 'view inventory item QR',
            'description' => 'Generate the QR code of an inventory item',
        ],
        'households.inventory.locations.index' => [
            'title' => 'list inventory locations',
            'description' => 'List the household storage locations',
        ],
        'households.inventory.locations.create' => [
            'title' => 'create inventory location form',
            'description' => 'Open the form to create a storage location',
        ],
        'households.inventory.locations.store' => [
            'title' => 'store inventory locations',
            'description' => 'Create a new storage location',
        ],
        'households.inventory.locations.show' => [
            'title' => 'view inventory location',
            'description' => 'View a storage location detail',
        ],
        'households.inventory.locations.edit' => [
            'title' => 'edit inventory location',
            'description' => 'Open the form to edit a storage location',
        ],
        'households.inventory.locations.update' => [
            'title' => 'update inventory locations',
            'description' => 'Update an existing storage location',
        ],
        'households.inventory.locations.destroy' => [
            'title' => 'delete inventory locations',
            'description' => 'Delete an empty storage location',
        ],
        'households.inventory.locations.move' => [
            'title' => 'move inventory location',
            'description' => 'Move a storage location inside the location tree',
        ],
        'households.inventory.locations.qr' => [
            'title' => 'view inventory location QR',
            'description' => 'Generate the QR code of a storage location',
        ],
        'households.inventory.locations.photo.store' => [
            'title' => 'upload inventory location photo',
            'description' => 'Upload or replace the photo of a storage location',
        ],
        'households.inventory.locations.photo.destroy' => [
            'title' => 'delete inventory location photo',
            'description' => 'Remove the photo of a storage location',
        ],
        'households.inventory.locations.photo.show' => [
            'title' => 'view inventory location photo',
            'description' => 'View the photo of a storage location',
        ],
        'households.inventory.categories.index' => [
            'title' => 'list inventory categories',
            'description' => 'List the household inventory categories',
        ],
        'households.inventory.loans.index' => [
            'title' => 'list inventory loans',
            'description' => 'List inventory loans and pending returns',
        ],
        'households.inventory.loans.store' => [
            'title' => 'store inventory loans',
            'description' => 'Register a new inventory loan',
        ],
        'households.inventory.loans.return' => [
            'title' => 'return inventory loans',
            'description' => 'Register the partial or full return of a loan',
        ],
        'households.inventory.scan' => [
            'title' => 'scan inventory codes',
            'description' => 'Resolve an inventory or location code from a QR scan',
        ],
        'households.inventory.qr' => [
            'title' => 'view inventory QR codes',
            'description' => 'Generate QR codes for inventory items and locations',
        ],
        'households.tasks.index' => [
            'title' => 'view household tasks hub',
            'description' => 'View the household tasks hub, KPIs and lists',
        ],
        'households.tasks.calendar' => [
            'title' => 'view tasks calendar',
            'description' => 'View household task occurrences in the calendar',
        ],
        'households.tasks.create' => [
            'title' => 'create task form',
            'description' => 'Open the unified task creation form',
        ],
        'households.tasks.store' => [
            'title' => 'store household tasks',
            'description' => 'Create a task, routine or maintenance intervention',
        ],
        'households.tasks.show' => [
            'title' => 'view household task',
            'description' => 'View a task, routine or maintenance detail',
        ],
        'households.tasks.edit' => [
            'title' => 'edit household task',
            'description' => 'Open the unified edit form for a task',
        ],
        'households.tasks.update' => [
            'title' => 'update household tasks',
            'description' => 'Update a task, routine or maintenance intervention',
        ],
        'households.tasks.destroy' => [
            'title' => 'delete household tasks',
            'description' => 'Delete a task and its configuration',
        ],
        'households.tasks.complete' => [
            'title' => 'complete household tasks',
            'description' => 'Mark a task or occurrence as completed',
        ],
        'households.tasks.start' => [
            'title' => 'start household tasks',
            'description' => 'Start a task execution',
        ],
        'households.tasks.pause' => [
            'title' => 'pause household tasks',
            'description' => 'Pause a task or routine',
        ],
        'households.tasks.resume' => [
            'title' => 'resume household tasks',
            'description' => 'Resume a paused task or routine',
        ],
        'households.tasks.archive' => [
            'title' => 'archive household tasks',
            'description' => 'Archive a task, routine or template',
        ],
        'households.tasks.duplicate' => [
            'title' => 'duplicate household tasks',
            'description' => 'Duplicate a task or routine',
        ],
        'households.tasks.reschedule' => [
            'title' => 'reschedule household tasks',
            'description' => 'Reschedule one or future task occurrences',
        ],
        'households.tasks.reassign' => [
            'title' => 'reassign household tasks',
            'description' => 'Change the assigned member of a task',
        ],
        'households.tasks.rotations.update' => [
            'title' => 'manage task rotations',
            'description' => 'Update rotation members and next turn for a task',
        ],
        'households.tasks.comments.store' => [
            'title' => 'comment on household tasks',
            'description' => 'Post a threaded comment on a task or incident',
        ],
        'households.tasks.executions.show' => [
            'title' => 'view task execution',
            'description' => 'View the live execution page of a task or maintenance',
        ],
        'households.tasks.executions.start' => [
            'title' => 'start task execution',
            'description' => 'Start an execution occurrence',
        ],
        'households.tasks.executions.pause' => [
            'title' => 'pause task execution',
            'description' => 'Pause an execution occurrence',
        ],
        'households.tasks.executions.resume' => [
            'title' => 'resume task execution',
            'description' => 'Resume a paused execution occurrence',
        ],
        'households.tasks.executions.complete' => [
            'title' => 'complete task execution',
            'description' => 'Mark an execution occurrence completed with details',
        ],
        'households.tasks.executions.finalize' => [
            'title' => 'finalize maintenance intervention',
            'description' => 'Confirm the final intervention data, stock and economics',
        ],
        'households.tasks.routines.index' => [
            'title' => 'list routines',
            'description' => 'List household routines and their status',
        ],
        'households.tasks.routines.show' => [
            'title' => 'view routine',
            'description' => 'View routine progress and its steps',
        ],
        'households.tasks.routines.start' => [
            'title' => 'start routine',
            'description' => 'Start a routine execution',
        ],
        'households.tasks.routines.pause' => [
            'title' => 'pause routine',
            'description' => 'Pause a running routine',
        ],
        'households.tasks.routines.resume' => [
            'title' => 'resume routine',
            'description' => 'Resume a paused routine',
        ],
        'households.tasks.routines.finish' => [
            'title' => 'finish routine',
            'description' => 'Finish a routine execution',
        ],
        'households.tasks.routines.archive' => [
            'title' => 'archive routine',
            'description' => 'Archive a household routine',
        ],
        'households.tasks.routines.duplicate' => [
            'title' => 'duplicate routine',
            'description' => 'Duplicate a household routine',
        ],
        'households.tasks.maintenance.index' => [
            'title' => 'view maintenance',
            'description' => 'View maintenance interventions and incidents summary',
        ],
        'households.tasks.family.index' => [
            'title' => 'view family responsibilities',
            'description' => 'View member workloads, next turns and rotations',
        ],
        'households.tasks.history.index' => [
            'title' => 'view task history',
            'description' => 'List historical task and maintenance executions',
        ],
        'households.tasks.history.show' => [
            'title' => 'view execution history detail',
            'description' => 'View a historical execution with measurements, materials and documents',
        ],
        'households.tasks.incidents.index' => [
            'title' => 'list incidents',
            'description' => 'List household incidents and their status',
        ],
        'households.tasks.incidents.create' => [
            'title' => 'create incident form',
            'description' => 'Open the incident registration form',
        ],
        'households.tasks.incidents.store' => [
            'title' => 'store incidents',
            'description' => 'Register a household incident with severity, operational status and photos',
        ],
        'households.tasks.incidents.show' => [
            'title' => 'view incident',
            'description' => 'View an incident detail, linked corrective tasks and comments',
        ],
        'households.tasks.incidents.edit' => [
            'title' => 'edit incident form',
            'description' => 'Open the incident edit form',
        ],
        'households.tasks.incidents.update' => [
            'title' => 'update incidents',
            'description' => 'Update an incident severity, operational status and details',
        ],
        'households.tasks.incidents.resolve' => [
            'title' => 'resolve incidents',
            'description' => 'Explicitly resolve a household incident',
        ],
        'households.tasks.incidents.destroy' => [
            'title' => 'delete incidents',
            'description' => 'Delete a household incident',
        ],
        'households.tasks.templates.index' => [
            'title' => 'list task templates',
            'description' => 'List household-scoped task templates',
        ],
        'households.tasks.templates.create' => [
            'title' => 'create template form',
            'description' => 'Open the task template creation form',
        ],
        'households.tasks.templates.store' => [
            'title' => 'store task templates',
            'description' => 'Create a household-scoped task template',
        ],
        'households.tasks.templates.show' => [
            'title' => 'view task template',
            'description' => 'View a task template detail',
        ],
        'households.tasks.templates.edit' => [
            'title' => 'edit task template',
            'description' => 'Open the task template edit form',
        ],
        'households.tasks.templates.update' => [
            'title' => 'update task templates',
            'description' => 'Update a household task template',
        ],
        'households.tasks.templates.destroy' => [
            'title' => 'delete task templates',
            'description' => 'Delete a household task template',
        ],
        'households.tasks.templates.preview' => [
            'title' => 'preview task template',
            'description' => 'Preview and customize a template before creating a routine',
        ],
        'households.tasks.templates.use' => [
            'title' => 'use task template',
            'description' => 'Create a routine in the household from a template',
        ],
    ],

];
