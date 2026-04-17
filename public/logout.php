<?php
session_start();
session_destroy();
header('Location: /ecocare/index.php');
exit;
