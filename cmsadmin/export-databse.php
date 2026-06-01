<?php
    // if(isset($_POST['submits'])){
    //  $password = mysqli_real_escape_string($GLOBALS["___mysqli_ston"], $_POST['password']);
    //  $dataccc=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from admin where user_id='".$_SESSION['user_id']."' and password='$password'"));
    //  if($dataccc>0)
    //  {

 session_start();  
 echo $_SESSION['user_id'];
  if($_SESSION['user_id']!='123456')
  {
     header("location:index.php?msg= worng password!");  
     exit;
  }
  // Database credentials
$mysqlUserName = 'root';
$mysqlPassword = 'root@max05';
$mysqlHostName = 'localhost:9045';
$DbName = 'upwardint24_upward';

// Call the function to export the database
Export_Database($mysqlHostName, $mysqlUserName, $mysqlPassword, $DbName, $tables = false, $backup_name = false);

// Function to export the database
function Export_Database($host, $user, $pass, $name, $tables = false, $backup_name = false)
{
    // Establish database connection
    $mysqli = new mysqli($host, $user, $pass, $name);

    // Check if the connection was successful
    if ($mysqli->connect_error) {
        die("Connection failed: " . $mysqli->connect_error);
    }

    // Set the character encoding to utf8
    $mysqli->query("SET NAMES 'utf8'");

    // Get the list of tables in the database
    $queryTables = $mysqli->query('SHOW TABLES');

    // Check if the query to show tables was successful
    if (!$queryTables) {
        die("Failed to retrieve tables: " . $mysqli->error);
    }

    // Store all table names
    while ($row = $queryTables->fetch_row()) {
        $target_tables[] = $row[0];
    }

    // If specific tables are provided, filter them
    if ($tables !== false) {
        $target_tables = array_intersect($target_tables, $tables);
    }

    // Initialize the content for the SQL dump
    $content = '';

    // Iterate over each table to export data
    foreach ($target_tables as $table) {
        // Escape the table name if it's a reserved keyword (e.g., rank)
        $table = "`$table`"; // Enclose table name in backticks to avoid issues with reserved keywords

        // Get the data from the table
        $result = $mysqli->query('SELECT * FROM ' . $table);

        // Check if the query to select data was successful
        if (!$result) {
            die("Failed to fetch data from table " . $table . ": " . $mysqli->error);
        }

        $fields_amount = $result->field_count;
        $rows_num = $mysqli->affected_rows;

        // Get the table structure (CREATE TABLE statement)
        $res = $mysqli->query('SHOW CREATE TABLE ' . $table);

        // Check if the query for the table structure was successful
        if (!$res) {
            die("Failed to retrieve table structure for " . $table . ": " . $mysqli->error);
        }

        // Fetch the CREATE TABLE statement
        $TableMLine = $res->fetch_row();
        $content .= "\n\n" . $TableMLine[1] . ";\n\n";  // Add the CREATE TABLE statement

        // Loop through the rows and generate the INSERT statements
        for ($i = 0, $st_counter = 0; $i < $fields_amount; $i++, $st_counter = 0) {
            while ($row = $result->fetch_row()) {
                // Add INSERT INTO every 100 rows or for the first row
                if ($st_counter % 100 == 0 || $st_counter == 0) {
                    $content .= "\nINSERT INTO " . $table . " VALUES";  // Enclose table name in backticks
                }

                $content .= "\n(";

                // Add each field value, escaped properly
                for ($j = 0; $j < $fields_amount; $j++) {
                    $row[$j] = str_replace("\n", "\\n", addslashes($row[$j]));
                    if (isset($row[$j])) {
                        $content .= '"' . $row[$j] . '"';
                    } else {
                        $content .= '""';
                    }
                    if ($j < ($fields_amount - 1)) {
                        $content .= ',';
                    }
                }

                $content .= ")";

                // Close the INSERT statement after every 100 rows or at the last row
                if (($st_counter + 1) % 100 == 0 && $st_counter != 0 || $st_counter + 1 == $rows_num) {
                    $content .= ";";
                } else {
                    $content .= ",";
                }

                $st_counter++;
            }
        }

        // Add new lines after each table export
        $content .= "\n\n\n";
    }

    // Set the backup filename if not provided
    $backup_name = $name . ".sql";

    // Output the content as a downloadable file
    header('Content-Type: application/octet-stream');
    header("Content-Transfer-Encoding: Binary");
    header("Content-disposition: attachment; filename=\"" . $backup_name . "\"");
    echo $content;
    exit;
}
    

  
//   }
//   else{
//     header("location:export-databse.php?msg= worng password!");  
//   }
// }
exit;

?>
