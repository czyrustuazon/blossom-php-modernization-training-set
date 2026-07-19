<?PHP
/*
	What this page does:
		- It process the picture data produced by the flash uploader
		- It gets the data from HTTP_RAW_POST_DATA sent by the flash application
		
	Features
		- create_file_image create the image recieved from HTTP_RAW_POST_DATA
		
	CAUTION!!!!
		The user is never meant to see this page!!!!!!!! Make sure this page displays NOTHING!!

*/

require_once("../includes/text_filter.php"); 
require_once("../includes/global_functions.php"); 
require_once("../includes/db_commands.php"); 
require_once("../includes/constants.php"); 

session_start();
db_connect('user');

if(!empty($_SESSION['user_id']))
{
	$user_id 			= $_SESSION['user_id'];
	
	if(empty($_SESSION['image_name'])) // If this is the first pass (0), based on flash's passNum variable
	{
		$execute = db_query("Select avatar from member_profile where user_id = '{$user_id}'");
		$results = mysql_fetch_assoc($execute);
		$avatar_id = $results ['avatar'];
		
		if (create_avatar($avatar_id))
		{
			rename ("../user_control/temp_folder/{$avatar_id}", "../pictures/avatarpic/{$avatar_id}");
		}
		else
		{
			db_close();
			exit();
		}
	}
	else
	{
		
	}
}
function create_avatar($generated_name)
{
	$fp = fopen("../user_control/temp_folder/{$generated_name}", 'wb');	// This is a new temp file, resized
	fwrite($fp, $GLOBALS["HTTP_RAW_POST_DATA"]);
	fclose($fp);
	
	$GLOBALS["HTTP_RAW_POST_DATA"] = '';
	$GLOBALS["HTTP_RAW_POST_DATA"] = null;
	return getimagesize("../user_control/temp_folder/{$generated_name}");	// Check if it's a real picture
}



// in the redirect page, unset the session name.
// DO NOT REDIRECT TO THIS PAGE
?>
