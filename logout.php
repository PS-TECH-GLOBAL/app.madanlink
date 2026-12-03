<?php
require_once 'inc/config.php';

ps_logout_user();
session_regenerate_id(true);
header('Location: login.php');
exit;
