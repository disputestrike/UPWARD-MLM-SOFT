<?php
//include connection file 
include("../lib/config.php");
	 
	// initilize all variable
	$params = $columns = $totalRecords = $data = array();

	$params = $_REQUEST;

	//define index of column
	$columns = array( 
		0 =>'id',
		1 => 'user_id', 
		2 => 'username',
		3 => 'username',
		4 => 'Full Name',
		5 => 'ref_id',
		6 => 'User Type',
	    7 => 'Edit',
		8 => 'Login Status',	
	);

	$where = $sqlTot = $sqlRec = "";

	// check search value exist
	if( !empty($params['search']['value']) ) {   
		$where .=" WHERE ";
		$where .=" ( user_registration.user_id LIKE '".$params['search']['value']."%' ";    
		$where .=" OR user_registration.username LIKE '".$params['search']['value']."%' ";
		$where .=" OR user_registration.ref_id LIKE '".$params['search']['value']."%' ";

		$where .=" OR user_registration.last_name LIKE '".$params['search']['value']."%' ";

		$where .=" OR user_registration.first_name LIKE '".$params['search']['value']."%' )";
	}

	// getting total number records without any search
	$sql = "select * from poc_registration";

	$sqlTot .= $sql;
	$sqlRec .= $sql;
	//concatenate search sql if value exist
	if(isset($where) && $where != '') {
		$sqlTot .= $where;
		$sqlRec .= $where;
	}


 	$sqlRec .=  " ORDER BY ". $columns[$params['order'][0]['column']]."  ASC  LIMIT ".$params['start']." ,".$params['length']." ";

	$queryTot = mysql_query($sqlTot) ;


	$totalRecords = mysqli_num_rows($queryTot);

	$queryRecords = mysqli_query($GLOBALS["___mysqli_ston"],$sqlRec) ;
    $id=1;
    $id1=0;


	//iterate on results row and create new index array of data
	while( $row = mysqli_fetch_array($queryRecords) ) { 

	

if($row['user_status']==0)  {
 $user_status='selected'; 
  $user_status1='';
}
else if($row['user_status']==1)  {
 $user_status1='selected';
  $user_status='';  
}
$user=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select * from poc_e_wallet where user_id='".$row['user_id']."'")); 


		$data[$id1][0] = $id;
		$data[$id1][1] = $row['user_id'];
	    $data[$id1][2] = $row['username'];
	    $data[$id1][3] = $row['first_name']." ".$row['last_name'];
		$data[$id1][4] = number_format($user['amount'],2);
		$data[$id1][5] =  "<a href='franchise-fund-manage.php?id=$row[user_id]' >Manage</a>";
		$data[$id1][6] =  "<a href='franchise-view-ewallet-history.php?id=$row[user_id]' >View</a>";
		
		
		

    	$id++;
        $id1++;
}	

	$json_data = array(
			"draw"            => intval( $params['draw'] ),   
			"recordsTotal"    => intval( $totalRecords ),  
			"recordsFiltered" => intval($totalRecords),
			"data"            => $data   // total data array
			);

	echo json_encode($json_data);  // send data as json format
?>
	