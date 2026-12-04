<?php

class Yata_Monitoring_Sites
{


    // Appel via API pour recup les sites
    public static function yata_monitoring_sites_request($server_url, $endpoint, $server_api_key)
    {

        $url = $server_url . $endpoint;

        $response = wp_remote_get(
            $url,
            [
                'headers' => [
                    'X-API-Key' => $server_api_key,
                    'Content-Type' => 'application/json'
                ]
            ]
        );

        $body = wp_remote_retrieve_body($response);

        return json_decode($body, true);

    }


    // Recupere les installations d'un serveur
    public static function yata_monitoring_installations_get($server_url, $server_api_key)
    {

        return Yata_Monitoring::yata_monitoring_cache('yata_monitoring_installations', function () use ($server_url, $server_api_key)
        {
            $all_installations = [];

            $installations = self::yata_monitoring_sites_request($server_url, '/api/modules/wp-toolkit/v1/installations?sortBy=ownerName', $server_api_key);
            if (!is_array($installations))
            {
                $installations = [];
            }

            foreach ($installations as $installation)
            {
                $installation_id = $installation['id'] ?? 'Inconnu';
                $installation_title = $installation['title'] ?? 'Inconnu';
                $installation_url = $installation['url'] ?? 'Inconnu';

                $all_installations[] = [
                    'id' => $installation_id,
                    'title' => $installation_title,
                    'url' => $installation_url,
                    'server_url' => $server_url,
                    'server_api_key' => $server_api_key
                ];
            }

            return $all_installations;
        }, 1 * HOUR_IN_SECONDS);

    }

    // Retourne les installations de tout les serveurs
    public static function yata_monitoring_get_all_installations()
    {

        $all_servers_data = get_option('yata_monitoring_servers_data', []);
        if (!is_array($all_servers_data))
        {
            $all_servers_data = [];
        }

        $all_installations = [];

        foreach ($all_servers_data as $server)
        {

            $id = $server['id'] ?? 'Inconnu';
            $url = $server['url'] ?? 'Inconnu';
            $api_key = $server['api_key'] ?? 'Inconnu';

            $installations = self::yata_monitoring_installations_get($url, $api_key);
            if (!is_array($installations))
            {
                $installations = [];
            }

            $all_installations = $installations;
        }

        return [
            'installations' => $all_installations
        ];

    }


    public static function yata_monitoring_page_get_data($page_number, $items_per_page, $all_installations, $total_installations, $total_pages)
    {

        $cache_key = Yata_Monitoring::yata_monitoring_get_page_cache_key($page_number);

        return Yata_Monitoring::yata_monitoring_cache($cache_key, function () use($page_number, $items_per_page, $all_installations, $total_installations, $total_pages)
        {


            if ($page_number > $total_pages)
            {
                $page_number = $total_pages; 
            }

            $start_index = ($page_number - 1) * $items_per_page; // L'index de depart pour couper le tableau
            $page_installations = array_slice($all_installations, $start_index, $items_per_page); // Installations de la page (10)
            $page_data = [];

            foreach ($page_installations as $installation)
            {
                $installation_id = $installation['id'] ?? 'Inconnu';
                $installation_title = $installation['title'] ?? 'Inconnu';
                $installation_url = $installation['url'] ?? 'Inconnu';
                $installation_server_url = $installation['server_url'] ?? 'Inconnu';
                $installation_server_api_key = $installation['server_api_key'] ?? 'Inconnu';

                $vulnerability_array = self::yata_monitoring_sites_request($installation_server_url, '/api/modules/wp-toolkit/v1/vulnerabilities-checker?installationsIds%5B%5D=' . urlencode($installation_id), $installation_server_api_key);
                $vulnerability = $vulnerability_array[0] ?? [];
                $updates_array = self::yata_monitoring_sites_request($installation_server_url, '/api/modules/wp-toolkit/v1/updates-checker?installationsIds%5B%5D=' . urlencode($installation_id), $installation_server_api_key);
                $updates = $updates_array[0] ?? [];

                $risk_rank = $vulnerability['core']['vulnerabilities'][0]['riskRank'] ?? 'Inconnu';
                $wordpress_current_version = $updates['core']['version'] ?? 'Inconnu';
                $wordpress_next_version = $updates['core']['availableVersion'] ?? 'A jour';

                $plugins_array = [];
                $themes_array = [];

                foreach ($updates['plugins'] as $plugin)
                {
                    $plugins_array[] = [
                        'slug' => $plugin['slug'],
                        'name' => $plugin['title'],
                        'url' => $installation_url,
                        'version' => $plugin['version'],
                        'next_version' => $plugin['availableVersion'],
                    ];
                }

                foreach ($updates['themes'] as $theme)
                {
                    $themes_array[] = [
                        'slug' => $theme['slug'],
                        'name' => $theme['title'],
                        'url' => $installation_url,
                        'version' => $theme['version'],
                        'next_version' => $theme['availableVersion'],
                    ];
                }

                $page_data[] = [
                    'id' => $installation_id,
                    'title' => $installation_title,
                    'url' => $installation_url,
                    'risk_rank' => $risk_rank,
                    'wordpress_current_version' => $wordpress_current_version,
                    'wordpress_next_version' => $wordpress_next_version,
                    'plugins' => $plugins_array,
                    'themes' => $themes_array,
                ];
            }
            
            return $page_data;
            
        }, 1 * HOUR_IN_SECONDS);
            
    }


    // Affiche les sites
    public static function yata_monitoring_sites_callback()
    {

        $page = isset($_GET['tablepage']) && is_numeric($_GET['tablepage']) && $_GET['tablepage'] > 0 ? (int)$_GET['tablepage'] : 1;
        $items_per_page = 10; // Nombre d'element par page

        $data = self::yata_monitoring_get_all_installations();
        $all_installations = $data['installations']; // Installation de tous les serveurs
        $total_installations = count($all_installations); // Nombre total d'install
        $total_pages = max(1, ceil($total_installations / $items_per_page)); // Nombre total de page

        $page_data = self::yata_monitoring_page_get_data($page, $items_per_page, $all_installations, $total_installations, $total_pages);
        $risk_labels = [ "low" => "Faible", "medium" => "Moyen", "high" => "Elevé" ]; ?>

        <div class="yata-monitoring">
            <!-- LISTE DES SITES (Vulnerabilite) -->
            <div class="yata-monitoring-table-container">
                
                <div class="yata-monitoring-table-header">
                    <h1>Liste des sites</h1>
                    <button class="btn">Tout mettre a jour</button>
                </div>

                <div class="yata-monitoring-table-scroll">
                    <table class="yata-monitoring-table">
                        <thead>
                            <tr>
                                <th>Id</th>
                                <th>Nom</th>
                                <th>Url</th>
                                <th>Vulnérabilité</th>
                                <th>Version WordPress</th>
                                <th>Version disponible</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($page_data as $data) :
                                $id = $data['id'] ?? 'Inconnu';
                                $title = $data['title'] ?? 'Inconnu';
                                $url = $data['url'] ?? 'Inconnu';
                                $risk_rank = $data['risk_rank'] ?? 'Inconnu';
                                $wordpress_current_version = $data['wordpress_current_version'] ?? 'Inconnu';
                                $wordpress_next_version = $data['wordpress_next_version'] ?? 'Inconnu'; ?>

                                <tr>
                                    <td><?php echo esc_html($id); ?></td>
                                    <td><?php echo esc_html($title); ?></td>
                                    <td><a href="<?php echo esc_url($url); ?>"><?php echo esc_url($url); ?></a></td>
                                    <td><span class="yata-monitoring-risk yata-monitoring-risk--<?php echo esc_attr($risk_rank); ?>"><?php echo esc_html($risk_labels[$risk_rank]); ?></span></td>
                                    <td><?php echo esc_html($wordpress_current_version); ?></td>
                                    <td><?php echo esc_html($wordpress_next_version); ?></td>
                                    <td><button class="btn">Supprimer</button></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="pagination">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=yata-monitoring-sites&tablepage=<?= $i ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
                
            </div>

            <!-- LISTE DES PLUGINS (MAJ) -->
            <div class="yata-monitoring-table-container">

                <div class="yata-monitoring-table-header">
                    <h1>Mise a jour (Plugins)</h1>
                    <button class="btn">Tout mettre a jour</button>
                </div>

                <div class="yata-monitoring-table-scroll">
                    <table class="yata-monitoring-table">
                        <thead>
                            <tr>
                                <th>Slug</th>
                                <th>Nom</th>
                                <th>Site associé</th>
                                <th>Version</th>
                                <th>Version disponible</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($page_data as $data):
                                foreach ($data['plugins'] as $plugin) :
                                    $slug = $plugin['slug'] ?? 'Inconnu';
                                    $name = $plugin['name'] ?? 'Inconnu';
                                    $site_url = $plugin['url'] ?? 'Inconnu';
                                    $version = $plugin['version'] ?? 'Inconnu';
                                    $next_version = $plugin['next_version'] ?? 'Inconnu';

                                    if ($next_version === "Inconnu")
                                    {
                                        continue;
                                    } ?>

                                    <tr>
                                        <td><?php echo esc_html($slug); ?></td>
                                        <td><?php echo esc_html($name); ?></td>
                                        <td><a href="<?php echo esc_url($site_url); ?>"><?php echo esc_url($site_url); ?></a></td>
                                        <td><?php echo esc_html($version); ?></td>
                                        <td><?php echo esc_html($next_version); ?></td>
                                        <td><button class="btn">Mettre a jour</button></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            </div>
           
            <!-- LISTE DES THEMES (MAJ) -->
            <div class="yata-monitoring-table-container">

                <div class="yata-monitoring-table-header">
                    <h1>Mise a jour (Themes)</h1>
                </div>

                <div class="yata-monitoring-table-scroll">
                    <table class="yata-monitoring-table">
                        <thead>
                            <tr>
                                <th>Slug</th>
                                <th>Nom</th>
                                <th>Site associé</th>
                                <th>Version</th>
                                <th>Version disponible</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($page_data as $data) :
                                foreach ($data['themes'] as $theme) :
                                    $slug = $theme['slug'] ?? 'Inconnu';
                                    $name = $theme['name'] ?? 'Inconnu';
                                    $site_url = $theme['url'] ?? 'Inconnu';
                                    $version = $theme['version'] ?? 'Inconnu';
                                    $next_version = $theme['availableVersion'] ?? 'Inconnu';

                                    if ($next_version === "Inconnu")
                                    {
                                        continue;
                                    } ?>
                                    
                                    <tr>
                                        <td><?php echo esc_html($slug); ?></td>
                                        <td><?php echo esc_html($name); ?></td>
                                        <td><?php echo esc_url($site_url); ?></td>
                                        <td><?php echo esc_html($version); ?></td>
                                        <td><?php echo esc_html($next_version); ?></td>
                                        <td><button class="btn">Mettre a jour</button></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        <?php

    }

    
}