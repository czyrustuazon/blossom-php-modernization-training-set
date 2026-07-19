<?PHP
require_once("includes/text_filter.php"); 
require_once("includes/global_functions.php"); 
require_once("includes/db_commands.php"); 
require_once("includes/constants.php"); 

session_start();
//session_regenerate_id(true);
//db_connect();

if(!empty($_SESSION['user_id']))
{
	$user_id = numbers_and_letters_only($_SESSION['user_id']); // Change
	$member_status = !empty($_SESSION['status']) ? $_SESSION['status'] : 'Guest_Only'; // Assigned by the system during accoutn creation, so no need to sanitize
	$username = numbers_and_letters_only($_SESSION['username']); // Change
	
	/*
	
	Insert Code in here
	
	*/
	
	
	echo @$_GET['message'];	// Output any message intented for the user
	
	global_unset();
}
else
{
	// Session ID is not set which means the user isn't authenticated
	redirect_to("index.php");

}

global_unset();
//db_close();
?>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Untitled Document</title>
</head>

<body>
</body>
</html>