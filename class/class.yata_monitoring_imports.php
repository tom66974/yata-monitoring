<?php


class Yata_Monitoring_Imports
{


    // Ajoute un import
    public static function yata_monitoring_imports_add_import(WP_REST_Request $request)
    {

        // On récupere les parametres
        $site = $request->get_param('site');
        $status = $request->get_param('status');
        $added_at = $request->get_param('added_at');

        if (empty($site) || empty($status) || empty($added_at))
        {
            error_log("Tous les parametres sont necessaire dans la requette d'import");
            return;
        }

        $imports_data = get_option('yata_monitoring_imports_data', []);
        if (!is_array($imports_data))
        {
            $imports_data = [];
        }

        $imports_data[] = [
            'site' => $site,
            'status' => $status,
            'added_at' => $added_at
        ];

        // Enregistrement de l'import
        update_option('yata_monitoring_imports_data', $imports_data);

        return [
            'status' => 'reussi',
            'message' => 'donnee ajoutee',
            'data' => $imports_data
        ];
        
    }


    public static function yata_monitoring_imports_get(WP_REST_Request $request)
    {

        $imports_data = get_option('yata_monitoring_imports_data', []);
        if (!is_array($imports_data))
        {
            $imports_data = [];
        }

        return $imports_data;

    }


    // Cree le endpoint
    public static function yata_monitoring_imports_api_register()
    {

        register_rest_route('yata-monitoring/v1', '/imports', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [__CLASS__, 'yata_monitoring_imports_add_import'],

            'permission_callback' => function () {
                return is_user_logged_in() && current_user_can('manage_options'); // Verifie les permissions
            },

            'args' => [
                'site' => [
                    'required' => true,
                    'type' => 'string',
                ],
                'status' => [
                    'required' => true,
                    'type' => 'string',
                ],
                'added_at' => [
                    'required' => true,
                    'type' => 'string',
                ],
            ],
        ]);

        register_rest_route('yata-monitoring/v1', '/imports', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [__CLASS__, 'yata_monitoring_imports_get'],

            'permission_callback' => function () {
                return is_user_logged_in() && current_user_can('manage_options');
            },
        ]);

    }


    // Affichage des imports
    public static function yata_monitoring_imports_callback()
    {

        $imports_data = get_option('yata_monitoring_imports_data');
        if (!is_array($imports_data))
        {
            $imports_data = [];
        }

        // foreach ($imports_data as $import):
        //     echo '<pre>';
        //     var_dump($import);
        //     echo '</pre>';
        // endforeach; ?>

        <div class="yata-monitoring">
            <div class="yata-monitoring-table-container">

                <div class="yata-monitoring-table-header">
                    <h1>Yata Monitoring (Imports)</h1>
                </div>

                <div class="yata-monitoring-table-scroll">
                    <table class="yata-monitoring-table">
                        <thead>
                            <tr>
                                
                                <th>Url du site</th>
                                <th>Status</th>
                                <th>Date d'ajout</th>

                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($imports_data)) : ?>
                                <tr>
                                    <td colspan="3">Aucun imports trouvé</td>
                                </tr>
                            <?php else : ?>
                                <?php foreach (array_reverse($imports_data) as $import) :
                                    $site = $import['site'] ?? 'Inconnu';
                                    $status = $import['status'] ?? 'Inconnu';
                                    $added_at = $import['added_at'] ?? 'Inconnu'; ?>
                                    
                                    <tr>
                                        <td><a href="<?php echo esc_url($site); ?>"><?php echo esc_html($site); ?></a></td>
                                        <td><span class="yata-monitoring-status yata-monitoring-status--<?php echo esc_attr(strtolower($status)); ?>"><?php echo esc_html($status); ?></span></td>
                                        <td><?php echo esc_html($added_at); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>  
                    </table>
                    
                </div>
               
            </div>
           
        </div>
        <?php
    }
    

}