<?php


class Yata_Monitoring
{


    public function __construct()
    {

        add_action('init', [__CLASS__, 'yata_monitoring_init']);

    }


    public static function yata_monitoring_init()
    {

        add_action('admin_menu', [__CLASS__, 'yata_monitoring_menu_page']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'yata_monitoring_enqueue_scripts']);
        add_action('rest_api_init', ['Yata_Monitoring_Imports', 'yata_monitoring_imports_api_register']); // Endpoint pour import
        add_action('rest_api_init', [__CLASS__, 'yata_monitoring_api_register']);
        add_action('yata_monitoring_daily_reset', [__CLASS__, 'yata_monitoring_daily_reset']);
        add_action('wp_ajax_yata_monitoring_add_server', ['Yata_Monitoring_Config', 'yata_monitoring_add_server']);
        add_action('wp_ajax_yata_monitoring_remove_server', ['Yata_Monitoring_Config', 'yata_monitoring_remove_server']);

        apply_filters('wp_mail_from', 'yata_monitoring_email_replace_sender_email');
        apply_filters('wp_mail_from_name', 'yata_monitoring_email_replace_sender_name');

        register_activation_hook(__FILE__, [__CLASS__, 'yata_monitoring_schedule_daily_reset']); // Lors de l'activation du plugin

    }


    // Crée le endpoint pour recup les donnes
    public static function yata_monitoring_api_register()
    {
        
        register_rest_route('yata-monitoring/v1', '/data', [
            "method" => WP_REST_SERVER::READABLE,
            "callback" => [__CLASS__, 'yata_monitoring_get_data'],
            "permission" => "__return_true",
        ]);
    
    }


    // Renvoie toutes les donnees
    public static function yata_monitoring_get_data()
    {

        $imports_data = get_option("yata_monitoring_imports_data", []);
        if (!is_array($imports_data))
        {
            $imports_data = [];
        }

        $installations_data = get_transient('yata_monitoring_installations');
        if (!is_array($installations_data))
        {
            $installations_data = [];
        }

        $updates_data = get_transient('yata_monitoring_updates');
        if (!is_array($updates_data))
        {
            $updates_data = [];
        }

        $vulnerability_data = get_transient('yata_monitoring_vulnerability');
        if (!is_array($vulnerability_data))
        {
            $vulnerability_data = [];
        }

        return [
            'imports' => $imports_data,
            'installations' => $installations_data,
            'updates' => $updates_data,
            'vulnerability' => $vulnerability_data,
        ];

    }


    // Vide le cache
    public static function yata_monitoring_cache_clear()
    {

        delete_transient('yata_monitoring_installations');
        delete_transient('yata_monitoring_vulnerability');
        delete_transient('yata_monitoring_updates');
        
    }


    public static function yata_monitoring_get_page_cache_key($page_number)
    {
    
        return 'yata_monitoring_page_' . $page_number;

    }


    // Cree le cache
    public static function yata_monitoring_cache($key, $callback, $expiration = 3600)
    {

        $cached_data = get_transient($key);

        // Si le cache existe on le renvoie
        if ($cached_data !== false)
        {
            return $cached_data;
        }

        $data = call_user_func($callback);

        if (is_array($data))
        {
            // Cree le cache
            set_transient($key, $data, $expiration);
        }

        return $data;

    }


    // Autorise certaines fonction au js
    public static function yata_monitoring_enqueue_scripts($hook)
    {

        wp_enqueue_style(
            'yata-monitoring',
            plugin_dir_url(dirname(__DIR__) . '/yata-monitoring.php') . 'public/css/yata-monitoring.css',
            [],
            '',
        );

        wp_enqueue_script(
            'yata-monitoring',
            plugin_dir_url(dirname(__DIR__) . '/yata-monitoring.php') . 'public/js/yata-monitoring.js',
            [],
            '',
        );

        wp_localize_script('yata-monitoring', 'Yata_Monitoring_Config_Add_Server', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('yata_monitoring_config_add_server_nonce'),
            'action' => 'yata_monitoring_add_server',
        ]);

        wp_localize_script('yata-monitoring', 'Yata_Monitoring_Config_Remove_Server', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('yata_monitoring_config_remove_server_nonce'),
            'action' => 'yata_monitoring_remove_server'
        ]);

    }


    // Remplacer l'adresse qui envoie
    public static function yata_monitoring_email_replace_sender_email($current_email) {
        
        return $current_email;

    }


    // Remplacer le nom de l'envoyeur
    public static function yata_monitoring_email_replace_sender_name($current_name)
    {

        return 'Yata! Monitoring';

    }


    // Envoi d'email
    public static function yata_monitoring_email_send($dest_email, $object, $message) {
        $response = wp_mail($dest_email, $object, $message);

        if (!$response) {
            error_log('yata-monitoring: echec de lenvoi de mail');
            return;
        }

        return $response;
    }


    // Reset des donnee
    public static function yata_monitoring_reset_daily_imports()
    {

        $today = current_time('Y-m-d');

        if (get_option('yata_monitoring_last_reset_day') !== $today)
        {
            delete_option('yata_monitoring_imports_data');

            if (!update_option('yata_monitoring_last_reset_day', $today) && get_option('yata_monitoring_last_reset_day') !== $today)
            {
                $error = new WP_Error(
                    'yata_monitoring_daily_reset_failed',
                    'impossible denregistrer la date de reinitialisation des imports'
                );

                self::yata_monitoring_email_send(
                    get_option('admin_email'),
                    'Réinitialisation des imports',
                    'Erreur reset : ' . $result->get_error_message()
                );

                error_log($error->get_error_message());
                return $error;
            }
        }

        self::yata_monitoring_email_send(
            get_option('admin_email'),
            'Réinitialisation des imports',
            'Imports réinitialisés avec succès'
        );

        return true;
        
    }


    // Execute le reset
    public static function yata_monitoring_daily_reset() {

        $result = self::yata_monitoring_reset_daily_imports();

        if (is_wp_error($result))
        {
           
        } else
        {
            
        }

        self::yata_monitoring_schedule_next_daily_reset();

    }


    // Planifie le reset du jour
    public static function yata_monitoring_schedule_daily_reset()
    {

        if (wp_next_scheduled('yata_monitoring_daily_reset'))
        {
            return;
        }

        self::yata_monitoring_schedule_next_daily_reset();

    }

    
    // Planifie le reset du lendemain
    private static function yata_monitoring_schedule_next_daily_reset()
    {

        $next_reset = new DateTimeImmutable('tomorrow', wp_timezone());
        $scheduled = wp_schedule_single_event(
            $next_reset->getTimestamp(),
            'yata_monitoring_daily_reset',
            [],
            true
        );

        if (is_wp_error($scheduled))
        {
            error_log('yata-monitoring: ' . $scheduled->get_error_message());
        }
        elseif (!$scheduled)
        {
            error_log('yata-monitoring: impossible de planifier la réinitialisation quotidienne.');
        }

    }


    // Creation des button
    public static function yata_monitoring_menu_page()
    {

        add_menu_page(
            'Yata Monitoring',
            'Yata Monitoring',
            'manage_options',
            'yata-monitoring-imports',
            ['Yata_Monitoring_Imports', 'yata_monitoring_imports_callback'], // Callback lors de l'appui
            'dashicons-chart-line' // Icone
        );

        add_submenu_page(
            'yata-monitoring-imports',
            'Config',
            'Config',
            'manage_options',
            'yata-monitoring-config',
            ['Yata_Monitoring_Config', 'yata_monitoring_config_callback']
        );

        add_submenu_page(
            'yata-monitoring-imports',
            'Liste des sites',
            'Liste des sites',
            'manage_options',
            'yata-monitoring-sites',
            ['Yata_Monitoring_Sites', 'yata_monitoring_sites_callback'],
        );

    }


}