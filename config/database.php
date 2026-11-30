<?php
return ['host' => (getenv('DB_HOST') ?: '127.0.0.1'),'port'=>'3306','database'=>'dmmis','username'=>'root','password' => (getenv('DB_PASS') ?: '')];
