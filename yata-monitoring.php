<?php
/*
    Plugin Name: Yata! Monitoring
    Plugin URI: https://yata.fr/
    Description: Monitoring des sites internet Yata!
    Author: Logitourisme / Yata!
    Version: 1.1
*/

include_once('class/class.yata_monitoring.php');
include_once('class/class.yata_monitoring_imports.php');
include_once('class/class.yata_monitoring_sites.php');
include_once('class/class.yata_monitoring_config.php');

new Yata_Monitoring();