<?PHP
require_once("../includes/text_filter.php"); 
require_once("../includes/global_functions.php"); 
require_once("../includes/db_commands.php"); 
require_once("../includes/constants.php"); 

session_start();
//session_regenerate_id(true);
db_connect('media');
html_head(SITE_TITLE);
if(isset($_SESSION['user_id']))
{
	$user_id = numbers_and_letters_only($_SESSION['user_id']); // Change
	$privilege = $_SESSION['status']; // Assigned by the system during accoutn creation, so no need to sanitize
	$username = numbers_and_letters_only($_SESSION['username']); // Change
	
	// Creates a new albums
	if(!empty($_POST['input_category']))
	{
		$new_album 	= sanitize($_POST['new_album']); // sanitize the name first
		
		if(!empty($new_album)) // if the user doesn't leave the field blank, then true
		{
			create_new_album ($new_album, $user_id);
			redirect_to(ROOT.'message.php?code=a01');
		}
		else
		{
			redirect_to(ROOT.'message.php?code=003');
		}
		
	}
	if(isset($_POST['edit_album'])) // if the user chooses to edit the name of their category
	{
		// what the user entered
		$new_album_name 		= sanitize($_POST['change_album_name']);
		// the original album's name
		$old_album_id			= numbers_and_letters_only($_POST['current_album_id']);
		
		if(!empty($new_album_name) && $new_album_name != 'Main Album') // check if the field isn't blank
		{
			$ip_address			= sanitize($_SERVER['REMOTE_ADDR']);
			date_default_timezone_set  (DEFAULT_TIME_ZONE);
			$date_today		= DEFAULT_TIME. TIME_ZONE_PREFIX;
			
			db_query("UPDATE media_album SET 
			album_name = '{$new_album_name}',
			date_modified = '{$date_today}',
			ip_address = '{$ip_address}' 
			WHERE id = '{$old_album_id}' 
			AND user_id = '{$user_id}'
			");
			
			//redirect_to(ROOT.'message.php?code=a01');
		}
		else
		{
			//redirect_to(ROOT.'message.php?code=004');
			/*
			echo "Album was not editted successfully. The album field was left blank. <a href='media/media_album.php'>Click here</a> to go back and try again.
			<br/>Please note that you are not allowed to delete the 'Main Album'";	
			*/
		}
	
	}
	if(isset($_POST['delete_category'])) // when deleting a category
	{
		$delete_album 		= sanitize($_POST['delete_list']);
	
		
		if(!empty($delete_album) && $delete_album != 'Main Album') // if it's not empty
		{
			// make sure the album belongs to the user
			$execution = db_query("Select * from media_uploadedmedia 
			where album_id='{$delete_album}'
			AND user_id ='{$user_id}'");
			// this checks if htere are any pictures uploaded on the server
			$exists = mysql_num_rows ($execution);
			
			// this will delete the album itself from the database
			db_query("DELETE FROM media_album WHERE id='{$delete_album}' AND user_id ='{$user_id}'");
			
			// are there any pictures recorded in the database?
			if ($exists !=0)
			{
				// put all the filenames found into the $file_name variable
				while($results = mysql_fetch_assoc($execution))
				{
					$file_name[] = $results['file_name'];			
				}
			
				
				// delete all pictures related to the album id in the DATABASE
				db_query("Delete 
				media_uploadedmedia.*, 
				media_imageflags.*, 
				media_imagetags.*, 
				media_imagevotes.* 
				
				FROM 
				media_uploadedmedia, 
				media_imageflags, 
				media_imagetags, 
				media_imagevotes 
		
				WHERE 
				media_uploadedmedia.file_name = media_imageflags.file_name
				AND media_uploadedmedia.file_name = media_imagetags.file_name
				AND media_uploadedmedia.file_name = media_imagevotes.file_name
				AND media_uploadedmedia.album_id = '{$delete_album}' and media_uploadedmedia.user_id='{$user_id}'");
			
				foreach($file_name as $output)
				{
					//db_query("Delete from uploaded_media where file_name = '{$output}' and user_id='{$user_id}'");
					
					// delete all the comment in the database related to the pic that's about to be deleted
					db_query("DELETE 
							media_comment.*,
							media_commentvotes.*
	
							FROM 
							media_comment,
							media_commentvotes
	
							WHERE
							media_comment.id = media_commentvotes.comment_id
							AND media_comment.post_id_origin = '{$output}'");
					// delete the pic's thumbnail, low-res pic and hi-res pic
					@unlink(THUMBNAIL_PIC_LOCATION . $output);
					@unlink(ADJUSTED_PIC_LOCATION . $output);			
					@unlink(NORMAL_PIC_LOCATION . $output);			
				}	
			}
			redirect_to(ROOT.'message.php?code=a01');
		}
		else
		{
			redirect_to(ROOT.'message.php?code=020');
			// "The deletion was not a success. <a href='media/media_album.php'>Click here</a> to go back and try again.<br/>
			//Please note that you are not allowed to delete the 'Main Album'";	
		}
		
	}

}
else
{
	// Session ID is not set which means the user isn't authenticated
	redirect_to(DEFAULT_REDIRECT);

}



?>

<form name="form1" method="post" action="media_album.php">
<h1>Create a new Album</h1>
  <label>  New album: 
  <br />
  <input name="new_album" type="text" id="new_album" size="70">
  </label>
  <br />
  <br/>
  <label>
  <input type="submit" name="input_category" id="button" value="Create Album">
  </label>
  
  <hr>
 <h1>Edit the Name of an existing Album</h1>
 Select a album to change
    <select name="current_album_id">
	    <?PHP
		
		$execute = db_query("Select * from media_album where user_id='{$user_id}'");
			
		while ($results = mysql_fetch_assoc($execute))
		{
			echo "<option value='{$results['id']}'>{$results['album_name']}</option>";
		}
		
		
		?>
    </select><br/>
    <label>  Enter new title: <br />
  <input name="change_album_name" type="text" id="change_album_name" size="70">
  </label>
    <br />
    <br/>
  <label>
  <input type="submit" name="edit_album" id="button" value="Edit Name">
  </label>


  <hr>
 <h1>Delete an existing Album
 </h1>
 Select a album to Delete
    <select name="delete_list">
	    <?PHP
		
		$execute = db_query("Select * from media_album where user_id='{$user_id}'");
			
		while ($results = mysql_fetch_assoc($execute))
		{
			echo "<option value='{$results['id']}'>{$results['album_name']}</option>";
		}
		
		
		?>
    </select>
    <br />
    <br/>
  <label>
  <input type="submit" name="delete_category" id="button" value="Delete Album" onclick="return(confirm('Are you sure you want to delete this album? This album, along with all pictures uploaded under it, will be permantly delete!'));">
  </label>

</form>
<?PHP
	html_foot();
?>
