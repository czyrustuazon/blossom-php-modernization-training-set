<?PHP
/*
	What this page does:
		- This displays everything related to the user (ie. Blog, Pictures, Tutorials)
		- In order for this to display anything, the get value 'user' need to contain something
			- ie .php?user=whatever value
         
    Features:
        ~ Text
         
    Future:
        - Text
*/

require_once("includes/text_filter.php"); 
require_once("includes/global_functions.php"); 
require_once("includes/db_commands.php"); 
require_once("includes/constants.php"); 

session_start();
//session_regenerate_id(true);
db_connect('user');

$member_status = !empty($_SESSION['status']) ? $_SESSION['status'] : 'Guest_Only';

$date_created = '';
$last_login = '';
$avatar = '';
$signature = '';

// fetch this person's profile and everything related to it
$get_this_user = substr(numbers_and_letters_only(@$_GET['user']), 0, ID_LENGTH);

// get the user's id based on his user_name
$execute = db_query("Select id FROM member_person WHERE user_name = '{$get_this_user}'");
$results = mysql_fetch_assoc ($execute);
$fetch_user_profile = $results['id'];

// First: select the the date when the user first created their account
$execute = db_query("SELECT date_created from member_status 
WHERE user_id = '{$fetch_user_profile}'");

$print_out = mysql_fetch_assoc($execute);
$date_created = $print_out['date_created'];


// Second: fetch the date the user has last signed in 
$execute = db_query("SELECT last_sign_in_date from member_iphistory 
WHERE user_id = '{$fetch_user_profile}' ORDER BY last_sign_in_date DESC LIMIT 1");

$print_out = mysql_fetch_assoc($execute);
$last_login = $print_out['last_sign_in_date'];

// Third: get the user's avatar
$execute = db_query("SELECT avatar, signature, about_me from member_profile 
WHERE user_id = '{$fetch_user_profile}' LIMIT 1");

$print_out = mysql_fetch_assoc($execute);
$avatar = $print_out['avatar'];
$signature = $print_out['signature'];	
$about_me = $print_out['about_me'];	


db_connect('media');

// fourth: get the user's media post
$execute = db_query("SELECT file_name, media_type from media_uploadedmedia 
where user_id = '{$fetch_user_profile}' ORDER BY date_created DESC LIMIT 15");

$count ='';
while ($print_out = mysql_fetch_assoc($execute))
{
	$count++;
	if ($count < PICTURES_PER_ROW)
	{
		echo "<a href ='". 
		ROOT . "gallery.php?pic=". $print_out['file_name']."'>";
			
		echo "<img src='". 
		ROOT . THUMBNAIL_PIC_LOCATION. $print_out['file_name'] . '.' .$print_out['media_type'] .
		"' border='0'/>";
		
		echo "</a>";
	}
	else
	{
		echo "<a href ='". 
		ROOT . "gallery.php?pic=". $print_out['file_name']."'>";
			
		echo "<img src='". 
		ROOT . THUMBNAIL_PIC_LOCATION. $print_out['file_name'] . '.' .$print_out['media_type'] .
		"' border='0'/><br/>";
		echo "</a>";
		$count = 0;
	}	

}


db_connect('blog');

// fifth: get the user's blog submissions
$execute = db_query("SELECT post_title, post_content, id, date_created from blog_post 
WHERE user_id = '{$fetch_user_profile}' ORDER BY date_created LIMIT 5");

$blog = mysql_fetch_assoc($execute);


html_head(SITE_TITLE);

echo "<br/><a href='". 	ROOT . "/blog.php?data=".$blog['id']."'>".$blog['post_title']."</a><br/>";
echo nl2br($blog['post_content']) . '<br/>';	
echo $blog['date_created'];

db_connect('submission');

//sixth: get the user's normal submissions
$media = db_query("SELECT post_title, post_content, post_type, submission_id from writing_submissions 
WHERE user_id = '{$fetch_user_profile}' ORDER BY date_created LIMIT 20");

// Prints out the user's minor details
echo '<br/> Joined on: '. $date_created . '<br/>';
echo 'Last login: '.$last_login . '<br/>';
echo 'Avatar: '. "<img src='".  $avatar . "' border='0'/>" . '<br/>';
echo 'Signature: '. $signature . '<br/>';
echo 'about_me: '. $about_me;

global_unset();
db_close();

html_foot();
?>

