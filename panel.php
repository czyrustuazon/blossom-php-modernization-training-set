<?PHP
/*
	What this page does:
		- This acts as a portal for a user who has successfully logged in
		         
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
//db_connect();

$user_id = numbers_and_letters_only($_SESSION['user_id']); // Change
$username = numbers_and_letters_only($_SESSION['username']); // Change
$member_status = !empty($_SESSION['status']) ? $_SESSION['status'] : 'Guest_Only';

if(empty($_SESSION['user_id']))
{
	// Session ID is not set which means the user isn't authenticated
	redirect_to ('message.php?msg=b81');
}

html_head(SITE_TITLE);
?>

Blog<br/>
- <a href="blog/pt_create.php">Create post</a><br/>
- <a href="blog/pt_updel.php">Manage Post/Comments </a><br />
- <a href="blog/pt_category.php">Create/Edit/Delete Category</a><br />
<br />

Tutorials/Fanfic/Original Creative Writing
<br />
- <a href="content/new.php">Create New Submissions</a><br />
- <a href="content/updel.php">Manage Submissions</a><br />
<br />
Media<br />
- <a href="media/index.php">Upload Pictures </a><br />
- <a href="media/media_updel.php">Move/Delete Pictures</a><br />
- <a href="media/media_album.php">Create/Edit/Delete Album</a><br />
<br />
- <a href="logout.php">Logout</a>

<br /><br />Edit Account Related Details<br/>
- <a href="user_control/secret_question.php">Secret Question/Answer</a><br/>
- <a href="user_control/change_password.php">Change Password</a><br/>
- <a href="user_control/avatar.php">Upload An Avatar</a><br/>
- <a href="user_control/misc.php">Misc. (Signature, About you)</a></br>
- <a href="user_control/email.php">Edit Email Information</a><br/>
- Delete account<br/>

<?PHP
html_foot();
?>
