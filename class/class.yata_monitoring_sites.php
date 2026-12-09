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


    // Recupere le risk rank des installations
    public static function yata_monitoring_vulnerability_order_get($installations)
    {

        $cache_key = 'yata_monitoring_vulnerability';

        return Yata_Monitoring::yata_monitoring_cache($cache_key, function () use ($installations) {
            $all_vulnerability = [];
            $all_installations_in_order = [];

            $all_servers = get_option('yata_monitoring_servers_data', []);
            if (!is_array($all_servers)) {
                $all_servers = [];
            }

            foreach ($all_servers as $server_data)
            {
                $server_url = $server_data['url'] ?? 'Inconnu';
                $server_api_key = $server_data['api_key'] ?? 'Inconnu';

                $all_vulnerability[$server_api_key] = self::yata_monitoring_sites_request($server_url, '/api/modules/wp-toolkit/v1/vulnerabilities-checker', $server_api_key);
            }

            foreach ($installations as $installation)
            {
                $installation_id = $installation['id'] ?? 'Inconnu';
                $installation_title = $installation['title'] ?? 'Inconnu';
                $installation_url = $installation['url'] ?? 'Inconnu';
                $installation_risk_rank = '';
                $installation_server_url = $installation['server_url'] ?? 'Inconnu';
                $installation_server_api_key = $installation['server_api_key'] ?? 'Inconnu';

                foreach ($all_vulnerability as $server_api_key => $vulnerability_data)
                {
                    if ($server_api_key !== $installation_server_api_key)
                    {
                        continue;
                    }

                    foreach ($vulnerability_data as $installation_vulnerability_data)
                    {
                        if ($installation_vulnerability_data['id'] == $installation_id)
                        {
                            $vulnerability_core = $installation_vulnerability_data['core'] ?? [];
                            $installation_risk_rank = $vulnerability_core['vulnerabilities'][0]['riskRank'] ?? 'Inconnu';
                        }
                    }
                }

                $new_data = [
                    'id' => $installation_id,
                    'title' => $installation_title,
                    'url' => $installation_url,
                    'risk_rank' => $installation_risk_rank,
                    'server_url' => $installation_server_url,
                    'server_api_key' => $installation_server_api_key,
                ];

                if ($installation_risk_rank === 'high')
                {
                    $all_installations_in_order[] = $new_data;
                } elseif ($installation_risk_rank === 'medium')
                {
                    $all_installations_in_order[] = $new_data;
                } elseif ($installation_risk_rank === 'low')
                {
                    $all_installations_in_order[] = $new_data;
                }
            }

            return $all_installations_in_order;
        }, 1 * HOUR_IN_SECONDS);

    }


    // Recupere les installations d'un serveur
    public static function yata_monitoring_installations_get($server_url, $server_api_key)
    {

        $all_installations = [];

        $installations = self::yata_monitoring_sites_request($server_url, '/api/modules/wp-toolkit/v1/installations?sortBy=ownerName', $server_api_key);
        if (!is_array($installations))
        {
            $installations = [];
        }

        // $installations = array(
        //     array(
        //         'id' => "1",
        //         'title' => "Test",
        //         'url' => "https://test.com",
        //     ),
        // );

        foreach ($installations as $installation)
        {
            
            $installation_id = $installation['id'] ?? 'Inconnu';
            $installation_title = $installation['title'] ?? 'Inconnu';
            $installation_url = $installation['url'] ?? 'Inconnu';
            $installation_server_url = $server_url;
            $installation_server_api_key = $server_api_key;

            $new_data = [
                'id' => $installation_id,
                'title' => $installation_title,
                'url' => $installation_url,
                'server_url' => $installation_server_url,
                'server_api_key' => $installation_server_api_key,
            ];

            $all_installations[] = $new_data;
        }


        return $all_installations;

    }

    
    // Retourne les installations de tous les serveurs
    public static function yata_monitoring_get_all_installations()
    {
        $all_servers = get_option('yata_monitoring_servers_data', []);
        if (!is_array($all_servers)) {
            $all_servers = [];
        }

        $cache_key = 'yata_monitoring_installations';

        return Yata_Monitoring::yata_monitoring_cache($cache_key, function () use ($all_servers) {
            $all_installations = [];

            // Recupere les installations de chaque serveur
            foreach ($all_servers as $server_data) {
                $server_url = $server_data['url'] ?? 'Inconnu';
                $server_api_key = $server_data['api_key'] ?? 'Inconnu';

                if ($server_url === '' || $server_api_key === '') {
                    continue;
                }

                $server_installations = self::yata_monitoring_installations_get($server_url, $server_api_key);

                foreach ($server_installations as $installation) {
                    $all_installations[] = $installation;
                }
            }

            $installations_in_order = self::yata_monitoring_vulnerability_order_get($all_installations);
            
            return $installations_in_order;
        }, HOUR_IN_SECONDS);
    }


    // Recupere les infos plugins/themes
    public static function yata_monitoring_updates_get($installations)
    {

        $cache_key = 'yata_monitoring_updates';

        return Yata_Monitoring::yata_monitoring_cache($cache_key, function () use ($installations) {
            $all_updates = [];
            $all_plugins = [];
            $all_themes = [];
            $all_wordpress = []; // Infos wordpress

            $all_servers = get_option('yata_monitoring_servers_data', []);
            if (!is_array($all_servers)) {
                $all_servers = [];
            }

            foreach ($all_servers as $server_data)
            {
                $server_url = $server_data['url'] ?? 'Inconnu';
                $server_api_key = $server_data['api_key'] ?? 'Inconnu';

                $all_updates[$server_api_key] = self::yata_monitoring_sites_request($server_url, '/api/modules/wp-toolkit/v1/updates-checker', $server_api_key);
            }

            foreach ($installations as $installation)
            {
                $installation_id = $installation['id'] ?? 'Inconnu';
                $installation_url = $installation['url'] ?? 'Inconnu';
                $installation_server_url = $installation['server_url'] ?? 'Inconnu';
                $installation_server_api_key = $installation['server_api_key'] ?? 'Inconnu';
                $installation_wordpress_version = 'Inconnu';
                $installation_wordpress_next_version = 'A Jour';
                $installation_plugins = [];
                $installation_themes = [];

                foreach ($all_updates as $server_api_key => $updates_data)
                {

                    if ($server_api_key !== $installation_server_api_key)
                    {
                        continue;
                    }

                    foreach ($updates_data as $installation_updates_data)
                    {
                        if (!isset($installation_updates_data['id']))
                        {
                            continue;
                        }

                        if ($installation_updates_data['id'] == $installation_id)
                        {
                            $updates_core = $installation_updates_data['core'] ?? [];
                            $installation_wordpress_version = $updates_core['version'] ?? 'Inconnu';
                            $installation_wordpress_next_version = $updates_core['availableVersion'] ?? 'A Jour';

                            $installation_plugins = $installation_updates_data['plugins'] ?? [];
                            $installation_themes = $installation_updates_data['themes'] ?? [];
                        }
                    }
                }

                foreach ($installation_plugins as $plugin)
                {
                    $plugin_slug = $plugin['slug'] ?? 'Inconnu';
                    $plugin_name = $plugin['title'] ?? 'Inconnu';
                    $plugin_website_url = $installation_url;
                    $plugin_version = $plugin['version'] ?? 'Inconnu';
                    $plugin_next_version = $plugin['availableVersion'] ?? 'A Jour';
                    $plugin_server_url = $installation_server_url;

                    if ($plugin_next_version === 'A Jour')
                    {
                        continue;
                    }

                    $all_plugins[] = [
                        'slug' => $plugin_slug,
                        'name' => $plugin_name,
                        'url' => $plugin_website_url,
                        'version' => $plugin_version,
                        'next_version' => $plugin_next_version,
                        'server_url' => $plugin_server_url,
                    ];
                }

                foreach ($installation_themes as $theme)
                {
                    $theme_slug = $theme['slug'] ?? 'Inconnu';
                    $theme_name = $theme['title'] ?? 'Inconnu';
                    $theme_website_url = $installation_url;
                    $theme_version = $theme['version'] ?? 'Inconnu';
                    $theme_next_version = $theme['availableVersion'] ?? 'A Jour';
                    $theme_server_url = $installation_server_url;

                    if ($theme_next_version === 'A Jour')
                    {
                        continue;
                    }

                    $all_themes[] = [
                        'slug' => $theme_slug,
                        'name' => $theme_name,
                        'url' => $theme_website_url,
                        'version' => $theme_version,
                        'next_version' => $theme_next_version,
                        'server_url' => $theme_server_url,
                    ];
                }

                $all_wordpress[$installation_id] = [
                    'version' => $installation_wordpress_version,
                    'next_version' => $installation_wordpress_next_version,
                ];
            }

            return [
                'plugins' => $all_plugins,
                'themes' => $all_themes,
                'wordpress' => $all_wordpress,
            ];
        }, 1 * HOUR_IN_SECONDS);
        
    }


    // Retourne les donne necessaire a une page definis
    public static function yata_monitoring_page_get_data($page_number, $page_installations, $page_plugins, $page_themes)
    {

        $cache_key = 'yata_monitoring_page_' . $page_number;
        // delete_transient($cache_key);

        return Yata_Monitoring::yata_monitoring_cache($cache_key, function () use($page_installations, $page_plugins, $page_themes)
        {
            $page_data = [
                'installations' => $page_installations,
                'plugins' => $page_plugins,
                'themes' => $page_themes,
            ];
            
            return $page_data;
        }, 1 * HOUR_IN_SECONDS);
            
    }


    // Affiche les sites
    public static function yata_monitoring_sites_callback()
    {

        // Yata_Monitoring::yata_monitoring_cache_clear();
        
        $items_per_page = 10;
        $page = isset($_GET['tablepage']) && (int) $_GET['tablepage'] > 0 ? (int) $_GET['tablepage'] : 1;

        $all_installations = self::yata_monitoring_get_all_installations();
        $all_updates = self::yata_monitoring_updates_get($all_installations);
        $all_plugins = $all_updates['plugins'] ?? [];
        $all_themes = $all_updates['themes'] ?? [];

        $total_installations = count($all_installations);
        $total_pages = max(1, (int) ceil($total_installations / $items_per_page));

        if ($page > $total_pages) {
            $page = $total_pages;
        }

        $start_index = ($page - 1) * $items_per_page;
        $page_installations = array_slice($all_installations, $start_index, $items_per_page);
        $page_plugins = array_slice($all_plugins, $start_index, $items_per_page);
        $page_themes = array_slice($all_themes, $start_index, $items_per_page);

        $page_data = self::yata_monitoring_page_get_data($page, $page_installations, $page_plugins, $page_themes);
        $page_installations_data = $page_data['installations'] ?? [];
        $page_plugins_data = $page_data['plugins'] ?? [];
        $page_themes_data = $page_data['themes'] ?? [];

        $risk_labels = [
            "low" => "Faible",
            "medium" => "Moyen",
            "high" => "Elevé"
        ]; ?>

        <div class="yata-monitoring">
            <!-- LISTE DES SITES (Vulnerabilite) -->
            <div class="yata-monitoring-table-container">
                
                <div class="yata-monitoring-table-header">
                    <h1>Liste des sites</h1>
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
                            <?php if (empty($page_installations_data)) : ?>
                                <tr>
                                    <td colspan="7">Aucun site trouvé</td>
                                </tr>
                            <?php else : ?>
                                <?php foreach ($page_installations_data as $installation) :
                                    $id = $installation['id'] ?? 'Inconnu';
                                    $title = $installation['title'] ?? 'Inconnu';
                                    $url = $installation['url'] ?? 'Inconnu';
                                    $risk_rank = $installation['risk_rank'] ?? 'Inconnu';
                                    $wordpress_version = $all_updates['wordpress'][$id]['version'] ?? 'Inconnu';
                                    $wordpress_next_version = $all_updates['wordpress'][$id]['next_version'] ?? 'A Jour';

                                    $server_url = $installation['server_url'] ?? 'Inconnu';
                                    $final_url = $server_url . "/smb/web/overview/id/" . $id . "/type/installation"; ?>

                                    <tr>
                                        <td><?php echo esc_html($id); ?></td>
                                        <td><?php echo esc_html($title); ?></td>
                                        <td><a href="<?php echo esc_url($url); ?>"><?php echo esc_url($url); ?></a></td>
                                        <td><span class="yata-monitoring-risk yata-monitoring-risk--<?php echo esc_attr($risk_rank); ?>"><?php echo esc_html($risk_labels[$risk_rank] ?? 'Inconnu'); ?></span></td>
                                        <td><?php echo esc_html($wordpress_version); ?></td>
                                        <td><?php echo esc_html($wordpress_next_version); ?></td>
                                        <td><a href="<?php echo esc_url($final_url); ?>" class="btn">Mettre a jour</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="pagination">
                    <?php for ($i = 1; $i <= $total_pages; $i++) : ?>
                        <a href="?page=yata-monitoring-sites&tablepage=<?= $i; ?>" class="<?= $i === $page ? 'active' : ''; ?>"><?= $i; ?></a>
                    <?php endfor; ?>
                </div>
                
            </div>

            <!-- LISTE DES PLUGINS (MAJ) -->
            <div class="yata-monitoring-table-container">

                <div class="yata-monitoring-table-header">
                    <h1>Mise a jour (Plugins)</h1>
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
                            <?php if (empty($page_plugins_data)) : ?>
                                <tr>
                                    <td colspan="6">Tous les plugins de cette page sont a jour</td>
                                </tr>
                            <?php else : ?>
                                <?php foreach ($page_plugins_data as $plugin) :
                                    $slug = $plugin['slug'] ?? 'Inconnu';
                                    $name = $plugin['name'] ?? 'Inconnu';
                                    $site_url = $plugin['url'] ?? 'Inconnu';
                                    $version = $plugin['version'] ?? 'Inconnu';
                                    $next_version = $plugin['next_version'] ?? 'Inconnu';

                                    $server_url = $plugin['server_url'] ?? 'Inconnu';
                                    $final_url = $server_url . "/api/v2/?urls.primaryName=WP+Toolkit+REST+API#/Updater/launchUpdate"; ?>

                                    <tr>
                                        <td><?php echo esc_html($slug); ?></td>
                                        <td><?php echo esc_html($name); ?></td>
                                        <td><a href="<?php echo esc_url($site_url); ?>"><?php echo esc_url($site_url); ?></a></td>
                                        <td><?php echo esc_html($version); ?></td>
                                        <td><?php echo esc_html($next_version); ?></td>
                                        <td><a href="<?php echo esc_url($final_url); ?>" class="btn">Mettre a jour</a></td>
                                    </tr>
                                <?php endforeach; ?>   
                            <?php endif; ?>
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
                            <?php if (empty($page_themes_data)) : ?>
                                <tr>
                                    <td colspan="6">Tous les themes de cette page sont a jour</td>
                                </tr>
                            <?php else : ?>
                                <?php foreach($page_themes_data as $theme) :
                                    $slug = $theme['slug'] ?? 'Inconnu';
                                    $name = $theme['name'] ?? 'Inconnu';
                                    $site_url = $theme['url'] ?? 'Inconnu';
                                    $version = $theme['version'] ?? 'Inconnu';
                                    $next_version = $theme['next_version'] ?? 'Inconnu';

                                    $server_url = $theme['server_url'] ?? 'Inconnu';
                                    $final_url = $server_url . "/api/v2/?urls.primaryName=WP+Toolkit+REST+API#/Updater/launchUpdate"; ?>
                                    
                                    <tr>
                                        <td><?php echo esc_html($slug); ?></td>
                                        <td><?php echo esc_html($name); ?></td>
                                        <td><a href="<?php echo esc_url($site_url); ?>"><?php echo esc_url($site_url); ?></a></td>
                                        <td><?php echo esc_html($version); ?></td>
                                        <td><?php echo esc_html($next_version); ?></td>
                                        <td><a href="<?php echo esc_url($final_url); ?>" class="btn">Mettre a jour</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        <?php

    }

    
}