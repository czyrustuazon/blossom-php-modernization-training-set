<?PHP
/*
	What this page does:
		- Manages the user's photo by allow thing to move and or delete them
		
	Features:
		~ Anti-spam timer - prevents a user from making sussive posts minutes apart from each other
*/

require_once("../includes/text_filter.php"); 
require_once("../includes/global_functions.php"); 
require_once("../includes/db_commands.php"); 
require_once("../includes/constants.php"); 

session_start();
session_regenerate_id(true);
$album_name='';

if(!empty($_SESSION['user_id']))
{
	$user_id = numbers_and_letters_only($_SESSION['user_id']); // Change
	$privilege = $_SESSION['status']; // Assigned by the system during accoutn creation, so no need to sanitize
	$username = numbers_and_letters_only($_SESSION['username']); // Change
	
	db_connect('media');	

	// This loads all the albums created by the user, sorted by oldest to newest
	$image_category_execute = db_query("SELECT * from media_album where user_id='{$user_id}' ORDER BY date_created DESC");
	while($results = mysql_fetch_assoc($image_category_execute))
	{
		if (empty($i)) // Only needed to occur once
		{
			$show_album = $results['id']; // 1.a) This gets the first album produced by the query (DEFAULT) above or...
			$i = "not empty";
		}
		$album_name[$results['id']] = $results['album_name']; // 2a) This stores all the album names created by the user
	}
	unset ($i);
	

	if (isset($_POST['delete']))
	{
		$pictures = $_POST['pictures']; // This for every pictures[i] checkbox created (an array)
	
		// Deletes every picture selected using the checkbox
		foreach($pictures as $output)
		{
			//db_query("Delete from uploaded_media where file_name = '{$output}' and user_id='{$user_id}'");
			delete_all_pictures($output, $user_id);
			
			// Delete all the images from their respective locations
			unlink(THUMBNAIL_PIC_LOCATION . $output . '.jpg');
			unlink(ADJUSTED_PIC_LOCATION . $output. '.jpg');			
			unlink(NORMAL_PIC_LOCATION . $output. '.jpg');			
		}
		echo "Delete was a success";
	}
		
	if (isset($_POST['move']))
	{
		$pictures = $_POST['pictures']; // This for every pictures[i] checkbox created (an array)
		$target_album = $_POST['albums']; // This is the target album where the pics should be moved to
	
		foreach($pictures as $output)
		{
			db_query("UPDATE uploaded_media set album_id = '{$target_album}' where file_name = '{$output}' and user_id='{$user_id}'");
		}
	
	}
	if (isset($_POST['change_album']))
	{
		$show_album = sanitize($_POST['switch_album']); // 1.b) this gets outputed if the user chooses to change albums	
		
		if (empty($_POST['switch_album']))
		{
			redirect_to(ROOT.'message.php?code=a02');
		}
	}


	// Pictures will be outputted based on $show_album's value
	$produce_picture = @db_query("SELECT * from media_uploadedmedia where album_id ='{$show_album}' and user_id='{$user_id}'");

html_head(SITE_TITLE);	
?>

<form name="form1" method="post" action="">
<?PHP
	if (!@empty($album_name[$show_album]))
	{
		echo "<h1>Currently Viewing the '$album_name[$show_album]' Ablum</h1>";
	}
?> 

<label>
Jump to the <select name="switch_album" id="select">

<?PHP
// Populates the select menu box
foreach($album_name as $output)
{
	// 2b) using a foreach, it outputs both album name and it's id
		// uses array_search to find the album name's corresponding id designation in $album_name[] 
		// meaning it's place in the array (ie. array[1], array[2]....etc and returns that place
	echo '<option value="'.array_search($output,$album_name) .'">'. $output . '</option>';
}

?>
</select> album
</label><br/>
<label>
<input type="submit" name="change_album" id="button" value="Go">
</label>
<hr/>
<?PHP
	$i=0;
	while($results = mysql_fetch_assoc ($produce_picture))
	{
		$i++; // This is used to create an array out of he picture checkbox
		$picture = ROOT. THUMBNAIL_PIC_LOCATION . $results['file_name'] . '.' .$results['media_type']; // outputs the thumbnail
		$picture_name = $results['file_name']; // this is for the link below
		
		// This outputs the pictures
		echo "<a href='media_comments.php?pic={$picture_name}'><img src ='{$picture}' border='0'/></a>";
		echo '<input type="checkbox" name="pictures['.$i.']" value="'.$results['file_name'].'">';

	}


	if (!@empty($album_name[$show_album]))
	{

		echo '<label>
		<h2>With the selected, perform the following action:</h2>
		<hr>
		Transfer these pictures to this album: 
		<select name="albums" id="albums">';
  
		foreach($album_name as $output)
		{
			echo '<option value="'.array_search($output,$album_name) .'">'. $output . '</option>';
		}
		
		echo '</select>
			<input type="submit" name="move" id="button2" value="Move">
			<div>Delete all selected pictures</label>
			<label> 
			<input type="submit" name="delete" id="button2" value="Delete">
			</label>';
	}
}
else
{
	redirect_to (DEFAULT_REDIRECT);
}
?>
</div>


</form>



<?PHP html_foot(); ?>

