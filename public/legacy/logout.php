<?php

session_start();
session_destroy();
header('Location: /legacy/beranda.php');
exit;
