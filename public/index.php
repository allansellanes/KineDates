<?php
//Pagina de entrada: manda al menu (si hay sesion) o al login. El menu ya redirige al login cuando no hay sesion.
header('Location: menu.php');
exit;