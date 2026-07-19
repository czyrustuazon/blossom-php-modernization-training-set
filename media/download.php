<?PHP
/*
	What this page does:
		- It process the picture data produced by the flash uploader
		- It gets the data from HTTP_RAW_POST_DATA sent by the flash application
		
	Features
		- $_SESSION['total_pics'] keep track of how may total picture where recieved
			- To upload the pictures to the server and record their entry in SQL, it has to recieve 3 pics
			- If it doesn't recieve 3, then the pics will be left inside the temp_folder
			
		- create_file_image create the image recieved from HTTP_RAW_POST_DATA
		
	CAUTION!!!!
		The user is never meant to see this page!!!!!!!! Make sure this page displays NOTHING!!

*/

require_once("../includes/text_filter.php"); 
require_once("../includes/global_functions.php"); 
require_once("../includes/db_commands.php"); 
require_once("../includes/constants.php"); 

session_start();

db_connect('media');

if(!empty($_SESSION['user_id']))
{
	$user_id 			= $_SESSION['user_id'];
	
	if(empty($_SESSION['image_name'])) // If this is the first pass (0), based on flash's passNum variable
	{
		$generated_name = random_char_generator(FILE_NAME_LENGTH);	// 1. Generate a random name
		
		$generated_name = chk_rand_duplicate (random_char_generator(ID_LENGTH), // 2. Check if that name exists in the database 
				"SELECT file_name FROM media_uploadedmedia WHERE file_name='{$generated_name}'");
		$_SESSION['image_name'] = numbers_and_letters_only($generated_name); // 3. Then assign that name to a session called 'image_name'
		$_SESSION['total_pics'] = 1;
		// 1. Then create an image based on the raw post data recieved
		$generated_name = $_SESSION['image_name'];
		$fp = fopen( '../media/temp_folder/'. $_SESSION['image_name'].'[0].jpg', 'wb'); // the image gets saves inside a temp_folder
		fwrite($fp, @$GLOBALS["HTTP_RAW_POST_DATA"]);
		fclose($fp);
		
		// 2. The image is then validated to see if it's a real image by getting its size
		$image_validation = @getimagesize('../media/temp_folder/'. $_SESSION['image_name'].'[0].jpg');
		$passNum = numbers_only(@$_GET['pic']);	// PassNum stores the state in which the flash program is at
		if (!empty($image_validation))
		{
			if ($passNum == 0)	// passNum 0 = normal picture recreated
			{
				create_image($generated_name, $passNum);
				$_SESSION['total_pics']++; // value = 2
			}
		}
		else
		{
			db_close();
			exit();
		}
	}
	else // This isn't the first time the flash script access this page during it's process cycle
	{
		$generated_name = $_SESSION['image_name'];			// This session will contain a value
		$passNum = numbers_only(@$_GET['pic']);	// check which pass cycle the program is on to determine the picture's size
		$allowed = false;
		
		if ($passNum == 1)	// It's a picture that was adjusted to save on bandwidth
		{
			create_image($generated_name, $passNum);
			$_SESSION['total_pics']++; // value = 3
		}
		else if ($passNum == 2 && $_SESSION['total_pics'] == 3)	// It's a picture adjusted to be a thumbnail
		{
			create_image($generated_name, $passNum);
		
			$dir = array ('normalpic', 'adjustedpic', 'smallpic');
				
			for ($i = 0 ; $i <= 2 ; $i++)
			{
				rename ('../media/temp_folder/'. $_SESSION['image_name'].'['.$i.'].jpg', "../pictures/".$dir[$i].'/'.$generated_name . ".jpg");
			}
			// Data need for recording data in database
			$ip_address			= sanitize($_SERVER['REMOTE_ADDR']);
			date_default_timezone_set  (DEFAULT_TIME_ZONE);
			$date_created		= DEFAULT_TIME. TIME_ZONE_PREFIX;
					
			// This part sorts out the pics from the flash files
			$file_type = '.jpg';

				
			// This first checks to see if the cat_id is really associated with the user
			$execute = db_query("Select id from album where user_id='{$user_id}' and album_name='Main Album'");
					
			while ($results = mysql_fetch_assoc($execute))
			{
				$album_id = $results['id'];
			}
							
			$description		= urldecode($_GET['description']);
			// If the value equals one, then make it so, anything else makes it a zero
			$ratings_enabled 	= '1';
			$comments_enabled 	= '1';
			$comments_rating_enabled= '1';
			$visible 			= '1';
			$description		= !empty($description) ? max_length($description, MAX_LENGTH_IMG_DESCRIPTION) : '';
			$file_type			= 'jpg';
				
			// This creates a record of the image uploaded into the server
			db_query("Insert into media_uploadedmedia 
			(file_name, media_type, date_created, user_id, album_id, ip_address, ratings_enabled, comments_enabled, comment_rating_enabled, visible, written_content)
			Values (
			'{$generated_name}',
			'{$file_type}',
			'{$date_created}', 
			'{$user_id}', 
			'{$album_id}', 
			'{$ip_address}',
			'{$ratings_enabled}',
			'{$comments_enabled}',
			'{$comments_rating_enabled}',
			'{$visible}',
			'{$description}')");
					
			// This creates an entry in the image_tags table
			$tags = urldecode($_GET['tags']);
			$tags = max_length($tags, MAX_LENGTH_TAGS);
			$tags = strtolower($tags);
			db_query("Insert into media_imagetags (file_name, tags) Values ('{$generated_name}','{$tags}')");
					
			// This creates an entry in the image_flags table
			db_query("Insert into media_imageflags (file_name) Values ('{$generated_name}')");
					
			// This creates an entry in the votes table
			db_query("Insert into media_imagevotes (file_name) Values ('{$generated_name}')");
		
			$_SESSION['image_name'] = '';
			$_SESSION['image_name'] = null;
			$_SESSION['total_pics'] = '';
			$_SESSION['total_pics'] = null;
			unset($GLOBALS, $_SESSION['image_name'], $_SESSION['total_pics']);
				

		}
		else
		{
			$_SESSION['image_name'] = '';
			$_SESSION['image_name'] = null;
			$_SESSION['total_pics'] = '';
			$_SESSION['total_pics'] = null;
			unset($GLOBALS, $_SESSION['image_name'], $_SESSION['total_pics']);
			db_close();
			exit();
		}
	}

}
else // the user hasn't log in yet
{
	db_close();
	exit();
	//redirect_to(DEFAULT_REDIRECT);
	
}


// in the redirect page, unset the session name.
// DO NOT REDIRECT TO THIS PAGE
?>
