<?php

/*
|--------------------------------------------------------------------------
| Lignes de traduction de l'application
|--------------------------------------------------------------------------
|
| Ce fichier contient toutes les chaînes de traduction personnalisées
| utilisées par l'application. Cela inclut les libellés, onglets, sections,
| textes des boutons et notifications pour les paramètres du site et les
| pages associées.
|
| Chaque clé correspond à un texte lisible dans l'interface utilisateur (UI).
| Ces chaînes sont destinées à être facilement traduites dans plusieurs langues.
|
*/

return [

    // Onglets
    'site_tab' => 'Site',
    'social_login_tab' => 'Connexion Sociale',
    'features_tab' => 'Fonctionnalités',
    'email_clients_tab' => 'Clients Email',
    'payment_gateways_tab' => 'Passerelles de Paiement',

    // Sections
    'information_section' => 'Informations',
    'logo_section' => 'Logo',
    'miscellaneous_section' => 'Divers',
    'github_section' => 'GitHub',
    'google_section' => 'Google',

    // Paramètres du site
    'site_name' => 'Nom du Site',
    'site_url' => 'URL du Site',
    'site_description' => 'Description',
    'site_logo' => 'Logo',
    'site_theme' => 'Thème',
    'site_timezone' => 'Fuseau Horaire',
    'site_date_format' => 'Format de Date',
    'site_time_format' => 'Format de l’Heure',
    'site_currency' => 'Devise',
    'site_language' => 'Langue',

    // Connexion sociale
    'client_id' => 'ID Client',
    'client_secret' => 'Clé Secrète',
    'redirect_uri' => 'URI de Redirection',

    // Fonctions activables
    'enable_member_accounts' => 'Comptes membres',
    'member_accounts_helper' => 'Permet aux visiteurs de se connecter à un espace membre pour gérer leur compte et leurs abonnements. Désactivé, seule l’équipe peut se connecter (via le panneau d’administration) et l’inscription et la facturation sont indisponibles.',
    'enable_analytics' => 'Statistiques du site',
    'analytics_helper' => 'Compte les pages vues sans cookies ni données personnelles. Les visiteurs qui envoient Do Not Track ou Global Privacy Control ne sont jamais comptés.',
    'enable_registration' => 'Activer l’Enregistrement',
    'enable_social_login' => 'Activer la Connexion Sociale',
    'social_login_helper' => 'Un fournisseur n’apparaît sur la page de connexion qu’une fois son identifiant client et son secret enregistrés.',
    'enable_magic_link' => 'Activer la Connexion par Lien Magique',
    'modules_section' => 'Modules Optionnels',
    'enable_billing' => 'Activer la Facturation Stripe',
    'billing_toggle_helper' => 'Désactivé, la tarification et le paiement sont masqués. Les abonnements existants ne sont pas annulés, les abonnés peuvent toujours les gérer et les webhooks Stripe continuent d’être traités.',
    'enable_blog' => 'Activer le Blog',
    'enable_newsletter' => 'Activer la Newsletter',
    'enable_contact_forms' => 'Activer les Formulaires de Contact',
    'enable_public_search' => 'Activer la Recherche Publique',
    'enable_dark_mode' => 'Activer le Mode Sombre',
    'enable_email_verification' => 'Vérification Email Requise',
    'enable_two_factor_auth' => 'Activer l’Authentification à Deux Facteurs',
    'email_sending' => 'Activer l’Envoi d’Emails',
    'maintenance_mode' => 'Mode Maintenance',

    // Paramètres Email
    'email_client_name' => 'Nom du Client Email',
    'from_address' => 'Adresse Expéditeur',

    // Mailgun
    'mailgun_domain' => 'Domaine Mailgun',
    'mailgun_api_key' => 'Clé API Mailgun',
    'mailgun_endpoint' => 'Point de Terminaison Mailgun',

    // Resend
    'resend_api_key' => 'Clé API Resend',

    // Postmark
    'postmark_api_key' => 'Clé API Postmark',

    // Stripe
    'billing_currency_section' => 'Devise de facturation',
    'billing_currency_helper' => 'Les prix des formules sont facturés dans cette devise par toutes les passerelles. Paystack accepte NGN, GHS, KES, ZAR, XOF et USD, selon votre compte Paystack.',
    'billing_currency' => 'Devise',
    'stripe_section_helper' => 'Paiements par carte dans le monde entier. Les clés se trouvent dans le tableau de bord Stripe, Développeurs > Clés API.',
    'enable_stripe' => 'Accepter les paiements avec Stripe',
    'paystack_section_helper' => 'Cartes, virements, USSD et mobile money, surtout en Afrique. Les clés se trouvent dans le tableau de bord Paystack, Settings > API Keys & Webhooks.',
    'enable_paystack' => 'Accepter les paiements avec Paystack',
    'paystack_public_key' => 'Clé publique',
    'paystack_secret_key' => 'Clé secrète',
    'webhook_url_helper' => 'Indiquez cette URL de webhook dans le tableau de bord de la passerelle : :url',
    'stripe_public_key' => 'Clé Publique Stripe',
    'stripe_secret_key' => 'Clé Secrète Stripe',
    'stripe_webhook_secret' => 'Clé Secrète Webhook Stripe',

    // Informations utilisateur
    'name' => 'Nom',
    'email' => 'Email',
    'phone' => 'Téléphone',
    'phone_login_helper' => 'Facultatif. Les comptes existants peuvent toujours se connecter avec ce numéro.',
    'must_change_password' => 'Pour des raisons de sécurité, choisissez un nouveau mot de passe avant de continuer. Ce compte utilise encore le mot de passe par défaut.',
    'password_must_differ' => 'Le nouveau mot de passe doit être différent du mot de passe actuel.',
    'password' => 'Mot de Passe',
    'confirm_password' => 'Confirmer le Mot de Passe',
    'created_at' => 'Créé le',
    'updated_at' => 'Mis à Jour le',
    'id' => 'ID',
    'roles' => 'Rôles',

    // Actions & Messages
    'save_changes' => 'Enregistrer les Modifications',
    'settings_saved' => 'Paramètres enregistrés avec succès',
    'uploading_logo' => 'Téléchargement du logo...',

    // Titres
    'configuration_group' => 'Configuration',
    'system_group' => 'Système',
    'site_settings_title' => 'Paramètres du Site',

    // Website
    'website_tab' => 'Site web',
    'homepage_section' => 'Page d\'accueil',
    'homepage_page' => 'Page d\'accueil',
    'homepage_page_help' => 'Seules les pages publiées, publiques et avec du contenu peuvent servir de page d\'accueil. Si la page est dépubliée, la page d\'accueil de départ est affichée.',
    'homepage_starter' => 'Page d\'accueil de départ',
    'blog_section' => 'Blog',
    'blog_layout' => 'Mise en page du blog',
    'blog_layout_grid' => 'Grille de cartes',
    'blog_layout_list' => 'Liste',
    'blog_posts_per_page' => 'Articles par page',

];
