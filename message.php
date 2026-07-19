<?PHP
/*
    What this page does:
        - A list of messages with their associated codes that notify the users of their actions
         
    Features:
        ~ Text
         
    Future:
        - Text
*/

require_once("includes/text_filter.php"); 
require_once("includes/global_functions.php"); 
require_once("includes/db_commands.php"); 
require_once("includes/constants.php"); 

if(!empty($_GET['code']))
{
	$code = max_length($_GET['code'], 10);
	
	if ($code == '001')
	{
		echo 'Login has failed. Please check to see if you entered your username and password correctly';
	
	}
	else if ($code == '0011')
	{
		echo 'You have successfully been authenticated.';
	
	}
	else if ($code == '002') // pt_create & ???
	{
		echo 'You have yet to create a Category. Please 
		<a href="blog/pt_category.php">create one</a> first before continuing';	
	}
	else if ($code == '0021') // pt_category
	{
		echo 'A new Category was created successfully. <br/>
		Would you like to <a href="blog/pt_category.php">create another?</a><br/>
		Or create a <a href="blog/pt_create.php">new post?</a>';
	}
	else if ($code == '0022') // pt_category
	{
		echo 'You have successfully deleted a Category. <br/>
		Would you like to <a href="blog/pt_category.php">create a new one?</a><br/>
		Or create a <a href="blog/pt_create.php">new post?</a>';
	}
	else if ($code == '003')
	{
		echo "Album creation was not a success. The album field was left blank. <a href='media/media_album.php'>Click here</a> to go back and try again.";	
	}
	else if ($code == '004') // media_album.php
	{
		echo "Album was not editted successfully. The album field was left blank. <a href='media/media_album.php'>Click here</a> to go back and try again.
		<br/>Please note that you are not allowed to delete the 'Main Album'";	
	}
	else if ($code == '020') // media_album.php
	{
		echo "The deletion was not a success. <a href='media/media_album.php'>Click here</a> to go back and try again.<br/>
		Please note that you are not allowed to delete the 'Main Album'";	
	}
	else if ($code == '795') // media_upl.php
	{
		echo 'Please <a href="media/media_album.php">create an album</a> first before uploading a picture.';	
	}
	else if ($code == 'a01') // from media_album.php
	{
		echo 'Your action was a success. <br/>
		You may return to the <a href="panel.php">main panel</a> now';
	}
	else if ($code == 'a02') // from media_updel.php
	{
		echo 'You do not have an album to view.<br/>
		Please <a href="media/media_album.php">create one</a> first.';	
	}
	else if ($code == 'a03') // from media_comments.php
	{
		echo 'The Comment was successfully deleted.<br/>
		You may now <a href="media/media_album.php">return</a> to you gallery.';	
	}
	else if ($code == 'su000')
	{
		echo 'Sign up was a success <br/>
		Please check your email containing a confirmation code. Thank you';
	}	
	else if ($code == 'su001')
	{
		echo 'Sign up was a success <br/>
		Please feel free to <a href="login.php">sign in</a>';
	}
	else if ($code == 'p001') // from pt_create.php
	{
		echo 'Your post was successfully entered <br/>
		You may go back to the <a href="panel.php">User Dashboard</a>';	
	}
	else if ($code == 'p002') // from pt_create.php
	{
		echo 'Your post was successfully entered <br/>
		You may go back to the <a href="panel.php">User Dashboard</a>';	
	}
	else if ($code == 'pw001')
	{
		echo 'Password was successfully changed. <br/>
		Please remember to use your new password when you log-in next time.
		You may return to the <a href="panel.php">main panel</a> now';
		
	}
	else if ($code == 'pw002')
	{
		echo 'Your email address has been successfully changed. <br/>
		We have sent you an email in order for us to verify your account.';
	}
	else if ($code == 'pw003')
	{
		echo 'Your email address has been successfully changed. <br/>
		You may return to the <a href="panel.php">main panel</a> now.';
	}
	else if ($code == 'b81')
	{
		echo 'Your account has but put on stand-by. <br/>
		You may still browse the site but you abilities to participate in discussions or submit new content has been restricted.';
	}
	else if ($code == 'lg001')
	{
		echo 'You have been successfully logged out of your account.<br/>
		To return to the front page, you may <a href="'.ROOT.'">click here</a>';
	}
	else
	{
		redirect_to('index.php');
	}



}
else
{
	redirect_to('index.php');
} 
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