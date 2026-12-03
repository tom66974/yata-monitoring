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


    // Recupere les sites d'un serveur
    public static function yata_monitoring_sites_get($server_url, $server_api_key)
    {

        $cache_key = Yata_Monitoring::yata_monitoring_sites_cache_key($server_url);

        return Yata_Monitoring::yata_monitoring_cache($cache_key, function () use ($server_url, $server_api_key)
        {
            $installations = self::yata_monitoring_sites_request($server_url, '/api/modules/wp-toolkit/v1/installations?sortBy=ownerName', $server_api_key);
            if (!is_array($installations))
            {
                $installations = [];
            }

            $sites = [];

            foreach ($installations as $installation)
            {
                $installation_id = $installation['id'] ?? null;
                if (!$installation_id)
                {
                    continue;
                }

                $vulnerability_array = self::yata_monitoring_sites_request($server_url, '/api/modules/wp-toolkit/v1/vulnerabilities-checker?installationsIds%5B%5D=' . urlencode($installation_id), $server_api_key);
                $updates_array = self::yata_monitoring_sites_request($server_url, '/api/modules/wp-toolkit/v1/updates-checker?installationsIds%5B%5D=' . urlencode($installation_id), $server_api_key);
                $updates = $updates_array[0] ?? [];
                $vulnerability = $vulnerability_array[0] ?? [];

                $id = $installation['id'] ?? 'Inconnu';
                $title = $installation['title'] ?? 'Inconnu';
                $url = $installation['url'] ?? 'Inconnu';
                $risk_rank = $vulnerability['core']['vulnerabilities'][0]['riskRank'] ?? 'Inconnu';
                $wordpress_current_version = $updates['core']['version'] ?? 'Inconnu';
                $wordpress_next_version = $updates['core']['availableVersion'] ?? 'A jour';
                $plugins = $updates['plugins'] ?? [];
                $themes = $updates['themes'] ?? [];

                $plugins_array = [];
                $themes_array = [];

                foreach ($plugins as $plugin)
                {
                    $plugins_array[] = [
                        'slug' => $plugin['slug'],
                        'name' => $plugin['title'],
                        'url' => $url,
                        'version' => $plugin['version'],
                        'next_version' => $plugin['availableVersion'],
                    ];
                }

                foreach ($themes as $theme)
                {
                    $themes_array[] = [
                        'slug' => $theme['slug'],
                        'name' => $theme['title'],
                        'url' => $url,
                        'version' => $theme['version'],
                        'next_version' => $theme['availableVersion'],
                    ];
                }

                $new_site_data = [
                    'id' => $id,
                    'title' => $title,
                    'url' => $url,
                    'risk_rank' => $risk_rank,
                    'wordpress_current_version' => $wordpress_current_version,
                    'wordpress_next_version' => $wordpress_next_version,
                    'plugins' => $plugins_array,
                    'themes' => $themes_array
                ];

                $sites[] = $new_site_data;
            }

            return $sites;
        }, 1 * MINUTE_IN_SECONDS);

    }


    // Recupere les plugins
    public static function yata_monitoring_plugins_get($sites_data)
    {
        $plugins = [];

        foreach ($sites_data as $site)
        {
            foreach($site['plugins'] as $plugin)
            {
                $slug = $plugin['slug'] ?? 'Inconnu';
                $name = $plugin['name'] ?? 'Inconnu';
                $site_url = $plugin['url'] ?? 'Inconnu';
                $version = $plugin['version'] ?? 'Inconnu';
                $next_version = $plugin['next_version'] ?? 'A Jour';

                if ($next_version === 'A Jour')
                {
                    continue;
                }

                $plugins[] = [
                    'slug' => $slug,
                    'name' => $name,
                    'url' => $site_url,
                    'version' => $version,
                    'next_version' => $next_version
                ];
            }
        }

        return $plugins;
    }


    // Recupere les themes
    public static function yata_monitoring_themes_get($sites_data)
    {

        $themes = [];

        foreach($sites_data as $site)
        {
            foreach ($site['themes'] as $theme)
            {
                $slug = $theme['slug'] ?? 'Inconnu';
                $name = $theme['title'] ?? 'Inconnu';
                $site_url = $theme['url'] ?? 'Inconnu';
                $version = $theme['version'] ?? 'Inconnu';
                $next_version = $theme['next_version'] ?? 'A Jour';

                if ($next_version === 'A Jour')
                {
                    continue;
                }

                $themes[] = [
                    'slug' => $slug,
                    'name' => $name,
                    'url' => $site_url,
                    'version' => $version,
                    'next_version' => $next_version
                ];
            }
        }

        return $themes;

    }


    // Renvoi toutes les donnes (site, plugin, theme)
    public static function yata_monitoring_get_all()
    {

        $all_servers_data = get_option('yata_monitoring_servers_data', []);
        if (!is_array($all_servers_data))
        {
            $all_servers_data = [];
        }

        $all_sites_data = [
            'high' => [],
            'medium' => [],
            'low' => [],
        ];

        $all_plugins_data = [];
        $all_themes_data = [];

        foreach ($all_servers_data as $server)
        {

            $id = $server['id'] ?? 'Inconnu';
            $url = $server['url'] ?? 'Inconnu';
            $api_key = $server['api_key'] ?? 'Inconnu';

            $sites_data = self::yata_monitoring_sites_get($url, $api_key);
            if (!is_array($sites_data))
            {
                $sites_data = [];
            }

            $plugins_data = self::yata_monitoring_plugins_get($sites_data);
            if (!is_array($plugins_data))
            {
                $plugins_data = [];
            }

            $themes_data = self::yata_monitoring_themes_get($sites_data);
            if (!is_array($themes_data))
            {
                $themes_data = [];
            }

            foreach ($sites_data as $site)
            {
                $risk_data = $site['risk_rank'] ?? 'Inconnu';
                $all_sites_data[$risk_data][] = $site;
            }

            foreach ($plugins_data as $plugin)
            {
                $all_plugins_data[] = $plugin;
            }

            foreach ($themes_data as $theme)
            {
                $all_themes_data[] = $theme;
            }
        }

        return [
            'sites' => $all_sites_data,
            'plugins' => $all_plugins_data,
            'themes' => $all_themes_data
        ];

    }


    // Affiche les sites
    public static function yata_monitoring_sites_callback()
    {

        // Yata_Monitoring::yata_monitoring_cache_clear();
        $data = self::yata_monitoring_get_all();
        $sites_data = $data['sites'];
        $plugins_data = $data['plugins'];
        $themes_data = $data['themes'];

        $risk_labels = [
            "low" => "Faible",
            "medium" => "Moyen",
            "high" => "Elevé",
        ]; ?>
        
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
                            <!-- <?php
                                echo '<pre>';
                                var_dump($sites_data);
                                echo '</pre>';
                            ?> -->

                            <?php foreach ($sites_data as $risk) :
                                foreach ($risk as $risk_data) :
                                    $id = $risk_data['id'] ?? 'Inconnu';
                                    $title = $risk_data['title'] ?? 'Inconnu';
                                    $url = $risk_data['url'] ?? 'Inconnu';
                                    $risk_rank = $risk_data['risk_rank'] ?? 'Inconnu';
                                    $wordpress_current_version = $risk_data['wordpress_current_version'] ?? 'Inconnu';
                                    $wordpress_next_version = $risk_data['wordpress_next_version'] ?? 'A jour'; ?>

                                    <tr>
                                        <td><?php echo esc_html($id); ?></td>
                                        <td><?php echo esc_html($title); ?></td>
                                        <td><a href="<?php echo esc_url($url); ?>"><?php echo esc_url($url); ?></a></td>
                                        <td><span class="yata-monitoring-risk yata-monitoring-risk--<?php echo esc_html($risk_rank); ?>"><?php echo esc_html($risk_labels[$risk_rank]); ?></span></td>
                                        <td><?php echo esc_html($wordpress_current_version); ?></td>
                                        <td><?php echo esc_html($wordpress_next_version); ?></td>
                                        <td><button class="btn">Mettre a jour</button></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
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
                            <?php if (empty($plugins_data)) : ?>
                                <tr>
                                    <td colspan="5">Tout les plugins sont a jour</td>
                                </tr>
                            <?php else : ?>
                                <?php foreach ($plugins_data as $plugin):
                                    $slug = $plugin['slug'] ?? 'Inconnu';
                                    $name = $plugin['name'] ?? 'Inconnu';
                                    $site_url = $plugin['url'] ?? 'Inconnu';
                                    $version = $plugin['version'] ?? 'Inconnu';
                                    $next_version = $plugin['next_version'] ?? 'Inconnu'; ?>

                                    <tr>
                                        <td><?php echo esc_html($slug); ?></td>
                                        <td><?php echo esc_html($name); ?></td>
                                        <td><a href="<?php echo esc_url($site_url); ?>"><?php echo esc_url($site_url); ?></a></td>
                                        <td><?php echo esc_html($version); ?></td>
                                        <td><?php echo esc_html($next_version); ?></td>
                                        <td><button class="btn">Mettre a jour</button></td>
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
                            <?php if (empty($themes_data)) : ?>
                                <tr>
                                    <td colspan="5">Tout les themes sont a jour</td>
                                </tr>
                            <?php else : ?>
                                <?php foreach($themes_data as $theme):
                                    $slug = $theme['slug'] ?? 'Inconnu';
                                    $name = $theme['name'] ?? 'Inconnu';
                                    $site_url = $theme['url'] ?? 'Inconnu';
                                    $version = $theme['version'] ?? 'Inconnu';
                                    $next_version = $theme['availableVersion'] ?? 'A jour'; ?>
                                    
                                    <tr>
                                        <td><?php echo esc_html($slug); ?></td>
                                        <td><?php echo esc_html($name); ?></td>
                                        <td><?php echo esc_url($site_url); ?></td>
                                        <td><?php echo esc_html($version); ?></td>
                                        <td><?php echo esc_html($next_version); ?></td>
                                        <td><button class="btn">Mettre a jour</button></td>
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