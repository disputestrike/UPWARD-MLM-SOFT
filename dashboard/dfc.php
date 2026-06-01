<?php
include("lib/config.php");
mysqli_query($GLOBALS["___mysqli_ston"], "ALTER TABLE `eshare_group` MODIFY COLUMN `listed` VARCHAR(25);");
mysqli_query($GLOBALS["___mysqli_ston"], "update eshare_group set listed=0");
?>