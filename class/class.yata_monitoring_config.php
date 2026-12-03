<?php

class Yata_Monitoring_Config {

    
    // Ajoute un serveur
    public static function yata_monitoring_add_server()
    {

        check_ajax_referer('yata_monitoring_config_add_server_nonce', 'nonce');

        $url = isset($_POST['url']) ? esc_url_raw(wp_unslash($_POST['url'])) : '';
        $api_key = isset($_POST['api_key']) ? sanitize_text_field(wp_unslash($_POST['api_key'])) : '';

        if ($url === '')
        {
            wp_send_json_error(['message' => 'Le url est obligatoire'], 400);
        }

        if ($api_key === '')
        {
            wp_send_json_error(['message' => 'La clé API est obligatoire'], 400);
        }

        $server_data = get_option('yata_monitoring_servers_data', []);
        if (!is_array($server_data))
        {
            $server_data = [];
        }

        print_r("test");

        foreach ($server_data as $existing_server)
        {
            $existing_url = isset($existing_server['url']) ? untrailingslashit((string) $existing_server['url']) : '';
            if ($existing_url === untrailingslashit($url))
            {
                wp_send_json_error(['message' => 'Ce serveur existe deja'], 400);
            }
        }

        $new_server = [
            'id' => count($server_data) + 1,
            'url' => untrailingslashit($url),
            'api_key' => $api_key
        ];

        $server_data[] = $new_server;
        update_option('yata_monitoring_servers_data', $server_data);
        Yata_Monitoring::yata_monitoring_cache_clear();

        wp_send_json_success([
            'message' => 'Le serveur a bien ete ajouté',
            'server' => [
                'id' => $new_server['id'],
                'url' => $new_server['url'],
                'api_key' => $new_server['api_key']
            ],
        ]);

    }


    // Retire un serveur
    public static function yata_monitoring_remove_server()
    {

        check_ajax_referer('yata_monitoring_config_remove_server_nonce', 'nonce');

        $id = isset($_POST['id']) ? absint(wp_unslash($_POST['id'])) : '';

        if ($id === '')
        {
            wp_send_json_error(['message' => 'Id vide'], 400);
        }

        $server_data = get_option('yata_monitoring_servers_data', []);
        if (!is_array($server_data))
        {
            $server_data = [];
        }

        $server_found = false;

        foreach ($server_data as $key => $existing_server)
        {
            $existing_id = (int) $existing_server['id'];

            if ($existing_id === $id)
            {
                unset($server_data[$key]);
                $server_found = true;
                break;
            }
        }

        if (!$server_found)
        {
            wp_send_json_error(['message' => 'Le serveur a pas été trouvé'], 404);
        }

        $server_data = array_values($server_data);
        update_option('yata_monitoring_servers_data', $server_data);
        Yata_Monitoring::yata_monitoring_cache_clear(); // Reset les datas pour que sa charge le nouveau

        wp_send_json_success([
            'message' => 'Le serveur a bien ete suprimmé',
            'id' => $id,
        ]);

    }


    // Affiche la liste des serveurs
    public static function yata_monitoring_config_callback()
    {

        $server_data = get_option('yata_monitoring_servers_data', []); ?>
          
        <div class="yata-monitoring-table-container">

            <div class="yata-monitoring-table-header">
                <h1>Configurations</h1>
                <button class="btn" id="yata-server-open-new">Ajouter un serveur</button>
            </div>

            <p id="yata-server-message"></p>

            <div class="yata-monitoring-table-scroll">
                <table class="yata-monitoring-table">
                    <thead>
                        <tr>
                            <th>Id</th>
                            <th>Lien du serveur</th>
                            <th>Clé API</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="yata-servers-table-body">
                        <?php if (empty($server_data)) : ?>
                            <tr id="yata-server-empty-row">
                                <td colspan="4">Aucun serveur enregistré</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($server_data as $server): 
                                $id = $server['id'] ?? 'Inconnu';
                                $url = $server['url'] ?? 'Inconnu';
                                $api_key = $server['api_key'] ?? 'Inconnu'; ?>

                                <tr data-server-id="<?php echo esc_attr($id); ?>">
                                    <td><?php echo esc_html($id); ?></td>
                                    <td><a href="<?php echo esc_url($url); ?>"><?php echo esc_url($url); ?></a></td>
                                    <td><?php echo esc_html($api_key); ?></td>
                                    <td><button class="btn yata-server-delete" data-id="<?php echo esc_attr($id); ?>">Supprimer</button></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <tr class="add-server-row" id="yata-server-new">
                            <td>Nouveau</td>
                            <td><input type="text" id="yata-server-url" placeholder="https://exemple.com"></td>
                            <td><input type="password" id="yata-server-api-key" placeholder="API-Key"></td>
                            <td>
                                <button class="btn" id="yata-server-close-new">Annuler</button>
                                <button class="btn" id="yata-server-add-new">Ajouter</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <?php
    }


}